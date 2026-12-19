<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Restaurant extends Content
{
    public const CONTENT_TYPE = 'restaurant';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Restaurant $restaurant) {
            $restaurant->type = self::CONTENT_TYPE;
        });
    }

    public function relatedCities(): array
    {
        return City::whereIn('id', $this->metaIds('city'))->get()->all();
    }

    public function locationTypeLabel(): ?string
    {
        $type = $this->metaString('base_fields_location_type');

        return $type ? (config('site.location_types.'.$type) ?? ucfirst($type)) : null;
    }

    public function budgetLabel(): ?string
    {
        $budget = (int) $this->metaString('budget');

        return $budget > 0 ? (config('site.budget_levels.'.$budget) ?? null) : null;
    }

    public function budgetLevel(): int
    {
        return max(0, min(5, (int) $this->metaString('budget')));
    }

    public function budgetSymbol(): string
    {
        $level = $this->budgetLevel();

        return $level > 0 ? str_repeat('฿', $level) : '';
    }
}
