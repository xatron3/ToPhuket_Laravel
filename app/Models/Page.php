<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Page extends Content
{
    public const CONTENT_TYPE = 'page';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Page $page) {
            $page->type = self::CONTENT_TYPE;
        });
    }

    /**
     * Custom Blade view used for bespoke pages (e.g. pages.home,
     * pages.restaurant-guide), or null for the default page view.
     */
    public function customView(): ?string
    {
        return $this->view ?: null;
    }
}
