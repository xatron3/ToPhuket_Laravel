<?php

namespace App\Models;

use App\Support\Advertise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A purchasable variation of an ad product (used for banner placements).
 */
class AdProductVariant extends Model
{
    protected $table = 'ad_product_variants';

    protected $guarded = [];

    protected $casts = [
        'price_cents' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(AdProduct::class, 'ad_product_id');
    }

    public function priceLabel(): string
    {
        $unit = $this->product?->unit ?? 'week';

        return Advertise::money($this->price_cents).' / '.Advertise::unitLabel($unit);
    }

    public function placementMeta(): array
    {
        return (array) config('advertise.banners.placements.'.$this->key, []);
    }

    public function sizeLabel(): string
    {
        return (string) ($this->placementMeta()['size'] ?? '');
    }
}
