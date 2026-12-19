<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    protected $table = 'terms';

    protected $guarded = [];

    protected $casts = [
        'count' => 'integer',
    ];

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_term', 'term_id', 'content_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Term::class, 'parent_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function urlPath(): string
    {
        return match ($this->taxonomy) {
            'category' => "/category/{$this->slug}/",
            'post_tag' => "/tag/{$this->slug}/",
            default => "/{$this->taxonomy}/{$this->slug}/",
        };
    }

    public function absoluteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->urlPath();
    }

    public function taxonomyLabel(): string
    {
        return match ($this->taxonomy) {
            'category' => 'Category',
            'post_tag' => 'Tag',
            'location-type' => 'Location Type',
            'bar_type' => 'Bar Type',
            default => ucfirst($this->taxonomy),
        };
    }
}
