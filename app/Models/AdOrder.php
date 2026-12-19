<?php

namespace App\Models;

use App\Support\Advertise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * An advertising order placed through the public /advertise/ section.
 * Orders move from pending -> paid -> active/fulfilled -> completed.
 */
class AdOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Orders that have been paid for (used for revenue reporting).
     *
     * @var array<int, string>
     */
    public const PAID_STATUSES = [
        self::STATUS_PAID,
        self::STATUS_ACTIVE,
        self::STATUS_FULFILLED,
        self::STATUS_COMPLETED,
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending payment',
        self::STATUS_PAID => 'Paid — awaiting fulfilment',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_FULFILLED => 'Fulfilled',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $table = 'ad_orders';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price_cents' => 'integer',
        'subtotal_cents' => 'integer',
        'sale_discount_percent' => 'integer',
        'volume_discount_percent' => 'integer',
        'sale_discount_cents' => 'integer',
        'discount_cents' => 'integer',
        'total_cents' => 'integer',
        'paid_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (AdOrder $order): void {
            if (blank($order->reference)) {
                $order->reference = self::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'TP-AD-'.strtoupper(Str::random(7));
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(AdProduct::class, 'ad_product_id');
    }

    public function banner(): HasOne
    {
        return $this->hasOne(AdBanner::class, 'ad_order_id');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->whereIn('status', self::PAID_STATUSES)->whereNotNull('paid_at');
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function isBanner(): bool
    {
        return $this->product_key === 'banner_ads';
    }

    public function isPromotion(): bool
    {
        return in_array($this->product_key, ['promoted_hotel', 'promoted_restaurant', 'promoted_activity', 'promoted_post'], true);
    }

    /**
     * Content type promoted by this order, if any.
     */
    public function contentType(): ?string
    {
        return match ($this->product_key) {
            'promoted_hotel' => 'hotel',
            'promoted_restaurant' => 'restaurant',
            'promoted_activity' => 'activity',
            'promoted_post' => 'post',
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function durationLabel(): string
    {
        if ($this->unit === 'one_time') {
            return 'One-time';
        }

        return $this->quantity.' '.Str::plural($this->unit, $this->quantity);
    }

    public function unitPriceLabel(): string
    {
        return Advertise::moneyExact($this->unit_price_cents);
    }

    public function subtotalLabel(): string
    {
        return Advertise::moneyExact($this->subtotal_cents);
    }

    public function discountLabel(): string
    {
        return Advertise::moneyExact($this->discount_cents);
    }

    public function saleDiscountLabel(): string
    {
        return Advertise::moneyExact($this->sale_discount_cents);
    }

    /**
     * Volume discount portion of the order's total discount. Orders created
     * before the breakdown columns existed have no sale discount, so their
     * full discount is treated as the volume discount.
     */
    public function volumeDiscountCents(): int
    {
        if ($this->sale_discount_cents > 0) {
            return max(0, $this->discount_cents - $this->sale_discount_cents);
        }

        return max(0, $this->discount_cents);
    }

    public function volumeDiscountLabel(): string
    {
        return Advertise::moneyExact($this->volumeDiscountCents());
    }

    public function totalLabel(): string
    {
        return Advertise::moneyExact($this->total_cents);
    }

    public function shortTotalLabel(): string
    {
        return Advertise::money($this->total_cents);
    }

    /**
     * Whether the order's paid promotion/banner is within its live window.
     */
    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE || $this->paid_at === null) {
            return false;
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->isAfter($now) || $this->ends_at->equalTo($now);
    }
}
