<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class City extends Content
{
    public const CONTENT_TYPE = 'city';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (City $city) {
            $city->type = self::CONTENT_TYPE;
        });
    }

    /**
     * Guides / blog posts linked to this city through the `city` field.
     *
     * @return array<int, Article>
     */
    public function relatedPosts(): array
    {
        $id = (string) $this->id;

        return (new Article)->newQuery()->published()
            ->with('author')
            ->get()
            ->filter(fn (Article $article) => in_array($id, array_map('strval', $article->metaIds('city')), true))
            ->values()
            ->all();
    }

    /**
     * Every content item (restaurants, clubs, activities, hotels, beaches)
     * linked to this city through the `city` field.
     *
     * @return array<int, Content>
     */
    public function relatedContent(?string $type = null): array
    {
        // NOTE: use an explicit Content query (not Content::published()) because a
        // forwarded static call from inside a subclass would inherit City's scope.
        $query = (new Content)->newQuery()->published()->whereNotIn('type', ['page', 'post', 'city']);

        if ($type) {
            $query->where('type', $type);
        }

        $id = (string) $this->id;

        return $query->orderBy('title')->get()
            ->filter(fn (Content $item) => in_array($id, array_map('strval', $item->metaIds('city')), true))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function bestFor(): array
    {
        return array_map('strval', $this->metaList('city_best_for'));
    }
}
