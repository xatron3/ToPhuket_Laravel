<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Services\Push\ContentPusher;
use App\Support\ContentPush;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Command-line counterpart of Admin -> Push to live.
 *
 * Pushes new and changed content entries (and the media they use) to the live
 * site's token-protected /api/push/* endpoints. With --dry-run it only asks
 * the live site which entries are missing or outdated and nothing is pushed.
 *
 * With --json it prints a single machine-readable result object instead of
 * tables (used by Spacestation's Content Sync plugin):
 *
 *   {
 *     "ok": true,
 *     "synced": false,
 *     "dry_run": true,
 *     "target": { "url": "https://tophuket.com" },
 *     "summary": { "pending": 2, "created": 1, "updated": 1, "unchanged": 40, "skipped": 0, "failed": 0 },
 *     "sections": [{ "id": "restaurant", "label": "Restaurants", "created": 1, "updated": 1, "unchanged": 40, "skipped": 0, "failed": 0, "pending": 2 }],
 *     "items": [{ "type": "restaurant", "slug": "…", "title": "…", "status": "missing", "changes": [], "message": null }],
 *     "warnings": []
 *   }
 */
class ContentPushCommand extends Command
{
    /**
     * Order in which entries are pushed so referenced content (areas, guides,
     * hotels, ...) exists on the live site first.
     *
     * @var array<int, string>
     */
    private const PUSH_ORDER = ['city', 'post', 'beach', 'activity', 'club', 'restaurant', 'hotel', 'page'];

    protected $signature = 'content:push
        {--dry-run : Only check the live site status without pushing anything}
        {--type=* : Only include these content types: city, post, beach, activity, club, restaurant, hotel, page}
        {--json : Print the result as a single JSON object instead of tables}';

    protected $description = 'Push new and changed content to the live site (or check what is out of sync with --dry-run)';

    public function handle(ContentPusher $pusher): int
    {
        $json = (bool) $this->option('json');

        if (! ContentPush::configured()) {
            return $this->failPush('Add the live site URL and the push token first (CONTENT_PUSH_URL and CONTENT_PUSH_TOKEN, or Admin -> Push to live).', $json);
        }

        $types = $this->selectedTypes();

        if ($types === null) {
            return $this->failPush('Unknown content type. Allowed types: '.implode(', ', array_keys(Content::TYPE_MODELS)).'.', $json);
        }

        $contents = $this->loadContents($types);

        try {
            $statuses = $pusher->report($contents)['items'];
        } catch (Throwable $exception) {
            Log::warning('Content push status check failed', ['message' => $exception->getMessage()]);

            return $this->failPush('Could not check the live site status: '.$exception->getMessage(), $json);
        }

        if ((bool) $this->option('dry-run')) {
            $payload = $this->statusPayload($contents, $statuses);
            $this->writePayload($payload, $json);

            if (! $json) {
                $this->renderStatusReport($payload);
            }

            return self::SUCCESS;
        }

        return $this->push($pusher, $contents, $statuses, $types, $json);
    }

    /**
     * @param  array<int, Content>  $contents
     * @param  array<string, array{status: string, hash: ?string, changes: array<int, string>}>  $statuses
     * @param  array<int, string>  $types
     */
    private function push(ContentPusher $pusher, array $contents, array $statuses, array $types, bool $json): int
    {
        $items = [];
        $warnings = [];
        $pushedStatuses = [];
        $pushedContents = [];
        $created = 0;
        $updated = 0;
        $failed = 0;
        $alreadyCurrent = 0;

        foreach ($contents as $content) {
            $key = $content->type.':'.$content->slug;
            $live = $statuses[$key] ?? ['status' => 'outdated'];

            if ($live['status'] === 'current') {
                $alreadyCurrent++;

                continue;
            }

            $title = (string) ($content->title ?: $content->slug);

            try {
                $result = $pusher->push($content);
                $status = $result['status'] === 'created' ? 'created' : 'updated';
                $pushedStatuses[$key] = $status;
                $pushedContents[$key] = $content;

                if ($status === 'created') {
                    $created++;
                } else {
                    $updated++;
                }

                foreach ($result['warnings'] as $warning) {
                    $warnings[] = $title.': '.$warning;
                }

                $items[] = [
                    'type' => (string) $content->type,
                    'slug' => (string) $content->slug,
                    'title' => $title,
                    'status' => $status,
                    'changes' => [],
                    'message' => $status === 'created' ? 'Created on the live site.' : 'Updated on the live site.',
                ];
            } catch (Throwable $exception) {
                $failed++;
                $pushedStatuses[$key] = 'failed';
                Log::warning('Content push failed', [
                    'content_id' => $content->id,
                    'type' => $content->type,
                    'slug' => $content->slug,
                    'message' => $exception->getMessage(),
                ]);

                $items[] = [
                    'type' => (string) $content->type,
                    'slug' => (string) $content->slug,
                    'title' => $title,
                    'status' => 'failed',
                    'changes' => [],
                    'message' => $exception->getMessage() !== '' ? $exception->getMessage() : 'The push failed.',
                ];
            }
        }

        $remaining = 0;
        $verified = true;
        $freshStatuses = null;

        if ($pushedContents !== []) {
            try {
                $fresh = $this->loadContents($types);
                $freshStatuses = $pusher->report($fresh)['items'];
                $remaining = $this->countPending($fresh, $freshStatuses);

                foreach ($pushedContents as $key => $content) {
                    $live = $freshStatuses[$key] ?? null;

                    if ($live !== null && $live['status'] === 'current') {
                        continue;
                    }

                    $title = (string) ($content->title ?: $content->slug);
                    $changes = is_array($live['changes'] ?? null) ? $live['changes'] : [];
                    $warnings[] = $changes !== []
                        ? $title.': the live copy still differs after pushing: '.implode(', ', $changes).'.'
                        : $title.': the live copy still differs after pushing.';
                }
            } catch (Throwable $exception) {
                $verified = false;
                Log::warning('Content push verification failed', ['message' => $exception->getMessage()]);
                $warnings[] = 'Could not verify the live site after pushing: '.$exception->getMessage();
            }
        }

        $pending = $verified ? ($remaining + $failed) : $failed;
        $synced = $verified ? ($failed === 0 && $remaining === 0) : ($failed === 0 ? null : false);

        $payload = [
            'ok' => $failed === 0,
            'synced' => $synced,
            'dry_run' => false,
            'target' => ['url' => ContentPush::targetUrl()],
            'summary' => [
                'pending' => $pending,
                'created' => $created,
                'updated' => $updated,
                'unchanged' => $alreadyCurrent,
                'skipped' => 0,
                'failed' => $failed,
            ],
            'sections' => $this->buildSections($contents, $freshStatuses ?? $statuses, $pushedStatuses, $verified),
            'items' => $items,
            'warnings' => array_values(array_unique($warnings)),
        ];

        $this->writePayload($payload, $json);

        if (! $json) {
            $this->renderPushReport($payload);
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array<int, Content>  $contents
     * @param  array<string, array{status: string, hash: ?string, changes: array<int, string>}>  $statuses
     * @return array<string, mixed>
     */
    private function statusPayload(array $contents, array $statuses): array
    {
        $sections = $this->buildSections($contents, $statuses, [], true);
        $summary = ['pending' => 0, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0];
        $items = [];

        foreach ($sections as $section) {
            $summary['pending'] += $section['pending'];
            $summary['created'] += $section['created'];
            $summary['updated'] += $section['updated'];
            $summary['unchanged'] += $section['unchanged'];
            $summary['skipped'] += $section['skipped'];
            $summary['failed'] += $section['failed'];
        }

        foreach ($contents as $content) {
            $live = $statuses[$content->type.':'.$content->slug] ?? ['status' => 'outdated', 'changes' => []];

            if ($live['status'] === 'current') {
                continue;
            }

            $items[] = [
                'type' => (string) $content->type,
                'slug' => (string) $content->slug,
                'title' => (string) ($content->title ?: $content->slug),
                'status' => $live['status'],
                'changes' => array_values(array_map('strval', $live['changes'] ?? [])),
                'message' => null,
            ];
        }

        return [
            'ok' => true,
            'synced' => $summary['pending'] === 0,
            'dry_run' => true,
            'target' => ['url' => ContentPush::targetUrl()],
            'summary' => $summary,
            'sections' => $sections,
            'items' => $items,
            'warnings' => [],
        ];
    }

    /**
     * Per-type counters. `$statuses` is the live-site status (after pushing
     * when the caller verified it, otherwise the pre-push status);
     * `$pushedStatuses` maps "type:slug" to created / updated / failed for
     * entries this run pushed.
     *
     * @param  array<int, Content>  $contents
     * @param  array<string, array{status: string, hash?: ?string, changes?: array<int, string>}>  $statuses
     * @param  array<string, string>  $pushedStatuses
     * @return array<int, array{id: string, label: string, created: int, updated: int, unchanged: int, skipped: int, failed: int, pending: int}>
     */
    private function buildSections(array $contents, array $statuses, array $pushedStatuses, bool $verified): array
    {
        $rows = [];

        foreach ($contents as $content) {
            $type = (string) $content->type;
            $key = $type.':'.$content->slug;

            if (! isset($rows[$type])) {
                $rows[$type] = [
                    'id' => $type,
                    'label' => (string) (Content::TYPE_LABELS[$type] ?? ucfirst($type)),
                    'created' => 0,
                    'updated' => 0,
                    'unchanged' => 0,
                    'skipped' => 0,
                    'failed' => 0,
                    'pending' => 0,
                ];
            }

            $pushed = $pushedStatuses[$key] ?? null;
            $live = $statuses[$key] ?? ['status' => 'outdated'];

            if ($pushed === 'created' || $pushed === 'updated') {
                $rows[$type][$pushed]++;

                if ($verified && $live['status'] !== 'current') {
                    $rows[$type]['pending']++;
                }

                continue;
            }

            if ($pushed === 'failed') {
                $rows[$type]['failed']++;

                continue;
            }

            if ($live['status'] === 'missing') {
                $rows[$type]['created']++;
                $rows[$type]['pending']++;
            } elseif ($live['status'] === 'outdated') {
                $rows[$type]['updated']++;
                $rows[$type]['pending']++;
            } else {
                $rows[$type]['unchanged']++;
            }
        }

        $positions = array_flip(self::PUSH_ORDER);

        uksort($rows, static function (string $a, string $b) use ($positions): int {
            return ($positions[$a] ?? PHP_INT_MAX) <=> ($positions[$b] ?? PHP_INT_MAX);
        });

        return array_values($rows);
    }

    /**
     * @param  array<int, Content>  $contents
     * @param  array<string, array{status: string, hash?: ?string, changes?: array<int, string>}>  $statuses
     */
    private function countPending(array $contents, array $statuses): int
    {
        $pending = 0;

        foreach ($contents as $content) {
            $live = $statuses[$content->type.':'.$content->slug] ?? ['status' => 'outdated'];

            if ($live['status'] !== 'current') {
                $pending++;
            }
        }

        return $pending;
    }

    /**
     * Selected content types, or null when an unknown type was given.
     *
     * @return array<int, string>|null
     */
    private function selectedTypes(): ?array
    {
        $available = array_keys(Content::TYPE_MODELS);
        $requested = array_values(array_filter((array) $this->option('type'), 'is_string'));

        if ($requested === []) {
            return $available;
        }

        $types = [];

        foreach ($requested as $value) {
            foreach (explode(',', $value) as $name) {
                $name = trim(strtolower($name));

                if ($name === '') {
                    continue;
                }

                if (! in_array($name, $available, true)) {
                    return null;
                }

                if (! in_array($name, $types, true)) {
                    $types[] = $name;
                }
            }
        }

        return $types === [] ? $available : $types;
    }

    /**
     * @param  array<int, string>  $types
     * @return array<int, Content>
     */
    private function loadContents(array $types): array
    {
        $contents = Content::query()
            ->whereIn('type', $types)
            ->with(['featuredImage', 'meta', 'faqs', 'terms', 'author:id,email,name'])
            ->orderBy('id')
            ->get()
            ->all();

        $positions = array_flip(self::PUSH_ORDER);

        usort($contents, static function (Content $a, Content $b) use ($positions): int {
            $positionA = $positions[$a->type] ?? PHP_INT_MAX;
            $positionB = $positions[$b->type] ?? PHP_INT_MAX;

            return ($positionA <=> $positionB) ?: ($a->id <=> $b->id);
        });

        return $contents;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writePayload(array $payload, bool $json): void
    {
        if (! $json) {
            return;
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        $this->output->writeln(
            $encoded !== false ? $encoded : '{"ok":false,"error":"The push result could not be encoded as JSON."}',
            OutputInterface::OUTPUT_RAW
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function renderStatusReport(array $payload): void
    {
        $rows = [];

        foreach ((array) ($payload['sections'] ?? []) as $section) {
            $rows[] = [
                $section['id'],
                $section['created'],
                $section['updated'],
                $section['unchanged'],
                $section['pending'],
            ];
        }

        if ($rows !== []) {
            $this->table(['Type', 'New', 'Changed', 'Up to date', 'Pending'], $rows);
        } else {
            $this->line('No local content entries were found.');
        }

        $summary = (array) ($payload['summary'] ?? []);
        $this->info(($payload['synced'] ?? false)
            ? 'Content is in sync with the live site.'
            : 'Content is out of sync: '.(int) ($summary['pending'] ?? 0).' item(s) would be pushed to '.ContentPush::targetUrl().'.');

        if (($payload['items'] ?? []) !== []) {
            $this->line('Pending items:');

            foreach (array_slice((array) $payload['items'], 0, 50) as $item) {
                $changes = is_array($item['changes'] ?? null) && $item['changes'] !== []
                    ? ' ('.implode(', ', $item['changes']).')'
                    : '';

                $this->line(' - '.$item['type'].':'.$item['slug'].' ['.$item['status'].']'.$changes);
            }

            if (count((array) $payload['items']) > 50) {
                $this->line(' … and '.(count((array) $payload['items']) - 50).' more');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function renderPushReport(array $payload): void
    {
        $rows = [];

        foreach ((array) ($payload['items'] ?? []) as $item) {
            $rows[] = [$item['title'], $item['type'], $item['status'], (string) ($item['message'] ?? '')];
        }

        if ($rows !== []) {
            $this->table(['Title', 'Type', 'Result', 'Message'], $rows);
        } else {
            $this->info('Nothing to push - the content is already up to date on the live site.');
        }

        $summary = (array) ($payload['summary'] ?? []);
        $this->info(sprintf(
            'Pushed %d item(s) to %s (%d created, %d updated, %d already up to date, %d failed).',
            (int) ($summary['created'] ?? 0) + (int) ($summary['updated'] ?? 0),
            ContentPush::targetUrl(),
            (int) ($summary['created'] ?? 0),
            (int) ($summary['updated'] ?? 0),
            (int) ($summary['unchanged'] ?? 0),
            (int) ($summary['failed'] ?? 0),
        ));

        $warnings = (array) ($payload['warnings'] ?? []);

        if ($warnings !== []) {
            $this->warn(count($warnings).' warning(s):');

            foreach (array_slice($warnings, 0, 50) as $warning) {
                $this->line(' - '.(string) $warning);
            }
        }
    }

    private function failPush(string $message, bool $json): int
    {
        if ($json) {
            $this->output->writeln(
                json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
                    ?: '{"ok":false,"error":"The push failed."}',
                OutputInterface::OUTPUT_RAW
            );
        } else {
            $this->error($message);
        }

        return self::FAILURE;
    }
}
