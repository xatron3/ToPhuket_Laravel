<?php

namespace App\Models;

use App\Support\Affiliate;
use Illuminate\Database\Eloquent\Builder;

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
            return Affiliate::wrap($booking, 'hotel-'.$this->slug);
        }

        if (! Affiliate::enabled()) {
            return $booking;
        }

        if (Affiliate::isBookingUrl($website)) {
            return Affiliate::wrap($website, 'hotel-'.$this->slug);
        }

        $areas = collect($this->relatedCities())->pluck('title')->implode(' ');

        return Affiliate::bookingSearchUrl(trim($this->title.' '.$areas), [], 'hotel-'.$this->slug);
    }
}
