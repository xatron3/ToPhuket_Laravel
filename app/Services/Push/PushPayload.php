<?php

namespace App\Services\Push;

use App\Models\Content;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Term;
use App\Models\User;
use App\Services\Admin\ContentSchema;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the JSON payloads the dev or staging site sends to the live site's
 * /api/push/* endpoints. Local IDs are replaced by stable references:
 * content relations become slugs, media fields become file paths, and image
 * files are base64 encoded so they travel with the media record.
 */
class PushPayload
{
    /**
     * Content attributes, custom fields, FAQs, terms and the media entries
     * that must be pushed before the content itself.
     *
     * @return array{payload: array<string, mixed>, media: array<int, Media>}
     */
    public function content(Content $content): array
    {
        $content->loadMissing(['meta', 'faqs', 'terms', 'featuredImage', 'author:id,email,name']);

        $fields = ContentSchema::fieldsFor($content);
        $media = [];

        if ($content->featuredImage) {
            $media[$content->featuredImage->id] = $content->featuredImage;
        }

        $meta = [];

        foreach ($fields as $name => $field) {
            $meta[$name] = $this->metaValue($field, ContentSchema::formValue($content, $field), $media);
        }

        return [
            'payload' => [
                'type' => (string) $content->type,
                'slug' => trim((string) $content->slug),
                'title' => trim((string) $content->title),
                'status' => (string) $content->status,
                'excerpt' => $this->text($content->excerpt),
                'content' => $this->text($content->content),
                'view' => $this->text($content->view),
                'menu_order' => (int) $content->menu_order,
                'published_at' => $content->published_at?->toIso8601String(),
                'modified_at' => ($content->modified_at ?? $content->updated_at)?->toIso8601String(),
                'seo_title' => $this->text($content->seo_title),
                'seo_description' => $this->text($content->seo_description),
                'canonical_url' => $this->text($content->canonical_url),
                'robots_noindex' => (bool) $content->robots_noindex,
                'robots_nofollow' => (bool) $content->robots_nofollow,
                'author' => $content->author ? [
                    'email' => trim((string) $content->author->email),
                    'name' => trim((string) $content->author->name),
                ] : null,
                'featured_image' => $content->featuredImage?->file_path,
                'meta' => $meta,
                'faqs' => $content->faqs
                    ->map(function (Faq $faq): ?array {
                        $question = trim((string) $faq->question);

                        if ($question === '') {
                            return null;
                        }

                        return [
                            'question' => $question,
                            'answer' => trim((string) ($faq->answer ?? '')),
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all(),
                'terms' => $content->terms
                    ->map(fn (Term $term) => [
                        'taxonomy' => trim((string) $term->taxonomy),
                        'name' => trim((string) $term->name),
                        'slug' => trim((string) $term->slug),
                        'description' => $this->text($term->description),
                    ])
                    ->sortBy(fn (array $term) => $term['taxonomy'].'|'.$term['slug'])
                    ->values()
                    ->all(),
                'source' => [
                    'url' => rtrim((string) config('app.url'), '/'),
                    'id' => $content->id,
                    'updated_at' => $content->updated_at?->toIso8601String(),
                ],
            ],
            'media' => array_values($media),
        ];
    }

    /**
     * Media metadata, and (when asked) the full-size image plus its generated
     * sizes base64 encoded under their file names.
     *
     * @return array<string, mixed>
     */
    public function media(Media $media, bool $includeFiles = true): array
    {
        $payload = [
            'file_path' => (string) $media->file_path,
            'title' => $media->title,
            'slug' => $media->slug,
            'alt' => $media->alt,
            'caption' => $media->caption,
            'description' => $media->description,
            'mime_type' => $media->mime_type,
            'width' => $media->width,
            'height' => $media->height,
            'filesize' => $media->filesize,
            'sizes' => $media->sizes,
        ];

        if ($includeFiles) {
            $payload['files'] = $this->mediaFiles($media);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<int, Media>  $media
     */
    private function metaValue(array $field, mixed $value, array &$media): mixed
    {
        return match ($field['type']) {
            'media' => $this->mediaRef($value, $media),
            'gallery' => $this->mediaRefs($value, $media),
            'relation' => $this->relationRefs($field, $value),
            'list', 'multicheck' => $this->stringList($value),
            default => $this->scalarMetaValue($value),
        };
    }

    /**
     * @param  array<int, Media>  $media
     */
    private function mediaRef(mixed $value, array &$media): ?string
    {
        $id = is_numeric($value) ? (int) $value : 0;

        if ($id <= 0) {
            return null;
        }

        $model = Media::query()->find($id);

        if (! $model) {
            return null;
        }

        $media[$model->id] = $model;

        return (string) $model->file_path;
    }

    /**
     * @param  array<int, Media>  $media
     * @return array<int, string>
     */
    private function mediaRefs(mixed $value, array &$media): array
    {
        $ids = $this->intList($value);

        if ($ids === []) {
            return [];
        }

        $models = Media::query()->whereIn('id', $ids)->get()->keyBy('id');
        $refs = [];

        foreach ($ids as $id) {
            $model = $models->get($id);

            if (! $model) {
                continue;
            }

            $media[$model->id] = $model;
            $refs[] = (string) $model->file_path;
        }

        return $refs;
    }

    /**
     * Content relations are sent as slugs (or author emails for user
     * relations) so the live site can resolve its own content IDs.
     *
     * @param  array<string, mixed>  $field
     * @return array<int, string>|string|null
     */
    private function relationRefs(array $field, mixed $value): array|string|null
    {
        $multiple = ! empty($field['multiple']);
        $ids = $this->intList($value);

        if ($ids === []) {
            return $multiple ? [] : null;
        }

        $relation = (string) ($field['relation'] ?? '');

        $lookup = $relation === 'user'
            ? User::query()->whereIn('id', $ids)->pluck('email', 'id')
            : Content::query()->whereIn('id', $ids)->pluck('slug', 'id');

        $refs = [];

        foreach ($ids as $id) {
            $ref = $lookup->get($id);

            if ($ref !== null && $ref !== '') {
                $refs[] = (string) $ref;
            }
        }

        return $multiple ? $refs : ($refs[0] ?? null);
    }

    /**
     * @return array<int, int>
     */
    private function intList(mixed $value): array
    {
        $items = is_array($value) ? $value : [$value];

        return array_values(array_unique(array_filter(array_map(
            static fn ($item) => is_numeric($item) ? (int) $item : 0,
            $items
        ))));
    }

    /**
     * Normalised list value (trimmed, de-duplicated, no empty items).
     *
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        $items = is_array($value) ? $value : ($value === null ? [] : [$value]);
        $items = array_map(static fn ($item) => is_scalar($item) ? trim((string) $item) : '', $items);

        return array_values(array_unique(array_filter($items, static fn (string $item) => $item !== '')));
    }

    private function scalarMetaValue(mixed $value): mixed
    {
        return is_string($value) ? trim($value) : $value;
    }

    /**
     * Trimmed string, or null when empty (matches how the receiver stores text).
     */
    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, string>
     */
    private function mediaFiles(Media $media): array
    {
        $disk = Storage::disk('public');
        $directory = dirname((string) $media->file_path);
        $prefix = 'uploads/'.($directory === '.' ? '' : $directory.'/');
        $files = [];

        $main = (string) $media->filename();

        if ($main !== '' && $disk->exists($prefix.$main)) {
            $files[$main] = base64_encode((string) $disk->get($prefix.$main));
        }

        foreach ((array) $media->sizes as $size) {
            $name = is_array($size) ? (string) ($size['file'] ?? '') : '';

            if ($name === '' || isset($files[$name]) || basename($name) !== $name) {
                continue;
            }

            if ($disk->exists($prefix.$name)) {
                $files[$name] = base64_encode((string) $disk->get($prefix.$name));
            }
        }

        return $files;
    }
}
