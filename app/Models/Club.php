<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Club extends Content
{
    public const CONTENT_TYPE = 'club';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Club $club) {
            $club->type = self::CONTENT_TYPE;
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

    /**
     * Bar type terms from the already-loaded `terms` relation when possible.
     *
     * @return Collection<int, Term>
     */
    public function barTypeTerms(): Collection
    {
        return $this->relationLoaded('terms')
            ? $this->terms->where('taxonomy', 'bar_type')->values()
            : $this->barTypes()->get();
    }

    /**
     * Bar type slugs used by the overview filters.
     *
     * @return array<int, string>
     */
    public function barTypeSlugs(): array
    {
        return $this->barTypeTerms()
            ->map(fn (Term $term) => (string) $term->slug)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Bar type labels for cards. The imported "Nightlub" name is normalised.
     *
     * @return array<int, string>
     */
    public function barTypeLabels(): array
    {
        return $this->barTypeTerms()
            ->map(fn (Term $term) => $term->slug === 'nightclub' ? 'Nightclub' : (string) $term->name)
            ->unique()
            ->values()
            ->all();
    }
}
