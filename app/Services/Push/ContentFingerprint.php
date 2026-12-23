<?php

namespace App\Services\Push;

use App\Models\Content;

/**
 * Stable fingerprint of a content payload. The dev site hashes the payload it
 * wants to push and the live site hashes the payload built from its own copy;
 * equal hashes mean the live copy already matches the dev copy.
 *
 * Volatile values (modification timestamps and the source site details) are
 * left out so re-saving content without changing it does not look changed.
 */
class ContentFingerprint
{
    public function __construct(private readonly PushPayload $payload) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function hash(array $payload): string
    {
        return sha1((string) json_encode([
            'type' => $payload['type'] ?? null,
            'slug' => $payload['slug'] ?? null,
            'title' => $payload['title'] ?? null,
            'status' => $payload['status'] ?? null,
            'excerpt' => $payload['excerpt'] ?? null,
            'content' => $payload['content'] ?? null,
            'view' => $payload['view'] ?? null,
            'menu_order' => (int) ($payload['menu_order'] ?? 0),
            'published_at' => $payload['published_at'] ?? null,
            'seo_title' => $payload['seo_title'] ?? null,
            'seo_description' => $payload['seo_description'] ?? null,
            'canonical_url' => $payload['canonical_url'] ?? null,
            'robots_noindex' => (bool) ($payload['robots_noindex'] ?? false),
            'robots_nofollow' => (bool) ($payload['robots_nofollow'] ?? false),
            'author' => is_array($payload['author'] ?? null) ? ($payload['author']['email'] ?? null) : null,
            'featured_image' => $payload['featured_image'] ?? null,
            'meta' => $payload['meta'] ?? [],
            'faqs' => $payload['faqs'] ?? [],
            'terms' => $payload['terms'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Per-field fingerprints of a payload, keyed by a stable part name
     * ("title", "meta.address", "faqs", ...). Both sites compute the same part
     * names, so comparing them shows which fields changed without sending the
     * full payload back and forth.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    public function parts(array $payload): array
    {
        $parts = [
            'type' => $this->partValue($payload['type'] ?? null),
            'slug' => $this->partValue($payload['slug'] ?? null),
            'title' => $this->partValue($payload['title'] ?? null),
            'status' => $this->partValue($payload['status'] ?? null),
            'excerpt' => $this->partValue($payload['excerpt'] ?? null),
            'content' => $this->partValue($payload['content'] ?? null),
            'view' => $this->partValue($payload['view'] ?? null),
            'menu_order' => $this->partValue((int) ($payload['menu_order'] ?? 0)),
            'published_at' => $this->partValue($payload['published_at'] ?? null),
            'seo_title' => $this->partValue($payload['seo_title'] ?? null),
            'seo_description' => $this->partValue($payload['seo_description'] ?? null),
            'canonical_url' => $this->partValue($payload['canonical_url'] ?? null),
            'robots' => $this->partValue([
                (bool) ($payload['robots_noindex'] ?? false),
                (bool) ($payload['robots_nofollow'] ?? false),
            ]),
            'author' => $this->partValue(is_array($payload['author'] ?? null) ? ($payload['author']['email'] ?? null) : null),
            'featured_image' => $this->partValue($payload['featured_image'] ?? null),
            'faqs' => $this->partValue($payload['faqs'] ?? []),
            'terms' => $this->partValue($payload['terms'] ?? []),
        ];

        foreach ((array) ($payload['meta'] ?? []) as $name => $value) {
            $parts['meta.'.$name] = $this->partValue($value);
        }

        return $parts;
    }

    /**
     * Raw payload values for the given part names (e.g. "title",
     * "meta.address") so the pushing site can diff the live copy against its
     * own copy without sending the whole payload back and forth.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $parts
     * @return array<string, mixed>
     */
    public function partValues(array $payload, array $parts): array
    {
        $values = [];

        foreach ($parts as $part) {
            if (str_starts_with($part, 'meta.')) {
                $values[$part] = $payload['meta'][substr($part, 5)] ?? null;

                continue;
            }

            $values[$part] = match ($part) {
                'robots' => [
                    'noindex' => (bool) ($payload['robots_noindex'] ?? false),
                    'nofollow' => (bool) ($payload['robots_nofollow'] ?? false),
                ],
                'type', 'slug', 'title', 'status', 'excerpt', 'content', 'view', 'menu_order',
                'published_at', 'seo_title', 'seo_description', 'canonical_url', 'author',
                'featured_image', 'faqs', 'terms' => $payload[$part] ?? null,
                default => null,
            };
        }

        return $values;
    }

    /**
     * Part names whose local fingerprint differs from the live fingerprint, in
     * payload order (meta fields last).
     *
     * @param  array<string, string>  $localParts
     * @param  array<string, string>  $remoteParts
     * @return array<int, string>
     */
    public function changes(array $localParts, array $remoteParts): array
    {
        $keys = array_values(array_unique(array_merge(array_keys($localParts), array_keys($remoteParts))));
        $changes = [];

        foreach ($keys as $key) {
            if (($localParts[$key] ?? null) !== ($remoteParts[$key] ?? null)) {
                $changes[] = $key;
            }
        }

        return $changes;
    }

    /**
     * Fingerprint of a content entry as it currently exists on this site.
     */
    public function forContent(Content $content): string
    {
        return $this->hash($this->payload->content($content)['payload']);
    }

    /**
     * Fingerprint hash, per-field parts and the payload of a content entry as
     * it currently exists on this site.
     *
     * @return array{hash: string, parts: array<string, string>, payload: array<string, mixed>}
     */
    public function forContentWithParts(Content $content): array
    {
        $payload = $this->payload->content($content)['payload'];

        return [
            'hash' => $this->hash($payload),
            'parts' => $this->parts($payload),
            'payload' => $payload,
        ];
    }

    private function partValue(mixed $value): string
    {
        return sha1((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
