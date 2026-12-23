<?php

namespace App\Models;

use App\Support\Affiliate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Hotel extends Content
{
    public const CONTENT_TYPE = 'hotel';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Hotel $hotel) {
            $hotel->type = self::CONTENT_TYPE;
        });
    }

    public function relatedCities(): array
    {
        return City::whereIn('id', $this->metaIds('city'))->get()->all();
    }

    /**
     * Ordered gallery image IDs stored in `hotel_gallery`. Falls back to the
     * legacy `hotel_gallery_1..6` fields for entries saved before the gallery
     * picker existed.
     *
     * @return array<int, int>
     */
    public function galleryIds(): array
    {
        $ids = array_values(array_filter(array_map('intval', $this->metaList('hotel_gallery'))));

        if ($ids !== []) {
            return $ids;
        }

        for ($i = 1; $i <= 6; $i++) {
            $id = (int) $this->metaString('hotel_gallery_'.$i);

            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Gallery images in the order chosen by the editor.
     *
     * @return array<int, Media>
     */
    public function gallery(): array
    {
        $ids = $this->galleryIds();

        if ($ids === []) {
            return [];
        }

        return Media::whereIn('id', $ids)->get()->sortBy(fn (Media $m) => array_search($m->id, $ids))->values()->all();
    }

    /**
     * Room rows built from hotel_room_N_* custom fields.
     *
     * @return array<int, array<string, string>>
     */
    public function rooms(): array
    {
        $rooms = [];

        for ($i = 1; $i <= 4; $i++) {
            $name = $this->metaString("hotel_room_{$i}_name");

            if ($name === '') {
                continue;
            }

            $rooms[] = [
                'name' => $name,
                'description' => $this->metaString("hotel_room_{$i}_description"),
                'occupancy' => $this->metaString("hotel_room_{$i}_occupancy"),
                'size' => $this->metaString("hotel_room_{$i}_size"),
                'price' => $this->metaString("hotel_room_{$i}_price"),
            ];
        }

        return $rooms;
    }

    /**
     * @return array<int, string>
     */
    public function amenities(): array
    {
        return array_map('strval', $this->metaList('hotel_amenities'));
    }

    /**
     * @return array<int, string>
     */
    public function bestFor(): array
    {
        return array_map('strval', $this->metaList('hotel_best_for'));
    }

    public function priceBand(): ?string
    {
        $band = $this->metaString('hotel_price_band');

        return $band ? (config('site.price_bands.'.$band) ?? ucfirst($band)) : null;
    }

    public function starRating(): int
    {
        return (int) $this->metaString('hotel_star_rating');
    }

    public function settingLabel(): ?string
    {
        $setting = $this->metaString('hotel_setting');

        return $setting ? (config('site.hotel_settings.'.$setting) ?? ucwords(str_replace('_', ' ', $setting))) : null;
    }

    public function propertyTypeLabel(): ?string
    {
        $type = $this->metaString('hotel_property_type');

        return $type ? (config('site.hotel_property_types.'.$type) ?? ucwords(str_replace('_', ' ', $type))) : null;
    }

    /**
     * Compact one-line "nearest beach" value for the hotel sidebar,
     * e.g. "Patong Beach · 3 min walk".
     */
    public function nearestBeachLabel(): string
    {
        $beach = $this->nearestBeachName();
        $distance = $this->compactBeachDistance($this->metaString('hotel_beach_distance'));
        $label = implode(' · ', array_filter([$beach, $distance]));

        // Keep the label on one line in the narrow sidebar: drop the travel mode
        // ("walk", "drive", "taxi") before the text can overflow.
        if (mb_strlen($label) > 27 && preg_match('/^(.+) (?:walk|drive|taxi)$/u', $distance, $match) === 1) {
            $label = implode(' · ', array_filter([$beach, $match[1]]));
        }

        return $label;
    }

    /**
     * Compact one-line airport transfer value for the hotel sidebar,
     * e.g. "25 min drive · 15 km".
     */
    public function airportLabel(): string
    {
        $text = trim($this->metaString('hotel_airport_distance'));

        if ($text === '') {
            return '';
        }

        $parts = array_filter([
            ($duration = $this->firstDuration($text)) !== null ? $duration.' drive' : null,
            $this->firstDistance($text),
        ]);

        return $parts !== []
            ? implode(' · ', $parts)
            : Str::limit($this->firstClause($text), 28);
    }

    /**
     * Reduce the free-text beach distance to a short descriptor such as
     * "3 min walk", "5 min drive", "150 m walk", "beachfront" or "across road".
     */
    private function compactBeachDistance(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        $lower = Str::lower($text);

        if (str_contains($lower, 'private beach') || str_contains($lower, 'within the resort')) {
            return '';
        }

        $duration = $this->firstDuration($text);
        $walking = str_contains($lower, 'walk') || str_contains($lower, 'foot');
        $driving = str_contains($lower, 'drive') || str_contains($lower, 'car')
            || str_contains($lower, 'taxi') || str_contains($lower, 'shuttle');

        if ($duration !== null) {
            return match (true) {
                $walking => $duration.' walk',
                $driving => $duration.(str_contains($lower, 'taxi') ? ' taxi' : ' drive'),
                default => $duration,
            };
        }

        $distance = $this->firstDistance($text);

        if (preg_match('/\b(beachfront|direct(?:ly)? (?:beach )?access|on the beach)\b/', $lower) === 1) {
            return 'beachfront';
        }

        if (preg_match('/across (?:the )?(?:beach )?road|across thaweewong road/', $lower) === 1) {
            return $distance ?? 'across road';
        }

        if ($distance !== null) {
            return $distance.($walking ? ' walk' : ($driving ? ' drive' : ''));
        }

        return Str::limit($this->firstClause($text), 24);
    }

    /**
     * First duration ("45–60 minutes", "1 hour 10 minutes", "25 min") in the
     * text, normalised to "45–60 min", "1 hr 10 min" or "25 min".
     */
    private function firstDuration(string $text): ?string
    {
        // "1 hour to 1 hour 10 minutes" → use the upper bound.
        if (preg_match('/\b\d+\s*hours?\s+to\s+(\d+\s*hours?\s*\d+\s*minutes?)\b/i', $text, $match) === 1) {
            return $this->firstDuration($match[1]);
        }

        $pattern = '/(?<compound>\d+\s*(?:hours?|hrs?)\s*(?:and\s*)?\d+\s*(?:minutes?|mins?))'
            .'|(?<range>\d+(?:\.\d+)?\s*[-–—−]\s*\d+(?:\.\d+)?\s*[-\s]?\s*(?:hours?|hrs?|minutes?|mins?))'
            .'|(?<single>\d+(?:\.\d+)?\s*[-\s]?\s*(?:minutes?|mins?|hours?|hrs?))/iu';

        if (preg_match($pattern, $text, $match) !== 1) {
            return null;
        }

        $value = (string) $match[0];
        $value = (string) preg_replace('/(?<=\d)\s*[-–—−]\s*(?=\d)/u', '–', $value);
        $value = (string) preg_replace('/(?<=\d)\s*-\s*(?=[a-z])/i', ' ', $value);
        $value = (string) preg_replace('/\b(?:hours?|hrs?)\b/i', 'hr', $value);
        $value = (string) preg_replace('/\b(?:minutes?|mins?)\b/i', 'min', $value);
        $value = (string) preg_replace('/\band\b/i', '', $value);
        $value = (string) preg_replace('/\s+/', ' ', $value);

        return trim($value);
    }

    /**
     * First distance ("15 km", "50–240 metres", "140 m") in the text,
     * normalised to "15 km", "50–240 m" or "140 m".
     */
    private function firstDistance(string $text): ?string
    {
        $pattern = '/(?<value>\d+(?:\.\d+)?(?:\s*[-–—−]\s*\d+(?:\.\d+)?)?)\s*'
            .'(?<unit>kilomet(?:er|re)s?|km|met(?:er|re)s?|m)\b/iu';

        if (preg_match($pattern, $text, $match) !== 1) {
            return null;
        }

        $value = (string) preg_replace('/\s*[-–—−]\s*/u', '–', (string) $match['value']);
        $unit = str_starts_with(Str::lower((string) $match['unit']), 'k') ? 'km' : 'm';

        return $value.' '.$unit;
    }

    private function firstClause(string $text): string
    {
        return trim((string) (preg_split('/[;.]/', $text)[0] ?? $text));
    }

    /**
     * Human-readable "best for" labels.
     *
     * @return array<int, string>
     */
    public function bestForLabels(): array
    {
        return array_map(
            fn ($tag) => config('site.hotel_best_for.'.$tag) ?? ucwords(str_replace('_', ' ', (string) $tag)),
            $this->bestFor()
        );
    }

    /**
     * Tracked outbound Booking.com link for this hotel.
     *
     * Uses the stored booking URL when it points at Booking.com (or the
     * website URL when that one is a Booking.com URL). When neither is a
     * Booking.com URL and affiliate links are enabled, falls back to a tracked
     * Booking.com search for the hotel name and area so the page can still
     * earn commission; the hotel's own website stays available separately.
     */
    public function bookingUrl(): string
    {
        $booking = trim($this->metaString('hotel_booking_url'));
        $website = trim($this->metaString('hotel_website_url'));

        if (Affiliate::isBookingUrl($booking)) {
            return Affiliate::wrap(Affiliate::withStayDates($booking), 'hotel-'.$this->slug);
        }

        if (! Affiliate::enabled()) {
            return $booking;
        }

        if (Affiliate::isBookingUrl($website)) {
            return Affiliate::wrap(Affiliate::withStayDates($website), 'hotel-'.$this->slug);
        }

        $areas = collect($this->relatedCities())->pluck('title')->implode(' ');

        return Affiliate::bookingSearchUrl(trim($this->title.' '.$areas), [], 'hotel-'.$this->slug);
    }
}
