<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Trip;
use App\Models\TripItem;
use App\Services\Planner\TripPlanner;
use App\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Saved trips in the member area: list, edit, share and remove stops.
 */
class TripController extends Controller
{
    public function index(Request $request): View
    {
        $trips = $request->user()
            ->trips()
            ->withCount('items')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('account.trips.index', [
            'trips' => $trips,
            'seo' => SeoBuilder::simple('My trips', 'Your saved Phuket trip plans.', '/account/trips/'),
        ]);
    }

    public function show(Request $request, Trip $trip, TripPlanner $planner): View
    {
        $this->authorizeOwner($request, $trip);
        $trip->load(['items.content.featuredImage', 'items.content.meta']);

        return view('account.trips.show', [
            'trip' => $trip,
            'days' => $planner->planDaysForTrip($trip),
            'recommendations' => $planner->recommendationsForTrip($trip),
            'slotOptions' => (array) config('trips.slots', []),
            'seo' => SeoBuilder::simple($trip->title, 'A saved Phuket trip plan in your ToPhuket account.', '/account/trips/'),
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
        ]);

        $trip->update(['title' => $data['title']]);

        return redirect()->route('account.trips.show', $trip->id)->with('status', 'Trip renamed.');
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        $trip->delete();

        return redirect()->route('account.trips.index')->with('status', 'Trip deleted.');
    }

    public function storeItem(Request $request, Trip $trip): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);

        $data = $request->validate([
            'content_id' => ['required', 'integer', 'exists:contents,id'],
            'day_number' => ['required', 'integer', 'between:1,'.$trip->dayCount()],
            'slot' => ['required', 'string', Rule::in(array_keys((array) config('trips.slots', [])))],
        ]);

        $content = Content::query()->published()->with('meta')->find($data['content_id']);

        abort_if($content === null || ! in_array($content->type, ['beach', 'activity', 'restaurant', 'club', 'hotel'], true), 404);

        if ($trip->items()->where('content_id', $content->id)->exists()) {
            return back()->with('error', $content->title.' is already part of this trip.');
        }

        $position = (int) $trip->items()
            ->where('day_number', $data['day_number'])
            ->where('slot', $data['slot'])
            ->max('position') + 1;

        $trip->items()->create([
            'content_id' => $content->id,
            'day_number' => (int) $data['day_number'],
            'slot' => $data['slot'],
            'position' => $position,
            'title' => $content->title,
            'type' => $content->type,
            'url_path' => $content->urlPath(),
            'reason' => 'Added by you',
        ]);

        return redirect()->route('account.trips.show', $trip->id)
            ->with('status', $content->title.' added to day '.$data['day_number'].'.');
    }

    public function destroyItem(Request $request, Trip $trip, TripItem $item): RedirectResponse
    {
        $this->authorizeOwner($request, $trip);
        abort_unless((int) $item->trip_id === (int) $trip->id, 404);

        $item->delete();

        return back()->with('status', 'Stop removed from your trip.');
    }

    private function authorizeOwner(Request $request, Trip $trip): void
    {
        abort_unless((int) $trip->user_id === (int) $request->user()->getKey(), 403);
    }
}
