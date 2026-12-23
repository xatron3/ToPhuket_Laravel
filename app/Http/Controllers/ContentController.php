<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Beach;
use App\Models\City;
use App\Models\Club;
use App\Models\Content;
use App\Models\Hotel;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\Term;
use App\Services\MapService;
use App\Services\SeoBuilder;
use App\Support\Ads;
use App\Support\Html;
use App\Support\Promotions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function showRoot(string $slug): View
    {
        return $this->resolve($slug, config('site.root_types'));
    }

    public function showBeach(string $slug): View
    {
        return $this->resolve($slug, ['beach']);
    }

    public function showHotel(string $slug): View
    {
        return $this->resolve($slug, ['hotel']);
    }

    /**
     * Preview any content item for a signed-in admin, including drafts.
     */
    public function preview(string $type, int $id): View
    {
        $class = Content::modelClassForType($type);

        abort_if($class === null, 404);

        return $this->render($class::query()->findOrFail($id));
    }

    /**
     * @param  array<int, string>  $types
     */
    protected function resolve(string $slug, array $types): View
    {
        foreach ($types as $type) {
            $class = Content::modelClassForType($type);

            if (! $class) {
                continue;
            }

            $model = $class::query()->published()->where('slug', $slug)->first();

            if ($model) {
                return $this->render($model);
            }
        }

        abort(404);
    }

    protected function render(Content $content): View
    {
        $content->load(['meta', 'featuredImage', 'author', 'terms', 'faqs']);

        $body = Ads::injectIntoContent($content->renderedContent());
        $seo = SeoBuilder::content($content, $content->contentFaqs());

        if ($content->type === 'page') {
            return $this->renderPage($content, $body, $seo);
        }

        $data = [
            'content' => $content,
            'body' => $body,
            'seo' => $seo,
            'map' => $this->nearbyMap($content),
            'promoted' => Promotions::isPromoted((int) $content->id),
        ] + $this->memberData($content);

        return match ($content->type) {
            'post' => view('content.post', $data + ['related' => $this->relatedPosts($content)]),
            'beach' => view('content.beach', $data + ['related' => $this->relatedBeaches($content)]),
            'city' => view('content.city', $data + [
                'relatedPosts' => $content->relatedPosts(),
                'restaurants' => $content->relatedContent('restaurant'),
                'clubs' => $content->relatedContent('club'),
                'activities' => $content->relatedContent('activity'),
                'hotels' => $content->relatedContent('hotel'),
            ]),
            'activity', 'club', 'restaurant', 'hotel' => view('content.'.$content->type, $data + ['related' => $this->relatedLocations($content)]),
            default => view('pages.default', ['page' => $content, 'body' => $body, 'seo' => $seo]),
        };
    }

    protected function renderPage(Content $page, string $body, SeoBuilder $seo): View
    {
        if ($page->view === 'pages.home') {
            return app(HomeController::class)->index(request());
        }

        $view = $page->customView();

        if ($view && view()->exists($view)) {
            return view($view, $this->customPageData($page) + [
                'page' => $page,
                'body' => $body,
                'seo' => $seo,
                'map' => $this->nearbyMap($page),
            ]);
        }

        return view('pages.default', [
            'page' => $page,
            'body' => $body,
            'seo' => $seo,
            'map' => $this->nearbyMap($page),
        ]);
    }

    /**
     * Favorite button state and the approved reviews shown on place pages.
     *
     * @return array<string, mixed>
     */
    protected function memberData(Content $content): array
    {
        $user = request()->user();

        $data = [
            'isFavorited' => false,
            'favoritesCount' => 0,
            'reviews' => collect(),
            'reviewSummary' => ['average' => 0.0, 'count' => 0],
            'userReview' => null,
        ];

        if ($content->isFavoritable()) {
            $data['favoritesCount'] = $content->favorites()->count();
            $data['isFavorited'] = $user !== null
                && $content->favorites()->where('user_id', $user->getKey())->exists();
        }

        if ($content->isReviewable()) {
            $reviews = $content->approvedReviews()
                ->with(['user.avatar'])
                ->orderByDesc('reviewed_at')
                ->orderByDesc('created_at')
                ->get();

            $data['reviews'] = $reviews;
            $data['reviewSummary'] = Review::summary($reviews);
            $data['userReview'] = $user !== null
                ? $content->reviews()->where('user_id', $user->getKey())->first()
                : null;
        }

        return $data;
    }

    /**
     * Nearby map payload for the map rendered on a single content page.
     *
     * @return array{markers: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>}
     */
    protected function nearbyMap(Content $content): array
    {
        if (! $content->hasCoordinates()) {
            return ['markers' => [], 'categories' => []];
        }

        return app(MapService::class)->nearby($content);
    }

    /**
     * Data required by the bespoke page views.
     *
     * @return array<string, mixed>
     */
    protected function customPageData(Content $page): array
    {
        $view = $page->customView();

        if ($view === 'pages.blog') {
            return $this->blogOverviewData($page);
        }

        if ($view === 'pages.restaurant-guide') {
            $city = City::query()->with(['meta', 'featuredImage'])->find((int) $page->metaString('rg_city'));
            $featuredIds = $page->metaIds('rg_featured_restaurants');
            $featured = Restaurant::query()->with(['featuredImage', 'meta'])
                ->whereIn('id', $featuredIds)->get()
                ->sortBy(fn (Restaurant $item) => array_search($item->id, $featuredIds))
                ->values();
            $cityRestaurants = $city ? collect($city->relatedContent('restaurant')) : collect();

            return [
                'city' => $city,
                'featured' => $featured,
                'restaurants' => $cityRestaurants,
                'cuisines' => array_map('strval', $page->metaList('rg_cuisines')),
            ];
        }

        if ($view === 'pages.restaurants-overview') {
            return $this->restaurantsOverviewData($page);
        }

        if ($view === 'pages.activities-overview') {
            return $this->activitiesOverviewData($page);
        }

        if ($view === 'pages.hotels-overview') {
            return $this->hotelsOverviewData($page);
        }

        if ($view === 'pages.beaches-overview') {
            return $this->beachesOverviewData($page);
        }

        if ($view === 'pages.cities-overview') {
            return $this->citiesOverviewData($page);
        }

        if ($view === 'pages.clubs-overview') {
            return $this->clubsOverviewData($page);
        }

        return [];
    }

    /**
     * Data for the blog hub: topic categories, editor's picks, filters and a
     * paginated archive of every published guide.
     *
     * @return array<string, mixed>
     */
    protected function blogOverviewData(Content $page): array
    {
        $posts = Article::query()
            ->published()
            ->with(['featuredImage', 'categories', 'author'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        // Paid promotions lead the archive while their campaign is live.
        $promoted = Promotions::content('post');
        $promotedIds = $promoted->pluck('id')->all();

        if ($promoted->isNotEmpty()) {
            $posts = $promoted
                ->concat($posts->reject(fn (Content $post): bool => in_array($post->id, $promotedIds, true)))
                ->unique('id')
                ->values();
        }

        // Topic categories: umbrella buckets (Guides, Uncategorized) and empty
        // categories are left out so every tile leads somewhere useful.
        $categories = Term::query()
            ->where('taxonomy', 'category')
            ->whereNotIn('slug', Content::BLOG_UMBRELLA_CATEGORIES)
            ->orderBy('name')
            ->get()
            ->map(function (Term $term) use ($posts) {
                $members = $posts
                    ->filter(fn (Content $post): bool => $post->categories->contains('id', $term->id))
                    ->values();

                if ($members->isEmpty()) {
                    return null;
                }

                $sample = $members->first(fn (Content $post): bool => $post->featuredImage !== null);

                return [
                    'slug' => (string) $term->slug,
                    'name' => (string) $term->name,
                    'count' => $members->count(),
                    'image' => $sample?->featuredImage,
                ];
            })
            ->filter()
            ->sortByDesc('count')
            ->values();

        $filters = [
            'q' => trim((string) request('q', '')),
            'category' => (string) request('category', ''),
        ];

        if ($filters['category'] !== '' && ! $categories->contains('slug', $filters['category'])) {
            $filters['category'] = '';
        }

        $filtered = $posts->filter(function (Content $post) use ($filters) {
            if ($filters['category'] !== '' && ! $post->categories->contains('slug', $filters['category'])) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                (string) $post->title,
                $post->summary(400),
                ...$post->categories->pluck('name')->all(),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $perPage = 9;
        $total = $filtered->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) request('page', 1)), $lastPage);

        $guides = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $total,
            $perPage,
            $currentPage,
            ['path' => $page->urlPath(), 'pageName' => 'page']
        );
        $guides->withQueryString();

        $featuredIds = $page->metaIds('blog_featured_posts');
        $featured = $posts
            ->filter(fn (Content $post): bool => $featuredIds !== [] && in_array($post->id, $featuredIds, true))
            ->sortBy(fn (Content $post): int => (int) array_search($post->id, $featuredIds, true))
            ->values();

        if ($featured->isEmpty()) {
            $featured = $posts->take(3)->values();
        }

        $intro = $this->blogIntro($page);

        return [
            'posts' => $posts,
            'categories' => $categories,
            'guides' => $guides,
            'featured' => $featured->take(3)->values(),
            'featuredTitle' => $page->metaString('blog_featured_title') ?: "Editor's Picks",
            'filters' => $filters,
            'promotedIds' => $promotedIds,
            'weatherMonths' => $this->weatherGuideMonths($posts),
            'stats' => [
                'guides' => $posts->count(),
                'topics' => $categories->count(),
                'authors' => $posts->pluck('author_id')->filter()->unique()->count(),
                'updated' => $posts->pluck('published_at')->filter()->max()?->format('M Y') ?? '',
            ],
            'eyebrow' => $page->metaString('blog_hero_eyebrow') ?: 'Phuket travel blog',
            'intro' => $intro,
            'seoClosing' => $page->metaString('blog_seo_closing'),
            'heroImage' => $page->featuredImage ?? $posts->first()?->featuredImage,
        ];
    }

    /**
     * Short hero intro for the blog: the editable blog_intro field when set,
     * otherwise the opening paragraph of the page copy trimmed to two sentences
     * so legacy hub sections never end up in the hero.
     */
    protected function blogIntro(Content $page): string
    {
        $intro = trim($page->metaString('blog_intro'));

        if ($intro !== '') {
            return $intro;
        }

        if (preg_match('/<p\b[^>]*>(.*?)<\/p>/is', (string) $page->content, $match)) {
            $text = Html::plainText('<p>'.$match[1].'</p>', 0);
            $sentences = preg_split('/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $short = implode(' ', array_slice($sentences, 0, 2));

            if ($short !== '') {
                return '<p>'.e($short).'</p>';
            }
        }

        return '<p>Practical, up-to-date Phuket travel guides covering beaches, food, nightlife, where to stay, weather and the practical details that make a trip easier.</p>';
    }

    /**
     * Month-by-month weather guide links (January to December).
     *
     * @param  Collection<int, Content>  $posts
     * @return \Illuminate\Support\Collection<int, array{label: string, url: string}>
     */
    protected function weatherGuideMonths(Collection $posts): \Illuminate\Support\Collection
    {
        $months = [
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        ];

        return $posts
            ->map(function (Content $post) use ($months) {
                if (! preg_match('/^phuket-weather-guide-([a-z]+)$/', (string) $post->slug, $match)) {
                    return null;
                }

                $key = $match[1];

                if (! isset($months[$key])) {
                    return null;
                }

                return [
                    'order' => $months[$key],
                    'label' => ucfirst($key),
                    'url' => $post->urlPath(),
                ];
            })
            ->filter()
            ->unique('order')
            ->sortBy('order')
            ->values()
            ->map(fn (array $month): array => ['label' => $month['label'], 'url' => $month['url']]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function restaurantsOverviewData(Content $page): array
    {
        $guideIds = $page->metaIds('ro_featured_restaurants_posts');
        $guides = Article::query()->published()->with(['featuredImage', 'categories', 'author'])
            ->whereIn('id', $guideIds)->get()
            ->sortBy(fn (Article $item) => array_search($item->id, $guideIds))
            ->values();

        $cities = City::query()->published()->with(['featuredImage', 'meta'])->ordered()->get();
        $cityNames = $cities->pluck('title', 'id');
        $all = Restaurant::query()->published()->with(['featuredImage', 'meta', 'terms'])->orderBy('title')->get();

        $areas = $this->areaCounts($all, $cities);

        $filters = [
            'q' => trim((string) request('q', '')),
            'area' => (int) request('area', 0),
            'budget' => (int) request('budget', 0),
            'diet' => (string) request('diet', ''),
        ];

        $restaurants = $all->filter(function (Restaurant $restaurant) use ($filters, $cityNames) {
            if ($filters['area'] && ! in_array($filters['area'], $restaurant->metaIds('city'), true)) {
                return false;
            }

            if ($filters['budget'] && $restaurant->budgetLevel() !== $filters['budget']) {
                return false;
            }

            if ($filters['diet'] === 'vegetarian' && $restaurant->metaString('vegetarian') !== '1') {
                return false;
            }

            if ($filters['diet'] === 'halal' && $restaurant->metaString('halal') !== '1') {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $restaurant->title,
                (string) $restaurant->excerpt,
                ...$this->cityNamesFor($restaurant->metaIds('city'), $cityNames),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $stats = [
            'total' => $all->count(),
            'areas' => $areas->count(),
            'budget' => $all->filter(fn (Restaurant $restaurant) => $restaurant->budgetLevel() > 0 && $restaurant->budgetLevel() <= 2)->count(),
            'vegetarian' => $all->filter(fn (Restaurant $restaurant) => $restaurant->metaString('vegetarian') === '1')->count(),
        ];

        $promoted = Promotions::content('restaurant')
            ->filter(fn (Restaurant $item): bool => $restaurants->contains('id', $item->id))
            ->values();
        $promotedIds = $promoted->pluck('id')->all();
        $restaurants = $promoted
            ->concat($restaurants->reject(fn (Restaurant $item): bool => in_array($item->id, $promotedIds, true)))
            ->values();

        return [
            'guides' => $guides,
            'restaurants' => $restaurants,
            'promotedIds' => $promotedIds,
            'allRestaurants' => $all,
            'cities' => $cities,
            'areas' => $areas,
            'filters' => $filters,
            'stats' => $stats,
            'budgetLevels' => config('site.budget_levels'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function activitiesOverviewData(Content $page): array
    {
        $featuredIds = $page->metaIds('ao_featured_activities');
        $featuredActivities = Activity::query()->published()->with(['featuredImage', 'meta'])
            ->whereIn('id', $featuredIds)->get()
            ->sortBy(fn (Activity $item) => array_search($item->id, $featuredIds))
            ->values();

        $postIds = $page->metaIds('ao_featured_posts');
        $featuredPosts = Article::query()->published()->with(['featuredImage', 'categories', 'author'])
            ->whereIn('id', $postIds)->get()
            ->sortBy(fn (Article $item) => array_search($item->id, $postIds))
            ->values();

        $cities = City::query()->published()->with(['featuredImage', 'meta'])->ordered()->get();
        $cityNames = $cities->pluck('title', 'id');
        $activities = Activity::query()->published()->with(['featuredImage', 'meta'])->orderBy('title')->get();

        $areas = $this->areaCounts($activities, $cities);

        $filters = [
            'q' => trim((string) request('q', '')),
            'area' => (int) request('area', 0),
            'family' => (int) request('family', 0),
            'booking' => (int) request('booking', 0),
        ];

        $bookable = fn (Activity $activity) => ! in_array(Html::relativeUrl($activity->metaString('booking_link')), ['', '#'], true);

        $filtered = $activities->filter(function (Activity $activity) use ($filters, $cityNames, $bookable) {
            if ($filters['area'] && ! in_array($filters['area'], $activity->metaIds('city'), true)) {
                return false;
            }

            if ($filters['family'] && $activity->metaString('activity_family_friendly') !== '1') {
                return false;
            }

            if ($filters['booking'] && ! $bookable($activity)) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $activity->title,
                (string) $activity->excerpt,
                $activity->metaString('activity_type'),
                ...$this->cityNamesFor($activity->metaIds('city'), $cityNames),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $stats = [
            'total' => $activities->count(),
            'areas' => $areas->count(),
            'bookable' => $activities->filter($bookable)->count(),
            'family' => $activities->filter(fn (Activity $activity) => $activity->metaString('activity_family_friendly') === '1')->count(),
        ];

        $promoted = Promotions::content('activity')
            ->filter(fn (Activity $item): bool => $filtered->contains('id', $item->id))
            ->values();
        $promotedIds = $promoted->pluck('id')->all();
        $filtered = $promoted
            ->concat($filtered->reject(fn (Activity $item): bool => in_array($item->id, $promotedIds, true)))
            ->values();

        return [
            'featuredActivities' => $featuredActivities,
            'featuredPosts' => $featuredPosts,
            'activities' => $filtered,
            'promotedIds' => $promotedIds,
            'allActivities' => $activities,
            'cities' => $cities,
            'areas' => $areas,
            'filters' => $filters,
            'stats' => $stats,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function hotelsOverviewData(Content $page): array
    {
        $featuredIds = $page->metaIds('kho_featured_hotels');
        $featuredHotels = Hotel::query()->published()->with(['featuredImage', 'meta'])
            ->whereIn('id', $featuredIds)->get()
            ->sortBy(fn (Hotel $item) => array_search($item->id, $featuredIds))
            ->values();

        $postIds = $page->metaIds('kho_featured_posts');
        $featuredPosts = Article::query()->published()->with(['featuredImage', 'categories', 'author'])
            ->whereIn('id', $postIds)->get()
            ->sortBy(fn (Article $item) => array_search($item->id, $postIds))
            ->values();

        $cities = City::query()->published()->with(['featuredImage', 'meta'])->ordered()->get();
        $cityNames = $cities->pluck('title', 'id');
        $hotels = Hotel::query()->published()->with(['featuredImage', 'meta'])->orderBy('title')->get();

        $areas = $this->areaCounts($hotels, $cities);

        $filters = [
            'q' => trim((string) request('q', '')),
            'area' => (int) request('area', 0),
            'band' => (string) request('band', ''),
            'for' => (string) request('for', ''),
            'type' => (string) request('type', ''),
            'setting' => (string) request('setting', ''),
        ];

        $filtered = $hotels->filter(function (Hotel $hotel) use ($filters, $cityNames) {
            if ($filters['area'] && ! in_array($filters['area'], $hotel->metaIds('city'), true)) {
                return false;
            }

            if ($filters['band'] !== '' && $hotel->metaString('hotel_price_band') !== $filters['band']) {
                return false;
            }

            if ($filters['for'] !== '' && ! in_array($filters['for'], array_map('strval', $hotel->metaList('hotel_best_for')), true)) {
                return false;
            }

            if ($filters['type'] !== '' && $hotel->metaString('hotel_property_type') !== $filters['type']) {
                return false;
            }

            if ($filters['setting'] !== '' && ! in_array($filters['setting'], array_map('strval', $hotel->metaList('hotel_setting')), true)) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $hotel->title,
                $hotel->metaString('hotel_tagline'),
                (string) $hotel->excerpt,
                ...$this->cityNamesFor($hotel->metaIds('city'), $cityNames),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $stats = [
            'total' => $hotels->count(),
            'areas' => $areas->count(),
            'families' => $hotels->filter(fn (Hotel $hotel) => in_array('families', array_map('strval', $hotel->metaList('hotel_best_for')), true))->count(),
            'beachfront' => $hotels->filter(fn (Hotel $hotel) => in_array('beachfront', array_map('strval', $hotel->metaList('hotel_setting')), true))->count(),
        ];

        $bandOptions = collect(config('site.price_bands'))
            ->except('mid_range')
            ->filter(fn ($label, $key) => $hotels->contains(fn (Hotel $hotel) => $hotel->metaString('hotel_price_band') === $key))
            ->all();
        $typeOptions = collect(config('site.hotel_property_types'))
            ->filter(fn ($label, $key) => $hotels->contains(fn (Hotel $hotel) => $hotel->metaString('hotel_property_type') === $key))
            ->all();
        $settingOptions = collect(config('site.hotel_settings'))
            ->filter(fn ($label, $key) => $hotels->contains(fn (Hotel $hotel) => $hotel->metaString('hotel_setting') === $key))
            ->all();
        $bestForOptions = collect(config('site.hotel_best_for'))
            ->filter(fn ($label, $key) => $hotels->contains(fn (Hotel $hotel) => in_array($key, array_map('strval', $hotel->metaList('hotel_best_for')), true)))
            ->all();

        $promoted = Promotions::content('hotel')
            ->filter(fn (Hotel $item): bool => $filtered->contains('id', $item->id))
            ->values();
        $promotedIds = $promoted->pluck('id')->all();
        $filtered = $promoted
            ->concat($filtered->reject(fn (Hotel $item): bool => in_array($item->id, $promotedIds, true)))
            ->values();

        return [
            'featuredHotels' => $featuredHotels,
            'featuredPosts' => $featuredPosts,
            'hotels' => $filtered,
            'promotedIds' => $promotedIds,
            'allHotels' => $hotels,
            'cities' => $cities,
            'areas' => $areas,
            'filters' => $filters,
            'stats' => $stats,
            'bandOptions' => $bandOptions,
            'typeOptions' => $typeOptions,
            'settingOptions' => $settingOptions,
            'bestForOptions' => $bestForOptions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function beachesOverviewData(Content $page): array
    {
        $beaches = Beach::query()->published()->with(['featuredImage', 'meta'])
            ->orderBy('menu_order')->orderBy('title')->get();

        $coastOptions = Content::coastOptions();

        $coasts = collect($coastOptions)
            ->map(function (string $label, string $key) use ($beaches) {
                $items = $beaches->filter(fn (Beach $beach) => $beach->metaString('coast') === $key);
                $sample = $items->first(fn (Beach $beach) => $beach->featuredImage !== null);

                return ['key' => $key, 'label' => $label, 'count' => $items->count(), 'image' => $sample?->featuredImage];
            })
            ->filter(fn (array $coast) => $coast['count'] > 0)
            ->sortByDesc('count')
            ->values();

        $coastCounts = collect($coastOptions)->mapWithKeys(fn (string $label, string $key) => [
            $key => $beaches->filter(fn (Beach $beach) => $beach->metaString('coast') === $key)->count(),
        ]);

        $filters = [
            'q' => trim((string) request('q', '')),
            'coast' => (string) request('coast', ''),
            'activities' => (int) request('activities', 0),
        ];

        if ($filters['coast'] !== '' && ! array_key_exists($filters['coast'], $coastOptions)) {
            $filters['coast'] = '';
        }

        $filteredBeaches = $beaches->filter(function (Beach $beach) use ($filters) {
            if ($filters['coast'] !== '' && $beach->metaString('coast') !== $filters['coast']) {
                return false;
            }

            if ($filters['activities'] && $beach->metaIds('activities') === []) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $beach->title,
                (string) $beach->excerpt,
                $beach->coastLabel() ?? '',
                Html::plainText($beach->metaString('location_text'), 0),
                Html::plainText((string) $beach->content, 0),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $featuredIds = $page->metaIds('bo_featured_beaches');
        $featuredSlugs = ['patong-beach', 'kata-beach', 'karon-beach', 'bang-tao-beach', 'nai-harn-beach', 'freedom-beach'];
        $featuredQuery = Beach::query()->published()->with(['featuredImage', 'meta']);
        $featuredQuery = $featuredIds !== []
            ? $featuredQuery->whereIn('id', $featuredIds)
            : $featuredQuery->whereIn('slug', $featuredSlugs);

        $featuredBeaches = $featuredQuery->get()
            ->sortBy(fn (Beach $beach) => $featuredIds !== []
                ? (int) array_search($beach->id, $featuredIds)
                : (int) array_search($beach->slug, $featuredSlugs))
            ->filter()
            ->values();

        $guideIds = $page->metaIds('bo_featured_posts');
        $guideSlugs = ['best-phuket-beaches-hidden-gems', 'quiet-beaches-phuket-families', 'best-island-hopping-tours-phuket'];
        $guideQuery = Article::query()->published()->with(['featuredImage', 'categories', 'author']);
        $guideQuery = $guideIds !== []
            ? $guideQuery->whereIn('id', $guideIds)
            : $guideQuery->whereIn('slug', $guideSlugs);

        $guides = $guideQuery->get()
            ->sortBy(fn (Article $article) => $guideIds !== []
                ? (int) array_search($article->id, $guideIds)
                : (int) array_search($article->slug, $guideSlugs))
            ->filter()
            ->values();

        $stats = [
            'total' => $beaches->count(),
            'coasts' => $coasts->count(),
            'western' => (int) ($coastCounts['western'] ?? 0),
            'activities' => $beaches->filter(fn (Beach $beach) => $beach->metaIds('activities') !== [])->count(),
        ];

        return [
            'featuredBeaches' => $featuredBeaches,
            'beaches' => $filteredBeaches,
            'allBeaches' => $beaches,
            'coasts' => $coasts,
            'coastOptions' => $coastOptions,
            'coastCounts' => $coastCounts,
            'filters' => $filters,
            'stats' => $stats,
            'guides' => $guides,
            'editorialBody' => $this->cleanLegacyEditorial((string) $page->content),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function citiesOverviewData(Content $page): array
    {
        $cities = City::query()->published()->with(['featuredImage', 'meta'])->ordered()->get();
        $cityBySlug = $cities->keyBy('slug');
        $regionConfig = (array) config('site.city_regions', []);
        $cityRegions = [];

        foreach ($regionConfig as $key => $region) {
            foreach ((array) ($region['cities'] ?? []) as $slug) {
                $cityRegions[$slug] = $key;
            }
        }

        $regions = collect($regionConfig)
            ->map(function (array $region, string $key) use ($cityBySlug, $page) {
                $members = collect($region['cities'] ?? [])
                    ->map(fn (string $slug) => $cityBySlug->get($slug))
                    ->filter()
                    ->values();

                $sample = $members->first(fn (City $city) => $city->featuredImage !== null);

                return [
                    'key' => $key,
                    'label' => (string) ($region['label'] ?? ucfirst($key)),
                    'count' => $members->count(),
                    'image' => $sample?->featuredImage,
                    'intro' => $page->metaString('cto_region_intro_'.$key),
                    'members' => $members->map(fn (City $city) => [
                        'title' => $city->title,
                        'url' => $city->urlPath(),
                    ])->all(),
                ];
            })
            ->filter(fn (array $region) => $region['count'] > 0)
            ->values();

        $compareRows = collect();

        foreach ($regionConfig as $key => $region) {
            foreach ((array) ($region['cities'] ?? []) as $slug) {
                $city = $cityBySlug->get($slug);

                if (! $city) {
                    continue;
                }

                $compareRows->push([
                    'city' => $city,
                    'region_key' => $key,
                    'region' => (string) ($region['label'] ?? ucfirst($key)),
                    'vibe' => $city->metaString('city_atmosphere'),
                    'best_for' => $city->bestFor(),
                    'airport' => $city->metaString('city_airport_distance'),
                ]);
            }
        }

        $vibeOptions = $cities->map(fn (City $city) => $city->metaString('city_atmosphere'))
            ->filter()->unique()->sort()->values();
        $bestForOptions = $cities->flatMap(fn (City $city) => $city->bestFor())
            ->filter()->unique()->sort()->values();

        $filters = [
            'q' => trim((string) request('q', '')),
            'region' => (string) request('region', ''),
            'vibe' => (string) request('vibe', ''),
            'for' => (string) request('for', ''),
        ];

        if ($filters['region'] !== '' && ! array_key_exists($filters['region'], $regionConfig)) {
            $filters['region'] = '';
        }

        if ($filters['vibe'] !== '' && ! $vibeOptions->contains($filters['vibe'])) {
            $filters['vibe'] = '';
        }

        if ($filters['for'] !== '' && ! $bestForOptions->contains($filters['for'])) {
            $filters['for'] = '';
        }

        $filteredCities = $cities->filter(function (City $city) use ($filters, $cityRegions) {
            if ($filters['region'] !== '' && ($cityRegions[$city->slug] ?? '') !== $filters['region']) {
                return false;
            }

            if ($filters['vibe'] !== '' && $city->metaString('city_atmosphere') !== $filters['vibe']) {
                return false;
            }

            if ($filters['for'] !== '' && ! in_array($filters['for'], array_map('strval', $city->bestFor()), true)) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $city->title,
                (string) $city->excerpt,
                $city->metaString('city_atmosphere'),
                ...array_map('strval', $city->bestFor()),
                Html::plainText($city->metaString('city_overview'), 0),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $featuredIds = $page->metaIds('cto_featured_cities');
        $featuredCities = City::query()->published()->with(['featuredImage', 'meta'])
            ->whereIn('id', $featuredIds)->get()
            ->sortBy(fn (City $city) => (int) array_search($city->id, $featuredIds))
            ->filter()->values();

        $guideIds = $page->metaIds('cto_featured_posts');
        $cityIds = $cities->pluck('id')->all();

        if ($guideIds !== []) {
            $guides = Article::query()->published()->with(['featuredImage', 'categories', 'author'])
                ->whereIn('id', $guideIds)->get()
                ->sortBy(fn (Article $article) => (int) array_search($article->id, $guideIds))
                ->filter()->values();
        } else {
            $guides = Article::query()->published()->with(['featuredImage', 'categories', 'author'])
                ->orderByDesc('published_at')->get()
                ->filter(fn (Article $article) => $article->slug === 'where-to-stay-in-phuket'
                    || array_intersect($article->metaIds('city'), $cityIds) !== [])
                ->sortByDesc(fn (Article $article) => $article->slug === 'where-to-stay-in-phuket' ? 1 : 0)
                ->take(6)->values();
        }

        $stats = [
            'total' => $cities->count(),
            'regions' => $regions->count(),
            'families' => $cities->filter(fn (City $city) => in_array('Families', array_map('strval', $city->bestFor()), true))->count(),
            'nightlife' => $cities->filter(fn (City $city) => in_array('Nightlife', array_map('strval', $city->bestFor()), true))->count(),
        ];

        return [
            'featuredCities' => $featuredCities,
            'cities' => $filteredCities,
            'allCities' => $cities,
            'regions' => $regions,
            'compareRows' => $compareRows,
            'filters' => $filters,
            'stats' => $stats,
            'vibeOptions' => $vibeOptions,
            'bestForOptions' => $bestForOptions,
            'guides' => $guides,
            'editorialBody' => $this->cleanLegacyEditorial((string) $page->content),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function clubsOverviewData(Content $page): array
    {
        $clubs = Club::query()->published()->with(['featuredImage', 'meta', 'terms'])
            ->orderBy('title')->get();

        $cities = City::query()->published()->with(['featuredImage', 'meta'])->ordered()->get();
        $cityNames = $cities->pluck('title', 'id');
        $areas = $this->areaCounts($clubs, $cities);

        $barTypes = $clubs->flatMap(fn (Club $club) => $club->barTypeTerms())
            ->unique('id')
            ->map(function ($term) use ($clubs) {
                $count = $clubs->filter(fn (Club $club) => in_array((string) $term->slug, $club->barTypeSlugs(), true))->count();

                return [
                    'slug' => (string) $term->slug,
                    'label' => $term->slug === 'nightclub' ? 'Nightclub' : (string) $term->name,
                    'count' => $count,
                ];
            })
            ->filter(fn (array $type) => $type['count'] > 0)
            ->sortByDesc('count')
            ->values();

        $typeOptions = $barTypes->pluck('label', 'slug')->all();

        $filters = [
            'q' => trim((string) request('q', '')),
            'area' => (int) request('area', 0),
            'type' => (string) request('type', ''),
        ];

        if ($filters['type'] !== '' && ! array_key_exists($filters['type'], $typeOptions)) {
            $filters['type'] = '';
        }

        $filteredClubs = $clubs->filter(function (Club $club) use ($filters, $cityNames) {
            if ($filters['area'] && ! in_array($filters['area'], $club->metaIds('city'), true)) {
                return false;
            }

            if ($filters['type'] !== '' && ! in_array($filters['type'], $club->barTypeSlugs(), true)) {
                return false;
            }

            if ($filters['q'] !== '' && ! $this->matchesSearch([
                $club->title,
                Html::plainText($club->metaString('location_text'), 0),
                Html::plainText((string) $club->content, 0),
                ...array_map('strval', $club->barTypeLabels()),
                ...$this->cityNamesFor($club->metaIds('city'), $cityNames),
            ], $filters['q'])) {
                return false;
            }

            return true;
        })->values();

        $featuredIds = $page->metaIds('cbo_featured_clubs');
        $featuredSlugs = ['illuzion-club-phuket', 'sugar-club-phuket-review', 'baba-nest-rooftop', 'halo-rooftop-bar'];
        $featuredQuery = Club::query()->published()->with(['featuredImage', 'meta', 'terms']);
        $featuredQuery = $featuredIds !== []
            ? $featuredQuery->whereIn('id', $featuredIds)
            : $featuredQuery->whereIn('slug', $featuredSlugs);

        $featuredClubs = $featuredQuery->get()
            ->sortBy(fn (Club $club) => $featuredIds !== []
                ? (int) array_search($club->id, $featuredIds)
                : (int) array_search($club->slug, $featuredSlugs))
            ->filter()->values();

        $guideIds = $page->metaIds('cbo_featured_posts');
        $guideSlugs = ['best-clubs-on-bangla-road-patong', 'rooftop-bars-patong', 'best-beach-clubs-in-patong'];
        $guideQuery = Article::query()->published()->with(['featuredImage', 'categories', 'author']);
        $guideQuery = $guideIds !== []
            ? $guideQuery->whereIn('id', $guideIds)
            : $guideQuery->whereIn('slug', $guideSlugs);

        $guides = $guideQuery->get()
            ->sortBy(fn (Article $article) => $guideIds !== []
                ? (int) array_search($article->id, $guideIds)
                : (int) array_search($article->slug, $guideSlugs))
            ->filter()->values();

        $stats = [
            'total' => $clubs->count(),
            'areas' => $clubs->flatMap(fn (Club $club) => $club->metaIds('city'))->unique()->count(),
            'nightclubs' => $clubs->filter(fn (Club $club) => in_array('nightclub', $club->barTypeSlugs(), true))->count(),
            'bars' => $clubs->filter(fn (Club $club) => in_array('bar', $club->barTypeSlugs(), true))->count(),
        ];

        return [
            'featuredClubs' => $featuredClubs,
            'clubs' => $filteredClubs,
            'allClubs' => $clubs,
            'cities' => $cities,
            'areas' => $areas,
            'barTypes' => $barTypes,
            'typeOptions' => $typeOptions,
            'filters' => $filters,
            'stats' => $stats,
            'guides' => $guides,
            'editorialBody' => $this->cleanLegacyEditorial((string) $page->content),
        ];
    }

    /**
     * Strip the legacy hub wrapper (H1 + embedded card grids) from stored page
     * HTML so the remaining rich copy can be reused as an overview editorial.
     */
    protected function cleanLegacyEditorial(string $html): string
    {
        $html = Content::stripLegacyMaps(trim($html));

        if ($html === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="editorial-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        $root = $dom->getElementById('editorial-root');

        if (! $root) {
            return $html;
        }

        $grids = $xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " loop-grid ")]', $root);

        if ($grids !== false) {
            foreach (iterator_to_array($grids) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $headings = $xpath->query('.//h1', $root);

        if ($headings !== false) {
            foreach (iterator_to_array($headings) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $out = '';

        foreach ($root->childNodes as $child) {
            $out .= (string) $dom->saveHTML($child);
        }

        return trim($out);
    }

    /**
     * Count how many items reference each area (city) id.
     *
     * @param  Collection<int, Content>  $items
     * @param  Collection<int, City>  $cities
     * @return \Illuminate\Support\Collection<int, array{city: City, count: int}>
     */
    protected function areaCounts(Collection $items, Collection $cities): \Illuminate\Support\Collection
    {
        $counts = [];

        foreach ($items as $item) {
            foreach ($item->metaIds('city') as $cityId) {
                $counts[$cityId] = ($counts[$cityId] ?? 0) + 1;
            }
        }

        return collect($counts)
            ->map(function (int $count, int $cityId) use ($cities) {
                $city = $cities->firstWhere('id', $cityId);

                return $city ? ['city' => $city, 'count' => $count] : null;
            })
            ->filter()
            ->sortByDesc('count')
            ->values();
    }

    /**
     * @param  array<int, int>  $ids
     * @param  \Illuminate\Support\Collection<int, string>  $names
     * @return array<int, string>
     */
    protected function cityNamesFor(array $ids, \Illuminate\Support\Collection $names): array
    {
        return array_map(fn (int $id) => (string) ($names[$id] ?? ''), $ids);
    }

    /**
     * @param  array<int, string>  $parts
     */
    protected function matchesSearch(array $parts, string $query): bool
    {
        return stripos(implode(' ', array_filter($parts)), $query) !== false;
    }

    /**
     * @return Collection<int, Content>
     */
    protected function relatedPosts(Content $post): Collection
    {
        $categoryIds = $post->categories->pluck('id')->all();

        return Content::query()
            ->published()
            ->where('type', 'post')
            ->where('id', '!=', $post->id)
            ->when($categoryIds !== [], fn ($query) => $query->whereHas('terms', fn ($terms) => $terms->whereIn('terms.id', $categoryIds)))
            ->with(['featuredImage', 'categories', 'author'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }

    /**
     * @return Collection<int, Content>
     */
    protected function relatedBeaches(Content $beach): Collection
    {
        $coast = $beach->metaString('coast');

        $items = Beach::query()->published()->with(['featuredImage', 'meta'])->where('id', '!=', $beach->id)->orderBy('title')->get();

        if ($coast !== '') {
            $sameCoast = $items->filter(fn (Beach $item) => $item->metaString('coast') === $coast)->values();

            if ($sameCoast->isNotEmpty()) {
                return $sameCoast->take(4);
            }
        }

        return $items->take(4)->values();
    }

    /**
     * @return Collection<int, Content>
     */
    protected function relatedLocations(Content $item): Collection
    {
        $cityIds = array_map('strval', $item->metaIds('city'));

        $items = Content::query()
            ->published()
            ->where('type', $item->type)
            ->where('id', '!=', $item->id)
            ->with(['featuredImage', 'meta'])
            ->orderBy('title')
            ->get();

        if ($cityIds !== []) {
            $filtered = $items
                ->filter(fn (Content $other) => array_intersect($cityIds, array_map('strval', $other->metaIds('city'))) !== [])
                ->values();

            if ($filtered->isNotEmpty()) {
                return $filtered->take(3);
            }
        }

        return $items->take(3)->values();
    }
}
