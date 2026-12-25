<?php

namespace App\Services;

use App\Models\Article;
use App\Models\City;
use Illuminate\Support\Collection;

/**
 * Onward links for the 404 page: the main site hubs, a few popular guides and
 * the most prominent areas, so a visitor who hit a dead end still lands
 * somewhere useful. Hubs are code-defined like the primary navigation.
 */
class NotFoundPage
{
    /**
     * @var array<int, array{label: string, url: string, description: string, icon: string}>
     */
    protected const HUBS = [
        ['label' => 'Beaches', 'url' => '/beaches/', 'description' => 'Every beach by coast, from Patong to the quiet coves.', 'icon' => 'fa-umbrella-beach'],
        ['label' => 'Hotels', 'url' => '/hotels-phuket/', 'description' => 'Where to stay by area, budget and who is travelling.', 'icon' => 'fa-bed'],
        ['label' => 'Things to do', 'url' => '/activities/', 'description' => 'Island hops, viewpoints, culture and family days out.', 'icon' => 'fa-compass'],
        ['label' => 'Restaurants', 'url' => '/restaurants-phuket/', 'description' => 'Street food, seafood and fine dining across the island.', 'icon' => 'fa-utensils'],
        ['label' => 'Nightlife', 'url' => '/phuket-clubs-bars/', 'description' => 'Beach clubs, rooftop bars and big nights on Bangla Road.', 'icon' => 'fa-martini-glass-citrus'],
        ['label' => 'Areas', 'url' => '/cities/', 'description' => 'Compare Phuket towns and resorts by vibe and distance.', 'icon' => 'fa-location-dot'],
        ['label' => 'Travel guides', 'url' => '/blog/', 'description' => 'Practical, up-to-date advice for planning your trip.', 'icon' => 'fa-book-open'],
        ['label' => 'Trip planner', 'url' => '/trip-planner/', 'description' => 'Build a day-by-day plan from our local research.', 'icon' => 'fa-route'],
    ];

    /**
     * Curated guide slugs for the "Popular Phuket guides" cards.
     *
     * @var array<int, string>
     */
    protected const GUIDE_SLUGS = [
        'best-phuket-beaches-hidden-gems',
        'where-to-stay-in-phuket',
        'phuket-airport-arrival-guide',
    ];

    protected const CITY_LIMIT = 8;

    /**
     * @return array{
     *     hubs: array<int, array{label: string, url: string, description: string, icon: string}>,
     *     guides: Collection<int, Article>,
     *     cities: Collection<int, City>
     * }
     */
    public static function data(): array
    {
        return [
            'hubs' => self::HUBS,
            'guides' => self::guides(),
            'cities' => City::query()->published()->ordered()->limit(self::CITY_LIMIT)->get(),
        ];
    }

    /**
     * @return Collection<int, Article>
     */
    protected static function guides(): Collection
    {
        return Article::query()
            ->published()
            ->with(['featuredImage', 'terms', 'author.avatar'])
            ->whereIn('slug', self::GUIDE_SLUGS)
            ->get()
            ->sortBy(fn (Article $article): int => (int) array_search($article->slug, self::GUIDE_SLUGS, true))
            ->values();
    }
}
