<?php

namespace App\Services\Admin;

use App\Models\Content;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Persists content entries together with their custom fields (content_meta),
 * FAQs and taxonomy terms.
 */
class ContentWriter
{
    /**
     * Old single-image hotel gallery fields, replaced by `hotel_gallery`.
     *
     * @var array<int, string>
     */
    private const LEGACY_HOTEL_GALLERY_FIELDS = [
        'hotel_gallery_1',
        'hotel_gallery_2',
        'hotel_gallery_3',
        'hotel_gallery_4',
        'hotel_gallery_5',
        'hotel_gallery_6',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $metaInput
     * @param  array<int, array{question?: ?string, answer?: ?string}>  $faqRows
     * @param  array<int, int|string>  $termIds
     * @param  bool  $autoPublishDate  Fill in a missing publish date for published entries (admin form saves); content pushes pass false so the live copy mirrors the pushed payload exactly.
     */
    public function save(Content $content, array $attributes, array $metaInput, array $faqRows, array $termIds, bool $autoPublishDate = true): Content
    {
        return DB::transaction(function () use ($content, $attributes, $metaInput, $faqRows, $termIds, $autoPublishDate): Content {
            $content->fill($attributes);

            if (trim((string) $content->slug) === '') {
                $content->slug = $this->uniqueSlug((string) $content->type, (string) $content->title, $content->id);
            }

            if ($autoPublishDate && $content->status === 'publish' && ! $content->published_at) {
                $content->published_at = now();
            }

            $content->save();

            $this->saveMeta($content, $metaInput);
            $this->saveFaqs($content, $faqRows);
            $this->syncTerms($content, $termIds);

            return $content->refresh();
        });
    }

    public function delete(Content $content): void
    {
        DB::transaction(function () use ($content): void {
            $content->faqs()->delete();
            $content->meta()->delete();
            $content->terms()->detach();
            $content->delete();
        });
    }

    public function uniqueSlug(string $type, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (Content::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function saveMeta(Content $content, array $input): void
    {
        $fields = ContentSchema::fieldsFor($content);

        foreach ($fields as $name => $field) {
            $value = $this->normalizeMetaValue($field, $input[$name] ?? null);
            $existing = $content->meta()->where('name', $name)->get();

            if ($value === null) {
                $existing->each->delete();

                continue;
            }

            $row = $existing->first();

            if ($row) {
                $row->update(['value' => $value]);
                $existing->slice(1)->each->delete();
            } else {
                $content->meta()->create(['name' => $name, 'value' => $value]);
            }
        }

        if ($content->type === 'hotel' && isset($fields['hotel_gallery'])) {
            $content->meta()->whereIn('name', self::LEGACY_HOTEL_GALLERY_FIELDS)->delete();
        }
    }

    /**
     * Convert a submitted meta value into the database representation.
     * Returns null when the value should be removed.
     *
     * @param  array<string, mixed>  $field
     */
    protected function normalizeMetaValue(array $field, mixed $value): ?string
    {
        return match ($field['type']) {
            'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'tristate' => in_array((string) $value, ['0', '1'], true) ? (string) $value : null,
            'multicheck' => $this->encodeList(array_values(array_intersect(
                $this->stringList($value),
                array_map('strval', array_keys($field['options'] ?? []))
            ))),
            'list' => $this->encodeList($this->stringList($value)),
            'media' => $this->mediaValue($value),
            'gallery' => $this->galleryValue($value),
            'relation' => $this->relationValue($field, $value),
            default => $this->scalarValue($value),
        };
    }

    protected function scalarValue(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * @return array<int, string>
     */
    protected function stringList(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,\r\n]+/', (string) $value);
        $items = array_map(static fn ($item) => trim((string) $item), $items ?: []);
        $items = array_values(array_unique(array_filter($items, static fn ($item) => $item !== '')));

        return $items;
    }

    /**
     * @param  array<int, string>  $values
     */
    protected function encodeList(array $values): ?string
    {
        return $values === [] ? null : json_encode(array_values($values), JSON_UNESCAPED_UNICODE);
    }

    protected function mediaValue(mixed $value): ?string
    {
        $id = (int) $value;

        return ($id > 0 && Media::query()->whereKey($id)->exists()) ? (string) $id : null;
    }

    /**
     * Ordered list of media IDs (stored as a JSON array).
     */
    protected function galleryValue(mixed $value): ?string
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'intval',
            is_array($value) ? $value : []
        ))));

        if ($ids === []) {
            return null;
        }

        $existing = Media::query()->whereIn('id', $ids)->pluck('id')->map(static fn ($id) => (int) $id)->all();
        $ordered = array_values(array_filter($ids, static fn (int $id) => in_array($id, $existing, true)));

        return $this->encodeList(array_map('strval', $ordered));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    protected function relationValue(array $field, mixed $value): ?string
    {
        $relation = (string) ($field['relation'] ?? '');
        $multiple = ! empty($field['multiple']);

        if ($multiple) {
            $ids = array_values(array_unique(array_filter(array_map('intval', is_array($value) ? $value : []))));
            $ids = $this->existingRelationIds($relation, $ids);

            return $this->encodeList(array_map('strval', $ids));
        }

        $ids = $this->existingRelationIds($relation, [(int) $value]);

        return $ids === [] ? null : (string) $ids[0];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    protected function existingRelationIds(string $relation, array $ids): array
    {
        $ids = array_values(array_filter($ids));

        if ($ids === []) {
            return [];
        }

        if ($relation === 'user') {
            $existing = User::query()->whereIn('id', $ids)->pluck('id')->map(static fn ($id) => (int) $id)->all();
        } else {
            $query = Content::query()->whereIn('id', $ids);

            if ($relation !== 'city') {
                $query->where('type', $relation);
            }

            $existing = $query->pluck('id')->map(static fn ($id) => (int) $id)->all();
        }

        // Keep the submitted order: the order chosen on the dev site decides
        // how the live site lists these relations, and the content push
        // fingerprint compares the relation order as stored.
        return array_values(array_intersect($ids, $existing));
    }

    /**
     * @param  array<int, array{question?: ?string, answer?: ?string}>  $rows
     */
    protected function saveFaqs(Content $content, array $rows): void
    {
        $content->faqs()->delete();

        $position = 0;

        foreach ($rows as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question === '') {
                continue;
            }

            $position++;

            Faq::query()->create([
                'content_id' => $content->id,
                'position' => $position,
                'question' => $question,
                'answer' => $answer,
            ]);
        }
    }

    /**
     * @param  array<int, int|string>  $termIds
     */
    protected function syncTerms(Content $content, array $termIds): void
    {
        $taxonomies = ContentSchema::taxonomiesFor((string) $content->type);

        if ($taxonomies === []) {
            return;
        }

        $managed = Term::query()->whereIn('taxonomy', $taxonomies)->pluck('id');
        $chosen = Term::query()
            ->whereIn('taxonomy', $taxonomies)
            ->whereIn('id', array_map('intval', $termIds))
            ->pluck('id');
        $current = $content->terms()->whereIn('terms.id', $managed)->pluck('terms.id');

        $content->terms()->detach($current->diff($chosen)->all());
        $content->terms()->syncWithoutDetaching($chosen->all());
    }
}
