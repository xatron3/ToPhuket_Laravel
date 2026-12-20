<?php

namespace App\Services\Push;

use App\Models\Content;
use App\Models\Media;
use App\Models\Term;
use App\Models\User;
use App\Services\Admin\ContentSchema;
use App\Services\Admin\ContentWriter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Applies payloads sent by a dev or staging site through the /api/push/*
 * endpoints: media files and rows first, then content entries with their
 * custom fields, FAQs and taxonomy terms (persisted through ContentWriter).
 */
class ContentReceiver
{
    private const MAX_FILE_BYTES = 8 * 1024 * 1024;

    private const ALLOWED_FILE_NAME = '/^[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp|gif)$/i';

    public function __construct(private readonly ContentWriter $writer) {}

    /**
     * Create or update a media row and write its image files to the public
     * disk. Existing media (matched by file_path) only has its metadata
     * updated when no files are sent.
     *
     * @param  array<string, mixed>  $data
     * @return array{media: Media, created: bool, files_written: int, warnings: array<int, string>}
     */
    public function storeMedia(array $data): array
    {
        $filePath = ltrim((string) $data['file_path'], '/');
        $media = Media::query()->where('file_path', $filePath)->first();
        $created = $media === null;
        $media ??= new Media;
        $warnings = [];

        $files = is_array($data['files'] ?? null) ? $data['files'] : [];
        $written = $this->writeFiles($filePath, $files, $created, $warnings);

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            $title = Str::headline((string) pathinfo($filePath, PATHINFO_FILENAME)) ?: 'Image';
        }

        $media->fill([
            'title' => $title,
            'slug' => trim((string) ($data['slug'] ?? '')) ?: (Str::slug($title) ?: null),
            'alt' => $this->nullableString($data['alt'] ?? null),
            'caption' => $this->nullableString($data['caption'] ?? null),
            'description' => $this->nullableString($data['description'] ?? null),
            'file_path' => $filePath,
            'mime_type' => $this->nullableString($data['mime_type'] ?? null) ?? $media->mime_type,
            'width' => isset($data['width']) ? max(0, (int) $data['width']) : $media->width,
            'height' => isset($data['height']) ? max(0, (int) $data['height']) : $media->height,
            'filesize' => isset($data['filesize']) ? max(0, (int) $data['filesize']) : $media->filesize,
            'sizes' => is_array($data['sizes'] ?? null) ? $data['sizes'] : $media->sizes,
        ]);

        $media->save();

        return [
            'media' => $media,
            'created' => $created,
            'files_written' => $written,
            'warnings' => $warnings,
        ];
    }

    /**
     * Create or update a content entry from a push payload.
     *
     * @param  array<string, mixed>  $data
     * @return array{content: Content, created: bool, warnings: array<int, string>}
     */
    public function storeContent(array $data): array
    {
        $type = (string) $data['type'];
        $modelClass = Content::modelClassForType($type);

        if ($modelClass === null) {
            throw ValidationException::withMessages(['type' => 'Unknown content type: '.$type]);
        }

        $warnings = [];
        $content = $modelClass::query()->where('slug', (string) $data['slug'])->first();
        $created = $content === null;

        if (! $content) {
            $content = new $modelClass;
            $content->type = $type;
        }

        $attributes = [
            'title' => trim((string) $data['title']),
            'slug' => trim((string) $data['slug']),
            'status' => in_array($data['status'] ?? '', ['publish', 'draft'], true) ? (string) $data['status'] : 'publish',
            'excerpt' => $this->nullableString($data['excerpt'] ?? null),
            'content' => $this->nullableString($data['content'] ?? null),
            'menu_order' => max(0, (int) ($data['menu_order'] ?? 0)),
            'published_at' => $this->dateOrNull($data['published_at'] ?? null),
            'modified_at' => $this->dateOrNull($data['modified_at'] ?? null) ?? now(),
            'seo_title' => $this->nullableString($data['seo_title'] ?? null),
            'seo_description' => $this->nullableString($data['seo_description'] ?? null),
            'canonical_url' => $this->urlOrNull($data['canonical_url'] ?? null),
            'robots_noindex' => filter_var($data['robots_noindex'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'robots_nofollow' => filter_var($data['robots_nofollow'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'featured_image_id' => $this->resolveFeaturedImage($data['featured_image'] ?? null, $content->featured_image_id, $warnings),
        ];

        if ($type === 'page') {
            $attributes['view'] = $this->pageView($data['view'] ?? null, $warnings);
        }

        $author = is_array($data['author'] ?? null) ? $data['author'] : null;
        $authorEmail = $this->nullableString($author['email'] ?? null);

        $attributes['author_id'] = $authorEmail === null
            ? null
            : $this->authorId($authorEmail, $this->nullableString($author['name'] ?? null), $warnings);

        $saved = $this->writer->save(
            $content,
            $attributes,
            $this->metaInput($content, $data['meta'] ?? [], $warnings),
            $this->faqRows($data['faqs'] ?? []),
            $this->termIds($data['terms'] ?? []),
            false
        );

        return [
            'content' => $saved,
            'created' => $created,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * Resolve the live user for the author email in the payload. A missing
     * author user is created so the live copy keeps the same author (and
     * fingerprint) as the pushing site.
     *
     * @param  array<int, string>  $warnings
     */
    private function authorId(string $email, ?string $name, array &$warnings): int
    {
        $id = User::query()->where('email', $email)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $user = User::query()->create([
            'name' => $name ?? Str::before($email, '@'),
            'email' => $email,
            'password' => Str::password(32),
        ]);

        $warnings[] = 'Author created on the live site: '.$email;

        return (int) $user->id;
    }

    /**
     * Custom field values in the shape ContentWriter expects. Content and
     * media references are resolved by slug / file path to this site's IDs.
     *
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    private function metaInput(Content $content, mixed $rawMeta, array &$warnings): array
    {
        $rawMeta = is_array($rawMeta) ? $rawMeta : [];
        $input = [];

        foreach (ContentSchema::fieldsFor($content) as $name => $field) {
            $input[$name] = $this->metaValue($field, $rawMeta[$name] ?? null, $warnings);
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<int, string>  $warnings
     */
    private function metaValue(array $field, mixed $value, array &$warnings): mixed
    {
        return match ($field['type']) {
            'media' => $this->mediaValue($value, $warnings),
            'gallery' => $this->galleryValue($value, $warnings),
            'relation' => $this->relationValue($field, $value, $warnings),
            default => $value,
        };
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function mediaValue(mixed $value, array &$warnings): ?int
    {
        $path = $this->nullableString($value);

        if ($path === null) {
            return null;
        }

        $id = Media::query()->where('file_path', $path)->value('id');

        if ($id === null) {
            $warnings[] = 'Media not found on the live site (push the media first): '.$path;

            return null;
        }

        return (int) $id;
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array<int, int>
     */
    private function galleryValue(mixed $value, array &$warnings): array
    {
        $paths = array_values(array_filter(array_map(
            fn ($item) => $this->nullableString($item),
            is_array($value) ? $value : []
        )));

        if ($paths === []) {
            return [];
        }

        $ids = Media::query()->whereIn('file_path', $paths)->pluck('id', 'file_path');
        $result = [];

        foreach ($paths as $path) {
            $id = $ids->get($path);

            if ($id === null) {
                $warnings[] = 'Media not found on the live site (push the media first): '.$path;

                continue;
            }

            $result[] = (int) $id;
        }

        return array_values(array_unique($result));
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<int, string>  $warnings
     * @return array<int, int>|int|null
     */
    private function relationValue(array $field, mixed $value, array &$warnings): array|int|null
    {
        $multiple = ! empty($field['multiple']);
        $refs = array_values(array_filter(array_map(
            fn ($item) => $this->nullableString($item),
            is_array($value) ? $value : ($value === null ? [] : [$value])
        )));

        if ($refs === []) {
            return $multiple ? [] : null;
        }

        $relation = (string) ($field['relation'] ?? '');

        if ($relation === 'user') {
            $lookup = User::query()->whereIn('email', $refs)->pluck('id', 'email');
            $label = 'author';
        } else {
            $type = $relation === 'city' ? 'city' : $relation;
            $lookup = Content::query()->where('type', $type)->whereIn('slug', $refs)->pluck('id', 'slug');
            $label = $type;
        }

        $ids = [];

        foreach ($refs as $ref) {
            $id = $lookup->get($ref);

            if ($id === null) {
                $warnings[] = 'Unknown '.$label.' reference on the live site: '.$ref;

                continue;
            }

            $ids[] = (int) $id;
        }

        $ids = array_values(array_unique($ids));

        return $multiple ? $ids : ($ids[0] ?? null);
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function resolveFeaturedImage(mixed $path, ?int $currentId, array &$warnings): ?int
    {
        $path = $this->nullableString($path);

        if ($path === null) {
            return null;
        }

        $id = Media::query()->where('file_path', $path)->value('id');

        if ($id === null) {
            $warnings[] = 'Featured image not found on the live site (push the media first): '.$path;

            return $currentId;
        }

        return (int) $id;
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function pageView(mixed $value, array &$warnings): ?string
    {
        $view = $this->nullableString($value);

        if ($view === null) {
            return null;
        }

        if (! array_key_exists($view, ContentSchema::PAGE_VIEWS)) {
            $warnings[] = 'Unknown page view on the live site: '.$view;

            return null;
        }

        return $view;
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqRows(mixed $faqs): array
    {
        $rows = [];

        foreach (is_array($faqs) ? $faqs : [] as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = $this->nullableString($faq['question'] ?? null);

            if ($question === null) {
                continue;
            }

            $rows[] = [
                'question' => $question,
                'answer' => (string) ($this->nullableString($faq['answer'] ?? null) ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, int>
     */
    private function termIds(mixed $terms): array
    {
        $ids = [];

        foreach (is_array($terms) ? $terms : [] as $termData) {
            if (! is_array($termData)) {
                continue;
            }

            $taxonomy = trim((string) ($termData['taxonomy'] ?? ''));
            $slug = trim((string) ($termData['slug'] ?? ''));

            if ($taxonomy === '' || $slug === '') {
                continue;
            }

            $name = trim((string) ($termData['name'] ?? ''));

            $term = Term::query()->firstOrNew(['taxonomy' => $taxonomy, 'slug' => $slug]);
            $term->name = $name !== '' ? $name : Str::headline($slug);

            if (array_key_exists('description', $termData)) {
                $term->description = $this->nullableString($termData['description']);
            }

            $term->save();

            $ids[] = (int) $term->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $files
     * @param  array<int, string>  $warnings
     */
    private function writeFiles(string $filePath, array $files, bool $created, array &$warnings): int
    {
        if ($files === []) {
            if ($created) {
                throw ValidationException::withMessages([
                    'files' => 'The main image file is required when the media record does not exist on the live site yet.',
                ]);
            }

            return 0;
        }

        $mainName = basename($filePath);

        if (! array_key_exists($mainName, $files)) {
            throw ValidationException::withMessages([
                'files' => 'The files map must contain the main image file: '.$mainName,
            ]);
        }

        $disk = Storage::disk('public');
        $directory = dirname($filePath);
        $prefix = 'uploads/'.($directory === '.' ? '' : $directory.'/');
        $written = 0;

        foreach ($files as $name => $encoded) {
            $name = (string) $name;

            if (basename($name) !== $name || preg_match(self::ALLOWED_FILE_NAME, $name) !== 1) {
                throw ValidationException::withMessages([
                    'files' => 'Invalid image file name: '.$name,
                ]);
            }

            $binary = base64_decode((string) $encoded, true);

            if ($binary === false || $binary === '') {
                $warnings[] = 'Skipped unreadable image data for '.$name;

                continue;
            }

            if (strlen($binary) > self::MAX_FILE_BYTES) {
                throw ValidationException::withMessages([
                    'files' => 'Image file is larger than 8 MB: '.$name,
                ]);
            }

            if (getimagesizefromstring($binary) === false) {
                throw ValidationException::withMessages([
                    'files' => 'The pushed file is not a readable image: '.$name,
                ]);
            }

            $disk->put($prefix.$name, $binary);
            $written++;
        }

        return $written;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function dateOrNull(mixed $value): ?Carbon
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function urlOrNull(mixed $value): ?string
    {
        $url = $this->nullableString($value);

        return $url !== null && filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }
}
