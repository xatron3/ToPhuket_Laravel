<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Content;
use App\Models\Trip;
use App\Services\Planner\TripPlanner;
use App\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Public Phuket trip planner: questionnaire, generated trip plan preview,
 * saving a plan and public read-only share links.
 */
class TripPlannerController extends Controller
{
    public function index(Request $request, TripPlanner $planner): View
    {
        $cities = City::query()->published()->ordered()->get(['id', 'title', 'slug']);

        $libraryStats = [
            'places' => Content::query()->published()->whereIn('type', ['beach', 'activity', 'restaurant', 'club', 'hotel'])->count(),
            'guides' => Content::query()->published()->where('type', 'post')->count(),
        ];

        $shouldPlan = $request->boolean('plan')
            || $request->hasAny(['days', 'party', 'pace', 'budget', 'interests', 'base_city', 'start_date', 'end_date']);

        $plan = $shouldPlan ? $planner->plan($request->query()) : null;
        $preferences = $plan['preferences'] ?? $planner->normalize($request->query());

        return view('planner.index', [
            'cities' => $cities,
            'hotelsByArea' => $this->hotelsByArea($cities),
            'plan' => $plan,
            'preferences' => $preferences,
            'seo' => SeoBuilder::planner(),
            'faqs' => (array) config('trips.faqs', []),
            'libraryStats' => $libraryStats,
        ]);
    }

    /**
     * Published hotels grouped by area for the "already booked a hotel?" select.
     *
     * @param  Collection<int, City>  $cities
     * @return Collection<string, Collection<int, Content>>
     */
    private function hotelsByArea(Collection $cities): Collection
    {
        $cityTitles = $cities->pluck('title', 'id');

        return Content::query()
            ->published()
            ->where('type', 'hotel')
            ->with(['meta'])
            ->orderBy('title')
            ->get(['id', 'title', 'slug'])
            ->groupBy(static function (Content $hotel) use ($cityTitles): string {
                foreach ($hotel->metaIds('city') as $cityId) {
                    if ($cityTitles->has($cityId)) {
                        return (string) $cityTitles->get($cityId);
                    }
                }

                return 'Other Phuket areas';
            })
            ->sortKeys();
    }

    public function save(Request $request, TripPlanner $planner): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
        ]);

        $trip = $planner->createTrip($request->user(), $request->except(['title', '_token']), $data['title'] ?? null);

        return redirect()->route('account.trips.show', $trip->id)
            ->with('status', 'Your trip is saved. Customise the stops below or share the link with your travel crew.');
    }

    public function showShared(string $token, TripPlanner $planner): View
    {
        $trip = Trip::query()
            ->with(['items.content.featuredImage', 'items.content.meta', 'user'])
            ->where('share_token', $token)
            ->firstOrFail();

        return view('planner.share', [
            'trip' => $trip,
            'days' => $planner->planDaysForTrip($trip),
            'seo' => SeoBuilder::simple($trip->title, 'A Phuket trip plan built with the ToPhuket trip planner.', '/trips/'.$trip->share_token.'/'),
        ]);
    }
}
