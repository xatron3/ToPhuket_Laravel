<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A review of a place. Member reviews have a user_id and source `site`;
 * reviews imported from an external provider (e.g. Google Places) store the
 * public author details on the row and leave user_id empty.
 */
class Review extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const SOURCE_SITE = 'site';

    public const SOURCE_GOOGLE = 'google';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
    ];

    /**
     * @var array<string, string>
     */
    public const SOURCE_LABELS = [
        self::SOURCE_SITE => 'ToPhuket member',
        self::SOURCE_GOOGLE => 'Google',
    ];

    protected $guarded = [];

    protected $casts = [
        'rating' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    /* ---------------------------------------------------------------------
     | Scopes
     | ------------------------------------------------------------------ */

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFromSite(Builder $query): Builder
    {
        return $query->where('source', self::SOURCE_SITE);
    }

    public function scopeExternal(Builder $query): Builder
    {
        return $query->where('source', '!=', self::SOURCE_SITE);
    }

    /* ---------------------------------------------------------------------
     | Presentation helpers
     | ------------------------------------------------------------------ */

    public function isExternal(): bool
    {
        return $this->source !== self::SOURCE_SITE;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function sourceLabel(): string
    {
        return self::SOURCE_LABELS[$this->source] ?? ucfirst((string) $this->source);
    }

    public function authorName(): string
    {
        $name = trim((string) ($this->user?->name ?: $this->author_name));

        if ($name !== '') {
            return $name;
        }

        return $this->isExternal() ? $this->sourceLabel().' reviewer' : 'ToPhuket member';
    }

    public function authorAvatarUrl(): ?string
    {
        return $this->user?->avatarUrl('thumbnail') ?: $this->author_avatar_url;
    }

    public function authorInitials(): string
    {
        $parts = preg_split('/\s+/', $this->authorName()) ?: [];
        $first = (string) ($parts[0] ?? '');
        $last = count($parts) > 1 ? (string) end($parts) : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1)) ?: 'G';
    }

    public function reviewedAt(): ?CarbonInterface
    {
        return $this->reviewed_at ?? $this->created_at;
    }

    /**
     * Average rating and review count for an already-loaded collection.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array{average: float, count: int}
     */
    public static function summary(Collection $reviews): array
    {
        $count = $reviews->count();

        return [
            'average' => $count > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0,
            'count' => $count,
        ];
    }
}
