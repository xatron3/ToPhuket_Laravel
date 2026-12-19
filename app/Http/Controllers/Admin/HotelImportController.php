<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Services\Admin\HotelImporter;
use App\Services\Admin\HotelPromptBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin hotel prompt export / JSON import tool. Generates a ChatGPT prompt
 * for a hotel (including the pending hotel ideas list) and imports the JSON
 * response as a new or existing hotel entry.
 */
class HotelImportController extends Controller
{
    public function __construct(
        private readonly HotelPromptBuilder $prompts,
        private readonly HotelImporter $importer,
    ) {}

    public function index(Request $request): View
    {
        $cities = $this->prompts->cityOptions();
        $existingHotels = Hotel::query()->orderBy('title')->get(['id', 'title', 'slug']);
        $existingHotel = null;
        $existingId = (int) $request->query('existing', 0);

        if ($existingId > 0) {
            $existingHotel = Hotel::query()->find($existingId);
        }

        $hotelName = trim((string) $request->query('hotel', ''));
        $area = trim((string) $request->query('area', ''));
        $notes = trim((string) $request->query('notes', ''));

        if ($existingHotel) {
            if ($hotelName === '') {
                $hotelName = (string) $existingHotel->title;
            }

            if ($area === '') {
                $area = $this->prompts->areaSlugFor($existingHotel);
            }
        }

        if (! array_key_exists($area, $cities)) {
            $area = '';
        }

        $prompt = ($hotelName !== '' || $existingHotel !== null)
            ? $this->prompts->build($hotelName, $area, $notes, $existingHotel)
            : '';

        $ideas = collect(config('hotel_ideas', []))
            ->filter(fn ($idea) => is_array($idea) && trim((string) ($idea['name'] ?? '')) !== '')
            ->map(function (array $idea) use ($existingHotels, $cities): array {
                $slug = Str::slug((string) $idea['name']);
                $areaSlug = (string) ($idea['area'] ?? '');

                return [
                    'name' => (string) $idea['name'],
                    'area' => $areaSlug,
                    'area_label' => $cities[$areaSlug] ?? ucwords(str_replace('-', ' ', $areaSlug)),
                    'stars' => (int) ($idea['stars'] ?? 0),
                    'type' => (string) ($idea['type'] ?? ''),
                    'note' => (string) ($idea['note'] ?? ''),
                    'slug' => $slug,
                    'existing' => $existingHotels->first(fn (Hotel $hotel) => $hotel->slug === $slug),
                ];
            })
            ->values();

        return view('admin.hotels.import', [
            'cities' => $cities,
            'existingHotels' => $existingHotels,
            'existingHotel' => $existingHotel,
            'hotelName' => $hotelName,
            'area' => $area,
            'notes' => $notes,
            'prompt' => $prompt,
            'ideas' => $ideas,
            'remainingIdeas' => $ideas->filter(fn (array $idea) => $idea['existing'] === null)->count(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payload' => ['required', 'string', 'max:600000'],
            'update_existing' => ['nullable', 'boolean'],
        ]);

        $result = $this->importer->import(
            $data['payload'],
            $request->user(),
            $request->boolean('update_existing')
        );

        $status = ($result['created'] ? 'Created' : 'Updated').' "'.$result['hotel']->title.'" from the pasted JSON. Attach the featured image and gallery below.';

        if ($result['booking_fallback']) {
            $status .= ' A Booking.com search link was stored because no Booking.com property page was supplied - replace it if you find the exact page.';
        }

        return redirect()
            ->route('admin.contents.edit', ['hotel', $result['hotel']->id])
            ->with('status', $status);
    }
}
