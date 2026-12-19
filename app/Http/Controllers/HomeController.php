<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Beach;
use App\Models\City;
use App\Models\Hotel;
use App\Models\Restaurant;
use App\Services\MapService;
use App\Services\SeoBuilder;
use App\Support\MonthlyGuide;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, MapService $mapService): View
    {
        if ($request->filled('s')) {
            return app(SearchController::class)->index($request);
        }

        $page = Site::homePage();
        $page?->load('meta');

        $featuredCityIds = [913, 2622, 915, 2624, 914, 918]; // Patong, Kata, Karon, Kamala, Phuket Town, Rawai

        $cities = City::query()->published()->with(['featuredImage', 'meta'])
            ->whereIn('id', $featuredCityIds)
            ->orderByRaw('FIELD(id, '.implode(',', $featuredCityIds).')')
            ->get();

        $beaches = Beach::query()->published()->with(['featuredImage', 'meta'])
            ->orderBy('menu_order')->orderBy('title')->limit(6)->get();

        $activities = Activity::query()->published()->with(['featuredImage', 'meta'])
            ->orderBy('title')->limit(8)->get();

        $restaurants = Restaurant::query()->published()->with(['featuredImage', 'meta'])
            ->orderBy('title')->limit(6)->get();

        $hotels = Hotel::query()->published()->with(['featuredImage', 'meta'])
            ->orderBy('title')->limit(4)->get();

        $guides = Article::query()->published()->with(['featuredImage', 'categories'])
            ->orderByDesc('published_at')->limit(6)->get();

        $monthlyGuides = MonthlyGuide::all();

        $seo = SeoBuilder::home();
        $map = $mapService->homepage();

        return view('pages.home', compact(
            'page', 'cities', 'beaches', 'activities', 'restaurants', 'hotels', 'guides', 'monthlyGuides', 'seo', 'map'
        ));
    }
}
