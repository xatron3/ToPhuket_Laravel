<?php

namespace App\Models;

use App\Support\Advertise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A purchasable advertising product (promoted listing, sponsored post,
 * backlink or banner campaign). Prices and active state are editable in the
 * admin area; long-form copy lives in config/advertise.php.
 */
class AdProduct extends Model
{
    protected $table = 'ad_products';

    protected $guarded = [];

    protected $casts = [
        'price_cents' => 'integer',
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(AdProductVariant::class, 'ad_product_id')->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AdOrder::class, 'ad_product_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Active variants (banner placements) for this product.
     *
     * @return Collection<int, AdProductVariant>
     */
    public function activeVariants(): Collection
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants->where('is_active', true)->sortBy('sort_order')->values();
        }

        return $this->variants()->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function hasVariants(): bool
    {
        return $this->activeVariants()->isNotEmpty();
    }

    public function priceLabel(): string
    {
        return Advertise::money($this->price_cents).' / '.Advertise::unitLabel($this->unit);
    }

    /**
     * Marketing copy and FAQ definitions from config/advertise.php.
     *
     * @return array<string, mixed>
     */
    public function copy(): array
    {
        return Advertise::productCopy($this->key);
    }

    public function maxQuantity(): int
    {
        return $this->max_quantity ?: max($this->min_quantity, 1);
    }
}
