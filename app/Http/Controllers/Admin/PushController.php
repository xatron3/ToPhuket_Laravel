<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\Push\ContentPusher;
use App\Support\ContentPush;
use App\Support\Settings;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

    public function __construct(private readonly ContentPusher $pusher) {}

    public function index(Request $request): View
    {
        $type = (string) $request->query('type', 'all');

        if ($type !== 'all' && ! array_key_exists($type, Content::TYPE_LABELS)) {
            $type = 'all';
        }

        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $items = Content::query()
            ->with(['featuredImage', 'meta', 'faqs', 'terms', 'author:id,email,name'])
            ->when($type !== 'all', fn ($query) => $query->where('type', $type))
            ->when(in_array($status, ['publish', 'draft'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")
            ))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $statuses = [];
        $statusError = null;

        if (ContentPush::configured() && $items->isNotEmpty()) {
            try {
                $statuses = $this->statusesFor($items->getCollection()->all());
            } catch (Throwable $exception) {
                Log::warning('Content push status check failed', ['message' => $exception->getMessage()]);
                $statusError = 'Could not check the live site status: '.$this->errorMessage($exception);
            }
        }

        return view('admin.push.index', [
            'configured' => ContentPush::configured(),
            'targetUrl' => ContentPush::targetUrl(),
            'hasToken' => ContentPush::token() !== '',
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'items' => $items,
            'statuses' => $statuses,
            'statusError' => $statusError,
            'counts' => Content::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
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

            return redirect()->route('admin.push.index')->with(
                'status',
                'Connection OK - '.($info['site'] ?? 'live site')
                    .' ('.($info['contents'] ?? '?').' content items, '.($info['media'] ?? '?').' media files).'
            );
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
            $statuses = $this->statusesFor($contents);
        } catch (Throwable $exception) {
            Log::warning('Content push status check failed', ['message' => $exception->getMessage()]);

            return redirect()->route('admin.push.index')->with('error', 'Could not check the live site before pushing: '.$this->errorMessage($exception));
        }

        $results = [];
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
     * Live statuses for the given entries, keyed by "type:id"
     * (missing = not on the live site, outdated = changed locally, current = up to date).
     *
     * @param  array<int, Content>  $contents
     * @return array<string, array{status: string, hash: ?string}>
     */
    private function statusesFor(array $contents): array
    {
        $bySlug = $this->pusher->statuses($contents);
        $statuses = [];

        foreach ($contents as $content) {
            $statuses[$content->type.':'.$content->id] = $bySlug[$content->type.':'.$content->slug]
                ?? ['status' => 'outdated', 'hash' => null];
        }

        return $statuses;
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
