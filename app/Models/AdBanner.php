<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An uploaded banner creative shown on a placement while its campaign runs.
 */
class AdBanner extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REJECTED = 'rejected';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending review',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_PAUSED => 'Paused',
        self::STATUS_EXPIRED => 'Expired',
        self::STATUS_REJECTED => 'Rejected',
    ];

    protected $table = 'ad_banners';

    protected $guarded = [];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'impressions' => 'integer',
        'clicks' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(AdOrder::class, 'ad_order_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(fn (Builder $inner) => $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $inner) => $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function isActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->isAfter($now) || $this->ends_at->equalTo($now);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function placementLabel(): string
    {
        return (string) config('advertise.banners.placements.'.$this->placement.'.label', ucfirst((string) $this->placement));
    }

    public function url(): string
    {
        return '/storage/'.ltrim((string) $this->image_path, '/');
    }

    public function absoluteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->url();
    }

    public function altText(): string
    {
        $alt = trim((string) $this->alt_text);

        return $alt !== '' ? $alt : (trim((string) $this->advertiser_name) ?: 'Sponsored');
    }

    public function clickThroughRate(): string
    {
        if ($this->impressions <= 0) {
            return '—';
        }

        return number_format(($this->clicks / $this->impressions) * 100, 1).'%';
    }
}
