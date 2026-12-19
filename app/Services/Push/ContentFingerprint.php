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
     * Fingerprint of a content entry as it currently exists on this site.
     */
    public function forContent(Content $content): string
    {
        return $this->hash($this->payload->content($content)['payload']);
    }
}
