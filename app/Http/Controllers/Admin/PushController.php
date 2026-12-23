<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\User;
use App\Services\Admin\ContentSchema;
use App\Services\Push\ContentFingerprint;
use App\Services\Push\ContentPusher;
use App\Services\Push\PushPayload;
use App\Support\ContentPush;
use App\Support\Html;
use App\Support\Settings;
use App\Support\TextDiff;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Admin "Push to live" tool: sends content entries created on this dev (or
 * staging) site to the live site through its token-protected /api/push/*
 * endpoints.
 */
class PushController extends Controller
{
    /**
     * Order in which selected items are pushed so referenced content (areas,
     * guides, hotels, ...) exists on the live site first.
     *
     * @var array<int, string>
     */
    private const PUSH_ORDER = ['city', 'post', 'beach', 'activity', 'club', 'restaurant', 'hotel', 'page'];

    /**
     * Labels for the fingerprint parts that are not custom fields.
     *
     * @var array<string, string>
     */
    private const CHANGE_LABELS = [
        'type' => 'Content type',
        'slug' => 'Slug',
        'title' => 'Title',
        'status' => 'Status',
        'excerpt' => 'Excerpt',
        'content' => 'Body content',
        'view' => 'Page template',
        'menu_order' => 'Menu order',
        'published_at' => 'Publish date',
        'seo_title' => 'SEO title',
        'seo_description' => 'SEO description',
        'canonical_url' => 'Canonical URL',
        'robots' => 'Search engine visibility',
        'author' => 'Author',
        'featured_image' => 'Featured image',
        'faqs' => 'FAQs',
        'terms' => 'Categories & tags',
    ];

    /**
     * Section a changed top-level field is grouped under in the change overview.
     *
     * @var array<string, string>
     */
    private const CHANGE_SECTIONS = [
        'type' => 'General',
        'slug' => 'General',
        'title' => 'General',
        'status' => 'General',
        'published_at' => 'General',
        'menu_order' => 'General',
        'author' => 'General',
        'excerpt' => 'Content',
        'content' => 'Content',
        'view' => 'Page template',
        'seo_title' => 'SEO',
        'seo_description' => 'SEO',
        'canonical_url' => 'SEO',
        'robots' => 'SEO',
        'featured_image' => 'Media',
        'faqs' => 'FAQs',
        'terms' => 'Categories & tags',
    ];

    public function __construct(
        private readonly ContentPusher $pusher,
        private readonly PushPayload $payloads,
        private readonly ContentFingerprint $fingerprints,
    ) {}

    public function index(Request $request): View
    {
        $type = (string) $request->query('type', 'all');

        if ($type !== 'all' && ! array_key_exists($type, Content::TYPE_LABELS)) {
            $type = 'all';
        }

        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $contents = Content::query()
            ->with(['featuredImage', 'meta', 'faqs', 'terms', 'author:id,email,name'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $statuses = [];
        $statusError = null;
        $statusesChecked = false;
        $detailsAvailable = true;

        if (ContentPush::configured() && $contents->isNotEmpty()) {
            try {
                $report = $this->statusesFor($contents->all());
                $statuses = $report['statuses'];
                $detailsAvailable = $report['detailed'];
                $statusesChecked = true;
            } catch (Throwable $exception) {
                Log::warning('Content push status check failed', ['message' => $exception->getMessage()]);
                $statusError = 'Could not check the live site status: '.$this->errorMessage($exception);
            }
        }

        $pushable = $contents
            ->filter(fn (Content $item): bool => ! $statusesChecked
                || $this->isPushable($statuses[$item->type.':'.$item->id]['status'] ?? null))
            ->values();

        $detailsUnavailable = $statusesChecked && ! $detailsAvailable
            && $pushable->contains(fn (Content $item): bool => ($statuses[$item->type.':'.$item->id]['status'] ?? null) === 'outdated'
                && ($statuses[$item->type.':'.$item->id]['changes'] ?? []) === []);

        $filtered = $pushable
            ->when($type !== 'all', fn (Collection $items): Collection => $items->where('type', $type))
            ->when(in_array($status, ['publish', 'draft'], true), fn (Collection $items): Collection => $items->where('status', $status))
            ->when($search !== '', fn (Collection $items): Collection => $items->filter(
                fn (Content $item): bool => $this->matchesSearch($item, $search)
            ))
            ->values();

        return view('admin.push.index', [
            'configured' => ContentPush::configured(),
            'targetUrl' => ContentPush::targetUrl(),
            'hasToken' => ContentPush::token() !== '',
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'items' => $this->paginate($filtered, $request),
            'statuses' => $statuses,
            'statusesChecked' => $statusesChecked,
            'statusError' => $statusError,
            'detailsUnavailable' => $detailsUnavailable,
            'counts' => $pushable->countBy('type'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target_url' => ['nullable', 'url', 'max:2048'],
            'token' => ['nullable', 'string', 'max:255'],
        ]);

        $targetUrl = filled($data['target_url'] ?? null) ? rtrim(trim((string) $data['target_url']), '/') : null;
        Settings::set('push.target_url', $targetUrl);

        if ($request->boolean('clear_token')) {
            Settings::set('push.token', null);
        } elseif (filled($data['token'] ?? null)) {
            Settings::set('push.token', trim((string) $data['token']));
        }

        return redirect()->route('admin.push.index')->with('status', 'Push settings saved.');
    }

    public function testConnection(): RedirectResponse
    {
        if (! ContentPush::configured()) {
            return redirect()->route('admin.push.index')->with('error', 'Add the live site URL and the push token first.');
        }

        try {
            $info = $this->pusher->testConnection();
            $syncVersion = (int) ($info['sync_version'] ?? 0);

            $message = 'Connection OK - '.($info['site'] ?? 'live site')
                .' ('.($info['contents'] ?? '?').' content items, '.($info['media'] ?? '?').' media files). '
                .($syncVersion >= 2
                    ? 'Push receiver v'.$syncVersion.'.'
                    : 'The live site is running an older push receiver - deploy the latest app code there to keep entries in sync.');

            return redirect()->route('admin.push.index')->with('status', $message);
        } catch (Throwable $exception) {
            Log::warning('Content push connection test failed', ['message' => $exception->getMessage()]);

            return redirect()->route('admin.push.index')->with('error', 'Connection failed: '.$this->errorMessage($exception));
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'single' => ['nullable', 'string', 'max:80', 'regex:/^[a-z]+:\d+$/'],
            'items' => ['required_without:single', 'array'],
            'items.*' => ['string', 'max:80', 'regex:/^[a-z]+:\d+$/'],
        ]);

        if (! ContentPush::configured()) {
            return redirect()->route('admin.push.index')->with('error', 'Add the live site URL and the push token before pushing content.');
        }

        $keys = filled($data['single'] ?? null) ? [(string) $data['single']] : (array) $data['items'];
        $keys = array_values(array_unique($keys));

        $contents = $this->loadContents($keys);

        if ($contents === []) {
            return redirect()->route('admin.push.index')->with('error', 'No matching content was found to push.');
        }

        try {
            $statuses = $this->statusesFor($contents)['statuses'];
        } catch (Throwable $exception) {
            Log::warning('Content push status check failed', ['message' => $exception->getMessage()]);

            return redirect()->route('admin.push.index')->with('error', 'Could not check the live site before pushing: '.$this->errorMessage($exception));
        }

        $results = [];
        $pushedContents = [];
        $pushed = 0;
        $skipped = 0;

        foreach ($contents as $content) {
            $liveStatus = $statuses[$content->type.':'.$content->id]['status'] ?? 'outdated';

            if ($liveStatus === 'current') {
                $skipped++;

                $results[] = [
                    'ok' => true,
                    'title' => (string) ($content->title ?: $content->slug),
                    'type' => $content->typeLabel(),
                    'message' => 'Already up to date on the live site - skipped.',
                    'warnings' => [],
                ];

                continue;
            }

            try {
                $result = $this->pusher->push($content);
                $pushed++;

                $pushedContents[count($results)] = $content;
                $results[] = [
                    'ok' => true,
                    'title' => (string) ($content->title ?: $content->slug),
                    'type' => $content->typeLabel(),
                    'message' => $this->resultMessage($result),
                    'warnings' => $result['warnings'],
                ];
            } catch (Throwable $exception) {
                Log::warning('Content push failed', [
                    'content_id' => $content->id,
                    'type' => $content->type,
                    'slug' => $content->slug,
                    'message' => $exception->getMessage(),
                ]);

                $results[] = [
                    'ok' => false,
                    'title' => (string) ($content->title ?: $content->slug),
                    'type' => $content->typeLabel(),
                    'message' => $this->errorMessage($exception),
                    'warnings' => [],
                ];
            }
        }

        $this->flagStillOutdated($pushedContents, $results);

        if ($pushed === 0 && $skipped === count($contents)) {
            $message = count($contents) === 1
                ? '"'.($contents[0]->title ?: $contents[0]->slug).'" is already up to date on the live site.'
                : 'Nothing to push - the selected content is already up to date on the live site.';

            return redirect()->route('admin.push.index')->with('status', $message);
        }

        $eligible = count($contents) - $skipped;
        $failed = count($results) - $pushed - $skipped;
        $status = 'Pushed '.$pushed.' of '.$eligible.' item'.($eligible === 1 ? '' : 's').' to the live site.';

        if ($skipped > 0) {
            $status .= ' '.$skipped.' already up to date and skipped.';
        }

        $redirect = redirect()->route('admin.push.index')->with('push_results', $results);

        return $failed === 0
            ? $redirect->with('status', $status)
            : $redirect->with('error', $status.' '.$failed.' failed - see the results below.');
    }

    /**
     * Re-check pushed entries on the live site and warn when a copy still
     * differs, so a push that did not stick is never reported as a plain
     * success.
     *
     * @param  array<int, Content>  $pushedContents  result index => pushed content
     * @param  array<int, array{ok: bool, title: string, type: string, message: string, warnings: array<int, string>}>  $results
     */
    private function flagStillOutdated(array $pushedContents, array &$results): void
    {
        if ($pushedContents === []) {
            return;
        }

        try {
            $report = $this->statusesFor(array_values($pushedContents));
        } catch (Throwable $exception) {
            Log::warning('Content push verification failed', ['message' => $exception->getMessage()]);

            return;
        }

        $statuses = $report['statuses'];
        $detailed = $report['detailed'];

        foreach ($pushedContents as $index => $content) {
            $live = $statuses[$content->type.':'.$content->id] ?? null;

            if ($live === null || $live['status'] === 'current') {
                continue;
            }

            if ($live['changes'] !== []) {
                $results[$index]['warnings'][] = 'The live copy still differs after pushing: '.implode(', ', $live['changes']).'.';
            } elseif (! $detailed) {
                $results[$index]['warnings'][] = 'The live copy still differs after pushing. The live site is running an older version of the push receiver - deploy the latest app code there and push again.';
            } else {
                $results[$index]['warnings'][] = 'The live copy still differs after pushing - the live site may be running an older version of the sync endpoints.';
            }
        }
    }

    /**
     * Live statuses for the given entries, keyed by "type:id"
     * (missing = not on the live site, outdated = changed locally, current = up to date).
     * Changed fields are returned as readable labels plus a section-grouped
     * overview with the local value of each changed field.
     *
     * @param  array<int, Content>  $contents
     * @return array{statuses: array<string, array{status: string, hash: ?string, changes: array<int, string>, groups: array<int, array{title: string, items: array<int, array{part: string, label: string, value: string, diff: ?array<int, array{type: string, text: string}>}>}>}>, detailed: bool}
     */
    private function statusesFor(array $contents): array
    {
        $report = $this->pusher->report($contents);
        $bySlug = $report['items'];
        $statuses = [];

        foreach ($contents as $content) {
            $live = $bySlug[$content->type.':'.$content->slug]
                ?? ['status' => 'outdated', 'hash' => null, 'changes' => [], 'values' => []];

            $groups = [];

            if ($live['status'] === 'outdated' && $live['changes'] !== []) {
                $payload = $this->payloads->content($content)['payload'];
                $groups = $this->changeGroups($content, $live['changes'], $payload, $live['values']);
            }

            $statuses[$content->type.':'.$content->id] = [
                'status' => $live['status'],
                'hash' => $live['hash'],
                'changes' => $this->changeLabels($content, $live['changes']),
                'groups' => $groups,
            ];
        }

        return ['statuses' => $statuses, 'detailed' => $report['detailed']];
    }

    /**
     * Changed fields grouped by content form section, in the order the sections
     * appear on the content form. Each item carries a short preview of the local
     * value and, when the live site returned the live values, an inline diff of
     * the live copy against the local copy.
     *
     * @param  array<int, string>  $parts
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $remoteValues
     * @return array<int, array{title: string, items: array<int, array{part: string, label: string, value: string, diff: ?array<int, array{type: string, text: string}>}>}>
     */
    private function changeGroups(Content $content, array $parts, array $payload, array $remoteValues): array
    {
        $fieldSections = [];
        $schemaOrder = [];

        foreach (ContentSchema::sectionsFor($content) as $index => $section) {
            $schemaOrder[$section['title']] = $index;

            foreach ($section['fields'] as $field) {
                $fieldSections[$field['name']] = ['section' => $section['title'], 'field' => $field];
            }
        }

        $localValues = $this->fingerprints->partValues($payload, $parts);
        $groups = [];

        foreach ($parts as $part) {
            $field = [];

            if (str_starts_with($part, 'meta.')) {
                $name = substr($part, 5);
                $section = $fieldSections[$name]['section'] ?? 'Custom fields';
                $field = $fieldSections[$name]['field'] ?? [];
                $label = (string) ($field['label'] ?? Str::headline($name));
                $value = $this->formatMetaValue($field, $payload['meta'][$name] ?? null);
            } else {
                $section = self::CHANGE_SECTIONS[$part] ?? 'General';
                $label = self::CHANGE_LABELS[$part] ?? Str::headline($part);
                $value = $this->formatPayloadValue($part, $payload);
            }

            $diff = null;

            if (array_key_exists($part, $remoteValues)) {
                $remote = $this->formatChangeValue($part, $remoteValues[$part], $field);
                $local = $this->formatChangeValue($part, $localValues[$part] ?? null, $field);
                $diff = TextDiff::segments($remote, $local);
            }

            $groups[$section]['title'] = $section;
            $groups[$section]['items'][] = ['part' => $part, 'label' => $label, 'value' => $value, 'diff' => $diff];
        }

        $topOrder = ['General' => 0, 'Content' => 1, 'Page template' => 2, 'SEO' => 3, 'Media' => 4];

        uksort($groups, function (string $a, string $b) use ($topOrder, $schemaOrder): int {
            $position = function (string $title) use ($topOrder, $schemaOrder): int {
                if (isset($topOrder[$title])) {
                    return $topOrder[$title];
                }

                if (isset($schemaOrder[$title])) {
                    return 100 + $schemaOrder[$title];
                }

                return match ($title) {
                    'FAQs' => 1000,
                    'Categories & tags' => 1001,
                    'Custom fields' => 1002,
                    default => 2000,
                };
            };

            return $position($a) <=> $position($b);
        });

        return array_values($groups);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function formatPayloadValue(string $part, array $payload): string
    {
        $value = $payload[$part] ?? null;

        return match ($part) {
            'type' => Str::headline((string) $value),
            'status' => $value === 'publish' ? 'Published' : 'Draft',
            'published_at' => $this->formatDate($value),
            'menu_order' => (string) (int) $value,
            'author' => is_array($value)
                ? trim((string) ($value['name'] ?? '')).(filled($value['email'] ?? null) ? ' <'.$value['email'].'>' : '')
                : 'No author',
            'featured_image' => $this->previewText($value) ?: 'None',
            'view' => $this->pageViewLabel($value),
            'faqs' => $this->formatFaqs($value),
            'terms' => $this->formatTerms($value),
            'robots' => $this->formatRobots($payload),
            'content' => $this->previewText($value, 160) ?: 'Empty',
            'excerpt', 'seo_title', 'seo_description', 'canonical_url', 'title', 'slug' => $this->previewText($value) ?: 'Empty',
            default => $this->previewText($value) ?: 'Empty',
        };
    }

    /**
     * Full, untruncated text of one changed value, used to diff the live copy
     * against the local copy. HTML fields keep their markup so tag changes are
     * visible next to the text they affect.
     *
     * @param  array<string, mixed>  $field
     */
    private function formatChangeValue(string $part, mixed $value, array $field = []): string
    {
        if (str_starts_with($part, 'meta.')) {
            return $this->formatMetaChangeValue($field, $value);
        }

        return match ($part) {
            'type' => Str::headline((string) $value),
            'status' => $value === 'publish' ? 'Published' : 'Draft',
            'published_at' => $this->formatDate($value),
            'menu_order' => (string) (int) $value,
            'author' => is_array($value)
                ? trim((string) ($value['name'] ?? '')).(filled($value['email'] ?? null) ? ' <'.$value['email'].'>' : '')
                : '',
            'featured_image' => is_scalar($value) && trim((string) $value) !== '' ? (string) $value : '',
            'view' => $this->pageViewLabel($value),
            'faqs' => $this->formatFaqsChange($value),
            'terms' => $this->formatTermsChange($value),
            'robots' => $this->formatRobotsChange($value),
            default => $this->formatTextChange($value),
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function formatMetaChangeValue(array $field, mixed $value): string
    {
        $type = (string) ($field['type'] ?? 'text');

        if ($type === 'checkbox') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        }

        if ($type === 'tristate') {
            $state = is_scalar($value) ? (string) $value : '';

            return $state === '1' ? 'Yes' : ($state === '0' ? 'No' : 'Not set');
        }

        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        return match ($type) {
            'select' => (string) (($field['options'] ?? [])[(string) $value] ?? $value),
            'multicheck' => $this->formatOptions($field['options'] ?? [], is_array($value) ? $value : [$value], null),
            'list' => $this->formatJoined(is_array($value) ? $value : [$value], null),
            'media' => is_scalar($value) ? (string) $value : '',
            'gallery' => $this->formatJoined(is_array($value) ? $value : [$value], null),
            'relation' => $this->formatRelations($field, is_array($value) ? $value : [$value], null),
            'html' => (string) $value,
            default => is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value,
        };
    }

    private function formatTextChange(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            $parts = array_map(static fn ($item): string => is_scalar($item) ? (string) $item : (string) json_encode($item), $value);

            return implode("\n", $parts);
        }

        return (string) $value;
    }

    private function formatRobotsChange(mixed $value): string
    {
        $flags = [];

        if (is_array($value)) {
            if ((bool) ($value['noindex'] ?? false)) {
                $flags[] = 'noindex';
            }

            if ((bool) ($value['nofollow'] ?? false)) {
                $flags[] = 'nofollow';
            }
        }

        return $flags === [] ? 'Indexable and followable' : implode(', ', $flags);
    }

    private function formatFaqsChange(mixed $value): string
    {
        $faqs = is_array($value) ? $value : [];
        $lines = [];

        foreach ($faqs as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = trim((string) ($faq['question'] ?? ''));
            $answer = trim((string) ($faq['answer'] ?? ''));

            if ($question === '' && $answer === '') {
                continue;
            }

            $lines[] = 'Q: '.$question."\nA: ".$answer;
        }

        return implode("\n\n", $lines);
    }

    private function formatTermsChange(mixed $value): string
    {
        $terms = is_array($value) ? $value : [];
        $lines = [];

        foreach ($terms as $term) {
            if (! is_array($term)) {
                continue;
            }

            $taxonomy = trim((string) ($term['taxonomy'] ?? ''));
            $name = trim((string) ($term['name'] ?? $term['slug'] ?? ''));
            $slug = trim((string) ($term['slug'] ?? ''));
            $description = trim((string) ($term['description'] ?? ''));
            $line = ($taxonomy !== '' ? $taxonomy.': ' : '').$name;

            if ($slug !== '' && $slug !== $name) {
                $line .= ' ['.$slug.']';
            }

            if ($description !== '') {
                $line .= ' - '.$description;
            }

            if (trim($line) !== '') {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Readable labels for the changed fingerprint parts of an entry.
     *
     * @param  array<int, string>  $changes
     * @return array<int, string>
     */
    private function changeLabels(Content $content, array $changes): array
    {
        $fields = ContentSchema::fieldsFor($content);
        $labels = [];

        foreach ($changes as $part) {
            if (str_starts_with($part, 'meta.')) {
                $name = substr($part, 5);
                $labels[] = (string) ($fields[$name]['label'] ?? Str::headline($name));

                continue;
            }

            $labels[] = self::CHANGE_LABELS[$part] ?? Str::headline($part);
        }

        return array_values(array_unique($labels));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function formatMetaValue(array $field, mixed $value): string
    {
        $type = (string) ($field['type'] ?? 'text');

        if ($type === 'checkbox') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        }

        if ($type === 'tristate') {
            $state = is_scalar($value) ? (string) $value : '';

            return $state === '1' ? 'Yes' : ($state === '0' ? 'No' : 'Not set');
        }

        if ($value === null || $value === '' || $value === []) {
            return in_array($type, ['relation', 'media', 'gallery', 'list', 'multicheck'], true) ? 'None' : 'Empty';
        }

        return match ($type) {
            'select' => (string) (($field['options'] ?? [])[(string) $value] ?? $value),
            'multicheck' => $this->formatOptions($field['options'] ?? [], is_array($value) ? $value : [$value]),
            'list' => $this->formatJoined(is_array($value) ? $value : [$value]),
            'media' => basename((string) $value) ?: (string) $value,
            'gallery' => $this->formatJoined(array_map(static fn ($item) => basename((string) $item), is_array($value) ? $value : [$value])),
            'relation' => $this->formatRelations($field, is_array($value) ? $value : [$value]),
            default => $this->previewText(is_array($value) ? implode(', ', array_map('strval', $value)) : $value) ?: 'Empty',
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<int, mixed>  $values
     */
    private function formatOptions(array $options, array $values, ?int $limit = 6): string
    {
        $labels = array_map(static function ($value) use ($options): string {
            $key = is_scalar($value) ? (string) $value : '';

            return (string) ($options[$key] ?? $key);
        }, $values);

        return $this->formatJoined($labels, $limit);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function formatJoined(array $values, ?int $limit = 6): string
    {
        $labels = array_values(array_filter(array_map(
            static fn ($value): string => is_scalar($value) ? trim((string) $value) : '',
            $values
        ), static fn (string $value): bool => $value !== ''));

        if ($labels === []) {
            return 'None';
        }

        if ($limit !== null && count($labels) > $limit) {
            return implode(', ', array_slice($labels, 0, $limit)).' +'.(count($labels) - $limit).' more';
        }

        return implode(', ', $labels);
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<int, mixed>  $refs
     */
    private function formatRelations(array $field, array $refs, ?int $limit = 6): string
    {
        $refs = array_values(array_filter(array_map(
            static fn ($ref): string => is_scalar($ref) ? trim((string) $ref) : '',
            $refs
        ), static fn (string $ref): bool => $ref !== ''));

        if ($refs === []) {
            return 'None';
        }

        $relation = (string) ($field['relation'] ?? '');

        if ($relation === 'user') {
            $labels = User::query()->whereIn('email', $refs)->pluck('name', 'email');
            $values = array_map(static fn (string $ref): string => (string) ($labels[$ref] ?? Str::headline(Str::before($ref, '@'))), $refs);
        } else {
            $type = $relation === 'city' ? 'city' : $relation;
            $labels = Content::query()->where('type', $type)->whereIn('slug', $refs)->pluck('title', 'slug');
            $values = array_map(static fn (string $ref): string => (string) ($labels[$ref] ?? Str::headline($ref)), $refs);
        }

        return $this->formatJoined($values, $limit);
    }

    private function formatDate(mixed $value): string
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return 'Not set';
        }

        try {
            return Carbon::parse((string) $value)->format('M j, Y H:i');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    private function pageViewLabel(mixed $value): string
    {
        $view = is_scalar($value) ? trim((string) $value) : '';

        if ($view === '') {
            return 'Default page template';
        }

        return ContentSchema::PAGE_VIEWS[$view] ?? $view;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function formatRobots(array $payload): string
    {
        $flags = [];

        if ((bool) ($payload['robots_noindex'] ?? false)) {
            $flags[] = 'noindex';
        }

        if ((bool) ($payload['robots_nofollow'] ?? false)) {
            $flags[] = 'nofollow';
        }

        return $flags === [] ? 'Indexable and followable' : implode(', ', $flags);
    }

    private function formatFaqs(mixed $value): string
    {
        $faqs = is_array($value) ? $value : [];
        $count = count($faqs);

        if ($count === 0) {
            return 'None';
        }

        $first = is_array($faqs[0] ?? null) ? trim((string) ($faqs[0]['question'] ?? '')) : '';

        return $count.' FAQ'.($count === 1 ? '' : 's').($first !== '' ? ' - first: "'.Str::limit($first, 70).'"' : '');
    }

    private function formatTerms(mixed $value): string
    {
        $terms = is_array($value) ? $value : [];

        if ($terms === []) {
            return 'None';
        }

        $labels = array_map(static function ($term): string {
            if (! is_array($term)) {
                return '';
            }

            return trim((string) ($term['name'] ?? $term['slug'] ?? ''));
        }, $terms);

        return $this->formatJoined($labels);
    }

    private function previewText(mixed $value, int $limit = 120): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return Html::plainText((string) $value, $limit);
    }

    private function isPushable(?string $liveStatus): bool
    {
        return in_array($liveStatus, ['missing', 'outdated'], true);
    }

    private function matchesSearch(Content $content, string $search): bool
    {
        $needle = mb_strtolower($search);

        return str_contains(mb_strtolower((string) $content->title), $needle)
            || str_contains(mb_strtolower((string) $content->slug), $needle);
    }

    /**
     * @param  Collection<int, Content>  $contents
     */
    private function paginate(Collection $contents, Request $request): LengthAwarePaginator
    {
        $perPage = 25;
        $page = max(1, (int) $request->query('page', 1));

        return (new LengthAwarePaginator(
            $contents->forPage($page, $perPage)->values(),
            $contents->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'pageName' => 'page']
        ))->appends($request->query());
    }

    /**
     * @param  array{status: string, media_pushed: int, media_uploaded: int}  $result
     */
    private function resultMessage(array $result): string
    {
        $message = $result['status'] === 'created' ? 'Created on the live site' : 'Updated on the live site';

        if ($result['media_pushed'] > 0) {
            $message .= ' - '.$result['media_uploaded'].' of '.$result['media_pushed'].' media file';
            $message .= $result['media_pushed'] === 1 ? ' uploaded' : 's uploaded';
        }

        return $message.'.';
    }

    /**
     * @param  array<int, string>  $keys  "type:id" pairs
     * @return array<int, Content>
     */
    private function loadContents(array $keys): array
    {
        $wanted = [];

        foreach ($keys as $key) {
            if (preg_match('/^([a-z]+):(\d+)$/', $key, $matches) !== 1) {
                continue;
            }

            if (Content::modelClassForType($matches[1]) === null || (int) $matches[2] <= 0) {
                continue;
            }

            $wanted[] = [$matches[1], (int) $matches[2]];
        }

        $contents = [];

        foreach ($wanted as [$type, $id]) {
            $modelClass = Content::modelClassForType($type);
            $content = $modelClass::query()->find($id);

            if ($content) {
                $contents[] = $content;
            }
        }

        $positions = array_flip(self::PUSH_ORDER);

        usort($contents, static function (Content $a, Content $b) use ($positions): int {
            $positionA = $positions[$a->type] ?? PHP_INT_MAX;
            $positionB = $positions[$b->type] ?? PHP_INT_MAX;

            return ($positionA <=> $positionB) ?: ($a->id <=> $b->id);
        });

        return $contents;
    }

    private function errorMessage(Throwable $exception): string
    {
        if ($exception instanceof RequestException) {
            $response = $exception->response;
            $message = $response->json('message');

            if (! is_string($message) || $message === '') {
                $message = 'The live site returned HTTP '.$response->status().'.';
            }

            $errors = $response->json('errors');

            if (is_array($errors) && $errors !== []) {
                $first = collect($errors)->flatten()->filter()->first();

                if (is_string($first) && $first !== '') {
                    $message .= ' '.$first;
                }
            }

            return $message;
        }

        return $exception->getMessage();
    }
}
