<?php

namespace App\Services;

use App\Models\Content;
use App\Support\Html;
use Illuminate\Support\Str;

/**
 * Builds marker payloads for the MapLibre maps.
 *
 * Places are plotted from the `latitude` / `longitude` custom fields on
 * content items. The homepage explorer uses every published place that has
 * coordinates.
 */
class MapService
{
    /**
     * Content types plotted on the map, in category filter order.
     *
     * @var array<string, array{label: string, singular: string, icon: string}>
     */
    public const TYPES = [
        'beach' => ['label' => 'Beaches', 'singular' => 'Beach', 'icon' => 'fa-umbrella-beach'],
        'hotel' => ['label' => 'Hotels', 'singular' => 'Hotel', 'icon' => 'fa-bed'],
        'restaurant' => ['label' => 'Restaurants', 'singular' => 'Restaurant', 'icon' => 'fa-utensils'],
        'activity' => ['label' => 'Things to do', 'singular' => 'Activity', 'icon' => 'fa-compass'],
        'club' => ['label' => 'Nightlife', 'singular' => 'Nightlife', 'icon' => 'fa-martini-glass-citrus'],
        'city' => ['label' => 'Areas', 'singular' => 'Area', 'icon' => 'fa-location-dot'],
    ];

    /**
     * Phuket island centre used as the default map view.
     *
     * @var array{0: float, 1: float}
     */
    public const DEFAULT_CENTER = [7.9519, 98.3381];

    public const DEFAULT_ZOOM = 11;

    /**
     * Radius (kilometres) around a single content page used to pick the nearby
     * places shown with the category filters.
     */
    public const NEARBY_RADIUS_KM = 5.0;

    public static function iconFor(?string $type): string
    {
        return self::TYPES[$type]['icon'] ?? 'fa-location-dot';
    }

    /**
     * Every published place with coordinates, grouped by category for the
     * homepage explorer.
     *
     * @return array{markers: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>}
     */
    public function homepage(): array
    {
        $items = Content::query()
            ->published()
            ->whereIn('type', array_keys(self::TYPES))
            ->with(['meta', 'featuredImage:id,file_path,sizes,alt,title'])
            ->orderBy('title')
            ->get(['id', 'type', 'title', 'slug', 'excerpt', 'featured_image_id']);

        $markers = [];

        foreach ($items as $item) {
            $marker = $this->marker($item);

            if ($marker !== null) {
                $markers[] = $marker;
            }
        }

        return ['markers' => $markers, 'categories' => $this->categoriesFor($markers)];
    }

    /**
     * Map payload for a single content page: the page itself (flagged as
     * `primary`) plus published places within the nearby radius so the map can
     * offer the same category filters as the homepage explorer.
     *
     * @return array{markers: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>}
     */
    public function nearby(Content $content): array
    {
        $lat = $content->latitude();
        $lng = $content->longitude();

        if ($lat === null || $lng === null) {
            return ['markers' => [], 'categories' => []];
        }

        $primary = $this->marker($content) ?? array_filter([
            'type' => (string) $content->type,
            'typeLabel' => $content->typeLabel(),
            'icon' => self::iconFor($content->type),
            'title' => trim((string) $content->title),
            'lat' => $lat,
            'lng' => $lng,
        ], static fn ($value) => $value !== null && $value !== '');

        // Visitors are already on the primary place, so the popup does not link
        // back to the same page.
        unset($primary['url']);
        $primary['primary'] = true;

        $items = Content::query()
            ->published()
            ->whereIn('type', array_keys(self::TYPES))
            ->whereKeyNot($content->getKey() ?? 0)
            ->with(['meta', 'featuredImage:id,file_path,sizes,alt,title'])
            ->orderBy('title')
            ->get(['id', 'type', 'title', 'slug', 'excerpt', 'featured_image_id']);

        $nearby = [];

        foreach ($items as $item) {
            $itemLat = $item->latitude();
            $itemLng = $item->longitude();

            if ($itemLat === null || $itemLng === null) {
                continue;
            }

            $distance = $this->distanceKm($lat, $lng, $itemLat, $itemLng);

            if ($distance > self::NEARBY_RADIUS_KM) {
                continue;
            }

            $marker = $this->marker($item);

            if ($marker !== null) {
                $nearby[] = ['distance' => $distance, 'marker' => $marker];
            }
        }

        usort($nearby, static fn (array $a, array $b) => $a['distance'] <=> $b['distance']);

        $markers = [$primary];

        foreach ($nearby as $entry) {
            $markers[] = $entry['marker'];
        }

        return ['markers' => $markers, 'categories' => $this->categoriesFor($markers)];
    }

    /**
     * Category filter definitions for the supplied markers.
     *
     * @param  array<int, array<string, mixed>>  $markers
     * @return array<int, array<string, mixed>>
     */
    protected function categoriesFor(array $markers): array
    {
        $categories = [];

        foreach (array_keys(self::TYPES) as $type) {
            $count = count(array_filter($markers, static fn (array $marker) => ($marker['type'] ?? null) === $type));

            if ($count === 0) {
                continue;
            }

            $categories[] = [
                'key' => $type,
                'label' => self::TYPES[$type]['label'],
                'icon' => self::TYPES[$type]['icon'],
                'count' => $count,
            ];
        }

        return $categories;
    }

    /**
     * Great-circle distance in kilometres between two coordinates.
     */
    protected function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * asin(min(1.0, sqrt($a)));
    }

    /**
     * Marker payload for a single content item, or null without coordinates.
     *
     * @return array<string, mixed>|null
     */
    public function marker(Content $content): ?array
    {
        $lat = $content->latitude();
        $lng = $content->longitude();

        if ($lat === null || $lng === null || ! isset(self::TYPES[(string) $content->type])) {
            return null;
        }

        return array_filter([
            'type' => $content->type,
            'typeLabel' => self::TYPES[$content->type]['singular'],
            'icon' => self::TYPES[$content->type]['icon'],
            'title' => trim((string) $content->title),
            'summary' => $this->summaryFor($content),
            'image' => $content->featuredImageUrl('medium'),
            'url' => $content->urlPath(),
            'lat' => $lat,
            'lng' => $lng,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Short contextual line shown inside the map popup.
     */
    protected function summaryFor(Content $content): string
    {
        $summary = match ($content->type) {
            'beach' => $this->joinParts([
                $content->coastLabel() ? $content->coastLabel().' coast' : null,
                $content->metaString('beach_crowd'),
            ]),
            'hotel' => $this->joinParts([
                $content->starRating() > 0 ? str_repeat('★', $content->starRating()) : null,
                $content->priceBand(),
                $content->settingLabel(),
            ]),
            'restaurant' => $this->joinParts([
                $content->budgetSymbol(),
                $content->locationTypeLabel(),
                Html::plainText($content->metaString('address'), 60),
            ]),
            'activity' => $this->joinParts([
                implode(', ', array_map('strval', array_slice($content->metaList('activity_type'), 0, 2))),
                $content->metaString('activity_duration'),
            ]),
            'club' => $this->joinParts([
                $content->locationTypeLabel(),
                implode(', ', array_map('strval', array_slice($content->metaList('club_vibe'), 0, 2))),
            ]),
            'city' => $content->metaString('city_atmosphere'),
            default => '',
        };

        return Str::limit(trim($summary), 90);
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    protected function joinParts(array $parts): string
    {
        return implode(' · ', array_filter(array_map(static fn ($part) => trim((string) $part), $parts)));
    }
}
