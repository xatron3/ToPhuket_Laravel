<?php

namespace App\Models;

use App\Support\Affiliate;
use Illuminate\Database\Eloquent\Builder;

class Activity extends Content
{
    public const CONTENT_TYPE = 'activity';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Activity $activity) {
            $activity->type = self::CONTENT_TYPE;
        });
    }

    /**
     * Location cities (relationship field `city`).
     *
     * @return array<int, City>
     */
    public function relatedCities(): array
    {
        return City::whereIn('id', $this->metaIds('city'))->get()->all();
    }

    public function locationTypeLabel(): ?string
    {
        $type = $this->metaString('base_fields_location_type');

        return $type ? (config('site.location_types.'.$type) ?? ucfirst($type)) : null;
    }

    /**
     * Tracked outbound booking link for this activity. Booking.com URLs are
     * wrapped with the CJ click URL; links to other providers are left as-is.
     */
    public function bookingUrl(): string
    {
        return Affiliate::wrap($this->metaString('booking_link'), 'activity-'.$this->slug);
    }
}
