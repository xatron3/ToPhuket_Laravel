<?php

namespace App\Support;

use App\Models\AdBanner;
use App\Models\AdProduct;

/**
 * Advertising helpers: USD money formatting, product copy, placements and
 * banner lookups shared by the public pages and the admin area.
 */
class Advertise
{
    public static function currency(): string
    {
        return strtolower((string) config('advertise.currency', 'usd'));
    }

    public static function currencySymbol(): string
    {
        return (string) config('advertise.currency_symbol', '$');
    }

    /**
     * Format USD cents for display. Whole-dollar amounts omit the decimals
     * unless $decimals is true.
     */
    public static function money(int $cents, bool $decimals = false): string
    {
        $cents = max(0, $cents);
        $symbol = self::currencySymbol();

        if ($cents % 100 !== 0 || $decimals) {
            return $symbol.number_format($cents / 100, 2);
        }

        return $symbol.number_format(intdiv($cents, 100));
    }

    public static function moneyExact(int $cents): string
    {
        return self::money($cents, true);
    }

    public static function unitLabel(string $unit): string
    {
        return match ($unit) {
            'month' => 'month',
            'week' => 'week',
            'one_time' => 'one-time',
            default => $unit,
        };
    }

    /**
     * Automatic volume discount percentage for a unit and quantity.
     */
    public static function discountPercent(string $unit, int $quantity): int
    {
        $tiers = (array) config('advertise.discounts.'.$unit, []);
        $percent = 0;

        foreach ($tiers as $threshold => $tierPercent) {
            if ($quantity >= (int) $threshold) {
                $percent = max($percent, (int) $tierPercent);
            }
        }

        return $percent;
    }

    /**
     * Site-wide discount percentage applied to every advertising product and
     * banner placement. Editable in Admin -> Advertise -> Products & pricing.
     */
    public static function globalDiscountPercent(): int
    {
        $value = Settings::get('advertise.discount_percent', config('advertise.discount_percent', 0));

        return max(0, min(100, (int) $value));
    }

    /**
     * Discount in cents from the site-wide discount for a price.
     */
    public static function saleDiscountCents(int $cents): int
    {
        $percent = self::globalDiscountPercent();

        return $percent > 0 ? (int) round(max(0, $cents) * $percent / 100) : 0;
    }

    /**
     * Price in cents after the site-wide discount.
     */
    public static function salePrice(int $cents): int
    {
        $cents = max(0, $cents);

        return $cents - self::saleDiscountCents($cents);
    }

    /**
     * Full pricing breakdown for a product or banner placement quantity: the
     * subtotal, the site-wide sale discount, the automatic volume discount and
     * the final total. Percentages are applied to the subtotal and stacked.
     *
     * @return array{unit_price_cents: int, quantity: int, subtotal_cents: int, sale_discount_percent: int, sale_discount_cents: int, volume_discount_percent: int, volume_discount_cents: int, discount_percent: int, discount_cents: int, total_cents: int}
     */
    public static function priceBreakdown(int $unitPrice, string $unit, int $quantity): array
    {
        $unitPrice = max(0, $unitPrice);
        $quantity = max(1, $quantity);
        $subtotal = $unitPrice * $quantity;

        $salePercent = self::globalDiscountPercent();
        $saleDiscount = $salePercent > 0 ? (int) round($subtotal * $salePercent / 100) : 0;

        $volumePercent = self::discountPercent($unit, $quantity);
        $volumeDiscount = $volumePercent > 0 ? (int) round($subtotal * $volumePercent / 100) : 0;
        $volumeDiscount = min($volumeDiscount, max(0, $subtotal - $saleDiscount));

        $discount = $saleDiscount + $volumeDiscount;

        return [
            'unit_price_cents' => $unitPrice,
            'quantity' => $quantity,
            'subtotal_cents' => $subtotal,
            'sale_discount_percent' => $salePercent,
            'sale_discount_cents' => $saleDiscount,
            'volume_discount_percent' => $volumePercent,
            'volume_discount_cents' => $volumeDiscount,
            'discount_percent' => min(100, $salePercent + $volumePercent),
            'discount_cents' => $discount,
            'total_cents' => max(0, $subtotal - $discount),
        ];
    }

    /**
     * @return array<string, array{label: string, size: string, description: string}>
     */
    public static function placements(): array
    {
        return (array) config('advertise.banners.placements', []);
    }

    /**
     * @return array{label?: string, size?: string, description?: string}
     */
    public static function placementMeta(string $placement): array
    {
        return (array) config('advertise.banners.placements.'.$placement, []);
    }

    public static function bannerMaxUploadKb(): int
    {
        return (int) config('advertise.banners.max_upload_kb', 5120);
    }

    public static function productIcon(string $key): string
    {
        return match ($key) {
            'promoted_hotel' => 'fa-bed',
            'promoted_restaurant' => 'fa-utensils',
            'promoted_activity' => 'fa-compass',
            'promoted_post' => 'fa-newspaper',
            'backlink' => 'fa-link',
            'banner_ads' => 'fa-rectangle-ad',
            default => 'fa-bullhorn',
        };
    }

    /**
     * Long-form copy for a product from config/advertise.php.
     *
     * @return array<string, mixed>
     */
    public static function productCopy(string $key): array
    {
        $copy = (array) config('advertise.products.'.$key, []);

        return array_merge([
            'features' => [],
            'faqs' => [],
            'meta_title' => '',
            'meta_description' => '',
            'variants' => [],
        ], $copy);
    }

    /**
     * Duration choices offered on a product's order form.
     *
     * @return array<int, int>
     */
    public static function quantityOptions(AdProduct $product): array
    {
        if ($product->unit === 'one_time') {
            return [1];
        }

        $min = max(1, $product->min_quantity);
        $max = $product->maxQuantity();
        $candidates = $product->unit === 'month'
            ? [1, 2, 3, 4, 6, 12]
            : [1, 2, 4, 8, 12, 26, 52];

        $options = array_values(array_filter($candidates, fn (int $quantity): bool => $quantity >= $min && $quantity <= $max));

        if ($options === []) {
            $options = [$min];
        }

        if (! in_array($max, $options, true) && $max >= $min) {
            $options[] = $max;
        }

        sort($options);

        return array_values(array_unique($options));
    }

    /**
     * The active banner for a placement, cached per request so the layout,
     * sidebars and AdSense fallback never query the same slot twice.
     */
    public static function bannerForPlacement(string $placement): ?AdBanner
    {
        $request = app()->bound('request') ? request() : null;
        $cacheKey = 'advertise.banner.'.$placement;

        if ($request !== null && $request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $banner = AdBanner::query()
            ->active()
            ->where('placement', $placement)
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->first();

        if ($request !== null) {
            $request->attributes->set($cacheKey, $banner);
        }

        return $banner;
    }

    /**
     * Whether a usable Stripe API key is configured. Standard secret keys
     * (`sk_...`) and restricted keys (`rk_...`, which need Checkout Sessions
     * read + write permission) are both accepted.
     */
    public static function stripeConfigured(): bool
    {
        $secret = trim((string) config('services.stripe.secret'));

        return $secret !== ''
            && (str_starts_with($secret, 'sk_') || str_starts_with($secret, 'rk_'));
    }

    /**
     * Whether a real-looking webhook signing secret is configured. The
     * placeholder `whsec_...` does not count so the admin panel reports the
     * webhook as missing until the real secret is pasted in.
     */
    public static function webhookConfigured(): bool
    {
        $secret = trim((string) config('services.stripe.webhook_secret'));

        return str_starts_with($secret, 'whsec_') && strlen($secret) >= 20;
    }
}
