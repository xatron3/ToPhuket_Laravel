<?php

namespace App\Services\Push;

use App\Models\Content;
use App\Models\Media;
use App\Support\ContentPush;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Sends one content entry (and the media it references) from this site to the
 * live site's /api/push/* endpoints.
 */
class ContentPusher
{
    /**
     * Entries sent per /api/push/status request (the endpoint accepts up to 200).
     */
    private const STATUS_BATCH_SIZE = 100;

    public function __construct(
        private readonly PushPayload $payload,
        private readonly ContentFingerprint $fingerprints,
    ) {}

    /**
     * Push the media referenced by the content, then the content itself.
     *
     * @return array{status: string, id: ?int, url: ?string, warnings: array<int, string>, media_pushed: int, media_uploaded: int}
     */
    public function push(Content $content): array
    {
        $built = $this->payload->content($content);
        $uploaded = 0;

        foreach ($built['media'] as $media) {
            $result = $this->pushMedia($media);
            $uploaded += $result['uploaded'] ? 1 : 0;
        }

        $response = $this->client()->post('/api/push/content', $built['payload'])->throw()->json();

        return [
            'status' => (string) ($response['status'] ?? 'updated'),
            'id' => isset($response['id']) ? (int) $response['id'] : null,
            'url' => isset($response['url']) ? (string) $response['url'] : null,
            'warnings' => array_values(array_map('strval', (array) ($response['warnings'] ?? []))),
            'media_pushed' => count($built['media']),
            'media_uploaded' => $uploaded,
        ];
    }

    /**
     * Push one media entry. Files are only sent when the live site does not
     * have the image yet.
     *
     * @return array{status: string, uploaded: bool}
     */
    public function pushMedia(Media $media): array
    {
        $exists = (bool) $this->client()
            ->get('/api/push/media/exists', ['path' => (string) $media->file_path])
            ->throw()
            ->json('exists', false);

        $response = $this->client()
            ->post('/api/push/media', $this->payload->media($media, ! $exists))
            ->throw()
            ->json();

        return [
            'status' => (string) ($response['status'] ?? ($exists ? 'updated' : 'created')),
            'uploaded' => ! $exists,
        ];
    }

    /**
     * Connection check against the live site.
     *
     * @return array<string, mixed>
     */
    public function testConnection(): array
    {
        return (array) $this->client()->get('/api/push/ping')->throw()->json();
    }

    /**
     * Local fingerprint for a content entry.
     */
    public function fingerprint(Content $content): string
    {
        return $this->fingerprints->forContent($content);
    }

    /**
     * Ask the live site whether the given entries exist there and whether the
     * live copies still match the local fingerprints. Returns entries keyed by
     * "type:slug", each with status missing / outdated / current and the names
     * of the fields that differ for outdated entries.
     *
     * @param  array<int, Content>  $contents
     * @return array<string, array{status: string, hash: ?string, changes: array<int, string>, values: array<string, mixed>}>
     */
    public function statuses(array $contents): array
    {
        return $this->report($contents)['items'];
    }

    /**
     * Like statuses(), but also reports whether the live site returned
     * per-field change details. A live site running an older version of the
     * push endpoints only returns the whole-payload hash and omits `changes`.
     *
     * @param  array<int, Content>  $contents
     * @return array{items: array<string, array{status: string, hash: ?string, changes: array<int, string>, values: array<string, mixed>}>, detailed: bool}
     */
    public function report(array $contents): array
    {
        $items = [];
        $detailed = true;

        foreach (array_chunk($contents, self::STATUS_BATCH_SIZE) as $chunk) {
            $batch = $this->statusBatch($chunk);
            $items = array_merge($items, $batch['items']);
            $detailed = $detailed && $batch['detailed'];
        }

        return ['items' => $items, 'detailed' => $detailed];
    }

    /**
     * @param  array<int, Content>  $contents
     * @return array{items: array<string, array{status: string, hash: ?string, changes: array<int, string>, values: array<string, mixed>}>, detailed: bool}
     */
    private function statusBatch(array $contents): array
    {
        $items = [];
        $wanted = [];

        foreach ($contents as $content) {
            $payload = $this->payload->content($content)['payload'];

            $wanted[$content->type.':'.$content->slug] = true;
            $items[] = [
                'type' => (string) $content->type,
                'slug' => (string) $content->slug,
                'hash' => $this->fingerprints->hash($payload),
                'parts' => $this->fingerprints->parts($payload),
            ];
        }

        if ($items === []) {
            return ['items' => [], 'detailed' => true];
        }

        $response = $this->client()->post('/api/push/status', ['items' => $items])->throw()->json();
        $statuses = [];
        $returned = 0;
        $detailed = true;

        foreach ((array) ($response['items'] ?? []) as $item) {
            if (! is_array($item) || ! isset($item['type'], $item['slug'])) {
                continue;
            }

            $key = $item['type'].':'.$item['slug'];

            if (! isset($wanted[$key])) {
                continue;
            }

            $returned++;

            if (! array_key_exists('changes', $item)) {
                $detailed = false;
            }

            $statuses[$key] = [
                'status' => in_array($item['status'] ?? '', ['missing', 'outdated', 'current'], true)
                    ? (string) $item['status']
                    : 'outdated',
                'hash' => isset($item['hash']) ? (string) $item['hash'] : null,
                'changes' => array_values(array_filter(array_map(
                    static fn ($change): ?string => is_string($change) && $change !== '' ? $change : null,
                    (array) ($item['changes'] ?? [])
                ))),
                'values' => $this->changeValues($item['values'] ?? []),
            ];
        }

        if ($returned === 0) {
            $detailed = false;
        }

        return ['items' => $statuses, 'detailed' => $detailed];
    }

    /**
     * Live values of the changed fields, keyed by part name. Older live sites
     * omit this key, which simply leaves the diff unavailable.
     *
     * @return array<string, mixed>
     */
    private function changeValues(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $clean = [];

        foreach ($values as $part => $value) {
            if (is_string($part) && $part !== '') {
                $clean[$part] = $value;
            }
        }

        return $clean;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(ContentPush::targetUrl())
            ->withToken(ContentPush::token())
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('push.connect_timeout', 10))
            ->timeout((int) config('push.timeout', 120));
    }
}
