<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Media;
use App\Services\Push\ContentFingerprint;
use App\Services\Push\ContentReceiver;
use App\Support\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Token-protected endpoints a dev or staging site uses to push content and
 * media to this (live) site. Every route requires the bearer token configured
 * in CONTENT_PUSH_TOKEN.
 */
class ContentPushController extends Controller
{
    /**
     * Connection check with a few live-site counts.
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'site' => Site::name(),
            'url' => rtrim((string) config('app.url'), '/'),
            'sync_version' => 3,
            'contents' => Content::query()->count(),
            'media' => Media::query()->count(),
        ]);
    }

    /**
     * Whether a media record with the given file path already exists here and
     * its main image file is present on disk. A record without the file makes
     * the pushing site send the image again so the live copy is not left with
     * a broken image.
     */
    public function mediaExists(Request $request): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:255'],
        ]);

        $media = Media::query()->where('file_path', $data['path'])->first(['id', 'file_path']);
        $exists = $media !== null && Storage::disk('public')->exists('uploads/'.$media->file_path);

        return response()->json([
            'exists' => $exists,
            'file_exists' => $exists,
            'id' => $media?->id,
            'file_path' => $media?->file_path,
        ]);
    }

    /**
     * Report which entries exist on this (live) site and whether their content
     * still matches the fingerprint sent by the pushing site. Entries are
     * reported as missing (not on the live site), outdated (changed locally)
     * or current (already up to date). For outdated entries, `changes` lists
     * the fields that differ when the pushing site sent per-field parts and
     * `values` carries the live value of each changed field so the pushing site
     * can show an exact diff.
     */
    public function status(Request $request, ContentFingerprint $fingerprint): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:200'],
            'items.*.type' => ['required', 'string', Rule::in(array_keys(Content::TYPE_MODELS))],
            'items.*.slug' => ['required', 'string', 'max:255'],
            'items.*.hash' => ['required', 'string', 'max:64'],
            'items.*.parts' => ['nullable', 'array', 'max:200'],
            'items.*.parts.*' => ['string', 'max:64'],
        ]);

        $items = [];

        foreach ($data['items'] as $item) {
            $modelClass = Content::modelClassForType($item['type']);
            $content = $modelClass::query()->where('slug', $item['slug'])->first();

            if (! $content) {
                $items[] = [
                    'type' => $item['type'],
                    'slug' => $item['slug'],
                    'status' => 'missing',
                    'hash' => null,
                    'changes' => [],
                    'values' => [],
                ];

                continue;
            }

            $live = $fingerprint->forContentWithParts($content);
            $localParts = is_array($item['parts'] ?? null) ? $item['parts'] : null;
            $changes = $localParts === null ? [] : $fingerprint->changes($localParts, $live['parts']);

            $status = $localParts === null
                ? (hash_equals($live['hash'], (string) $item['hash']) ? 'current' : 'outdated')
                : ($changes === [] ? 'current' : 'outdated');

            $items[] = [
                'type' => $item['type'],
                'slug' => $item['slug'],
                'status' => $status,
                'hash' => $live['hash'],
                'changes' => $changes,
                'values' => $fingerprint->partValues($live['payload'], $changes),
            ];
        }

        return response()->json(['items' => $items]);
    }

    /**
     * Create or update a media record and write its image files.
     */
    public function media(Request $request, ContentReceiver $receiver): JsonResponse
    {
        $data = $request->validate([
            'file_path' => ['required', 'string', 'max:255', 'regex:#^(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp|gif)$#i'],
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mime_type' => ['nullable', 'string', 'max:100'],
            'width' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'height' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'filesize' => ['nullable', 'integer', 'min:0'],
            'sizes' => ['nullable', 'array'],
            'sizes.*.file' => ['required', 'string', 'max:255', 'regex:#^[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp|gif)$#i'],
            'sizes.*.width' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sizes.*.height' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'files' => ['nullable', 'array', 'max:12'],
            'files.*' => ['string', 'max:12000000'],
        ]);

        $result = $receiver->storeMedia($data);

        return response()->json([
            'status' => $result['created'] ? 'created' : 'updated',
            'id' => $result['media']->id,
            'file_path' => $result['media']->file_path,
            'files_written' => $result['files_written'],
            'warnings' => $result['warnings'],
        ]);
    }

    /**
     * Create or update a content entry with its custom fields, FAQs and terms.
     */
    public function content(Request $request, ContentReceiver $receiver): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(Content::TYPE_MODELS))],
            'slug' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['publish', 'draft'])],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string'],
            'view' => ['nullable', 'string', 'max:255'],
            'menu_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'published_at' => ['nullable', 'date'],
            'modified_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
            'canonical_url' => ['nullable', 'url', 'max:2048'],
            'robots_noindex' => ['nullable', 'boolean'],
            'robots_nofollow' => ['nullable', 'boolean'],
            'author' => ['nullable', 'array'],
            'author.email' => ['nullable', 'string', 'max:255'],
            'author.name' => ['nullable', 'string', 'max:255'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'meta' => ['nullable', 'array'],
            'faqs' => ['nullable', 'array', 'max:100'],
            'faqs.*.question' => ['nullable', 'string', 'max:500'],
            'faqs.*.answer' => ['nullable', 'string'],
            'terms' => ['nullable', 'array', 'max:100'],
            'terms.*.taxonomy' => ['required', 'string', 'max:64'],
            'terms.*.name' => ['nullable', 'string', 'max:255'],
            'terms.*.slug' => ['required', 'string', 'max:255'],
            'terms.*.description' => ['nullable', 'string'],
            'source' => ['nullable', 'array'],
        ]);

        $result = $receiver->storeContent($data);
        $content = $result['content'];

        return response()->json([
            'status' => $result['created'] ? 'created' : 'updated',
            'id' => $content->id,
            'type' => $content->type,
            'slug' => $content->slug,
            'url' => $content->absoluteUrl(),
            'faqs' => $content->faqs()->count(),
            'terms' => $content->terms()->count(),
            'warnings' => $result['warnings'],
        ]);
    }
}
