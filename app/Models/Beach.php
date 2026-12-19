<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Beach extends Content
{
    public const CONTENT_TYPE = 'beach';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Beach $beach) {
            $beach->type = self::CONTENT_TYPE;
        });
    }

    /**
     * Related activities (relationship field `activities`), in the order
     * stored by the editor.
     *
     * @return Collection<int, Activity>
     */
    public function activities(): Collection
    {
        $ids = $this->metaIds('activities');

        if ($ids === []) {
            return collect();
        }

        $items = (new Activity)->newQuery()->published()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id) => $items->get($id))->filter()->values();
    }
}
