<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/**
 * Blog articles.
 */
class Article extends Content
{
    public const CONTENT_TYPE = 'post';

    protected static function booted(): void
    {
        static::addGlobalScope('type', fn (Builder $query) => $query->where('type', self::CONTENT_TYPE));
        static::creating(function (Article $article) {
            $article->type = self::CONTENT_TYPE;
        });
    }
}
