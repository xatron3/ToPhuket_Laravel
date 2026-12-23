<?php

namespace App\Support;

use App\Models\AdOrder;
use App\Models\Content;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resolves the content items that are actively promoted through paid orders
 * so the homepage, hubs and detail pages can prioritise them with a
 * Sponsored badge.
 */
class Promotions
{
    /** @var array<string, string> */
    public const PRODUCT_KEYS = [
        'hotel' => 'promoted_hotel',
        'restaurant' => 'promoted_restaurant',
        'activity' => 'promoted_activity',
        'post' => 'promoted_post',
    ];

    public static function activeQuery(): Builder
    {
        $now = now();

        return AdOrder::query()
            ->whereNotNull('content_id')
            ->whereNotNull('paid_at')
            ->where('status', AdOrder::STATUS_ACTIVE)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * Published content that is currently promoted for a content type.
     *
     * @return Collection<int, Content>
     */
    public static function content(string $contentType, int $limit = 0): Collection
    {
        $productKey = self::PRODUCT_KEYS[$contentType] ?? null;
        $class = Content::modelClassForType($contentType);

        if ($productKey === null || $class === null) {
            return collect();
        }

        $orders = self::activeQuery()
            ->where('product_key', $productKey)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        if ($orders->isEmpty()) {
            return collect();
        }

        $ids = $orders->pluck('content_id')->filter()->unique()->values()->all();

        $contents = $class::query()
            ->published()
            ->with(['featuredImage', 'meta', 'terms', 'categories', 'author'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $items = $orders
            ->map(fn (AdOrder $order) => $contents->get($order->content_id))
            ->filter()
            ->unique('id')
            ->values();

        return $limit > 0 ? $items->take($limit)->values() : $items;
    }

    /**
     * Put currently promoted items ahead of a regular collection.
     *
     * @param  Collection<int, Content>  $items
     * @return Collection<int, Content>
     */
    public static function mergeInto(string $contentType, Collection $items): Collection
    {
        $promoted = self::content($contentType);

        if ($promoted->isEmpty()) {
            return $items->values();
        }

        $promotedIds = $promoted->pluck('id')->all();

        return $promoted
            ->concat($items->reject(fn (Content $item): bool => in_array($item->id, $promotedIds, true)))
            ->unique('id')
            ->values();
    }

    /**
     * @return array<int, int>
     */
    public static function activeContentIds(?string $contentType = null): array
    {
        $query = self::activeQuery();

        if ($contentType !== null) {
            $productKey = self::PRODUCT_KEYS[$contentType] ?? null;

            if ($productKey === null) {
                return [];
            }

            $query->where('product_key', $productKey);
        }

        return $query->pluck('content_id')
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public static function isPromoted(int $contentId): bool
    {
        return self::activeQuery()->where('content_id', $contentId)->exists();
    }
}
