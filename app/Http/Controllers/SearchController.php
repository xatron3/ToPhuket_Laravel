<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use App\Services\SeoBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = SearchService::normaliseQuery($request->query('s', ''));
        $type = $request->query('type');
        $type = is_string($type) ? $type : null;

        $results = app(SearchService::class)->results($query, $type);
        $seo = SeoBuilder::search($query);

        return view('search', [
            'query' => $query,
            'activeType' => $results['type'],
            'results' => $results,
            'popularSearches' => SearchService::popularSearches(),
            'quickLinks' => $this->quickLinks(),
            'seo' => $seo,
        ]);
    }

    /**
     * Categorised autocomplete suggestions consumed by the search boxes.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $query = SearchService::normaliseQuery($request->query('q', ''));
        $suggestions = app(SearchService::class)->suggest($query);

        return response()
            ->json($suggestions)
            ->header('Cache-Control', 'public, max-age=60');
    }

    /**
     * @return array<int, array{label: string, url: string, icon: string, text: string}>
     */
    protected function quickLinks(): array
    {
        return [
            ['label' => 'Hotels & Stays', 'url' => '/hotels-phuket/', 'icon' => 'fa-bed', 'text' => 'Resorts, villas & budget rooms'],
            ['label' => 'Restaurants', 'url' => '/restaurants-phuket/', 'icon' => 'fa-utensils', 'text' => 'Street food to fine dining'],
            ['label' => 'Things to Do', 'url' => '/activities/', 'icon' => 'fa-compass', 'text' => 'Tours, culture & island trips'],
            ['label' => 'Beaches', 'url' => '/beaches/', 'icon' => 'fa-umbrella-beach', 'text' => 'Swimming, sunsets & quiet coves'],
            ['label' => 'Areas & Cities', 'url' => '/cities/', 'icon' => 'fa-location-dot', 'text' => 'Where to stay and explore'],
            ['label' => 'Travel Guides', 'url' => '/blog/', 'icon' => 'fa-book-open', 'text' => 'Practical tips & local advice'],
        ];
    }
}
