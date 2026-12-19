<?php

namespace App\Services\Advertise;

use App\Models\AdBanner;
use App\Models\AdOrder;
use App\Models\AdProduct;
use App\Models\AdProductVariant;
use App\Support\Advertise;
use App\Support\Settings;
use App\Support\Site;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business rules for advertising orders: pricing with volume discounts,
 * order/creative creation, Stripe checkout, payment settlement and admin
 * fulfilment updates.
 */
class AdvertiseService
{
    public function __construct(private readonly StripeClient $stripe) {}

    public function stripe(): StripeClient
    {
        return $this->stripe;
    }

    /**
     * Price an order with the site-wide discount plus automatic volume
     * discounts.
     *
     * @return array{unit_price_cents: int, quantity: int, subtotal_cents: int, sale_discount_percent: int, sale_discount_cents: int, volume_discount_percent: int, volume_discount_cents: int, discount_percent: int, discount_cents: int, total_cents: int}
     */
    public function price(AdProduct $product, ?AdProductVariant $variant, int $quantity): array
    {
        $unitPrice = $variant?->price_cents ?? $product->price_cents;

        return Advertise::priceBreakdown($unitPrice, $product->unit, $quantity);
    }

    /**
     * Create a pending order (plus a pending banner creative for banner orders).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createOrder(AdProduct $product, ?AdProductVariant $variant, array $attributes, int $quantity, ?UploadedFile $bannerFile = null): AdOrder
    {
        $quantity = $product->unit === 'one_time' ? 1 : max(1, $quantity);
        $pricing = $this->price($product, $variant, $quantity);

        $order = AdOrder::query()->create([
            'ad_product_id' => $product->id,
            'product_key' => $product->key,
            'product_name' => $product->name,
            'variant_key' => $variant?->key,
            'variant_label' => $variant?->label,
            'advertiser_name' => $attributes['name'],
            'advertiser_email' => $attributes['email'],
            'company' => $attributes['company'] ?? null,
            'website_url' => $attributes['website_url'] ?? null,
            'phone' => $attributes['phone'] ?? null,
            'target_url' => $attributes['target_url'] ?? null,
            'anchor_text' => $attributes['anchor_text'] ?? null,
            'listing_name' => $attributes['listing_name'] ?? null,
            'notes' => $attributes['notes'] ?? null,
            'quantity' => $quantity,
            'unit' => $product->unit,
            'unit_price_cents' => $pricing['unit_price_cents'],
            'subtotal_cents' => $pricing['subtotal_cents'],
            'sale_discount_percent' => $pricing['sale_discount_percent'],
            'volume_discount_percent' => $pricing['volume_discount_percent'],
            'sale_discount_cents' => $pricing['sale_discount_cents'],
            'discount_cents' => $pricing['discount_cents'],
            'total_cents' => $pricing['total_cents'],
            'currency' => Advertise::currency(),
            'status' => AdOrder::STATUS_PENDING,
            'payment_status' => 'unpaid',
            'ip_address' => $attributes['ip_address'] ?? null,
        ]);

        if ($product->key === 'banner_ads' && $bannerFile !== null) {
            $this->storeBannerCreative($order, $bannerFile, $variant, $attributes);
        }

        return $order->fresh(['banner']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function storeBannerCreative(AdOrder $order, UploadedFile $file, ?AdProductVariant $variant, array $attributes): AdBanner
    {
        $directory = 'banners/'.now()->format('Y/m');
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'png');
        $filename = Str::lower(Str::random(24)).'.'.$extension;
        $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];

        $file->storeAs($directory, $filename, 'public');

        return AdBanner::query()->create([
            'ad_order_id' => $order->id,
            'advertiser_name' => $order->company ?: $order->advertiser_name,
            'placement' => $variant?->key ?? 'sidebar',
            'image_path' => $directory.'/'.$filename,
            'link_url' => (string) ($attributes['target_url'] ?? ''),
            'alt_text' => $attributes['alt_text'] ?? null,
            'width' => $dimensions[0] ? (int) $dimensions[0] : null,
            'height' => $dimensions[1] ? (int) $dimensions[1] : null,
            'status' => AdBanner::STATUS_PENDING,
        ]);
    }

    /**
     * Create a Stripe Checkout Session for the order and return its hosted URL.
     */
    public function startCheckout(AdOrder $order): string
    {
        $description = $order->product_name
            .($order->variant_label ? ' — '.$order->variant_label : '')
            .' · '.$order->durationLabel()
            .($order->discount_cents > 0 ? ' (volume discount applied)' : '');

        // Use APP_URL so live Checkout always returns to the https domain even
        // behind a proxy with an http request scheme.
        $orderUrl = Site::url('/advertise/order/'.$order->reference.'/');

        $session = $this->stripe->createCheckoutSession([
            'mode' => 'payment',
            'success_url' => $orderUrl.'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $orderUrl.'?cancelled=1',
            'customer_email' => $order->advertiser_email,
            'client_reference_id' => $order->reference,
            'line_items' => [
                [
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $order->currency,
                        'unit_amount' => $order->total_cents,
                        'product_data' => [
                            'name' => $order->product_name,
                            'description' => $description,
                        ],
                    ],
                ],
            ],
            // Managed Payments can be enabled by default on Stripe accounts and
            // requires eligible digital-goods product tax codes. Advertising
            // services are not eligible, so opt out explicitly for this session.
            'managed_payments' => [
                'enabled' => 'false',
            ],
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_reference' => $order->reference,
            ],
            'payment_intent_data' => [
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'order_reference' => $order->reference,
                ],
            ],
        ]);

        $sessionId = (string) ($session['id'] ?? '');

        if ($sessionId !== '') {
            $order->forceFill(['stripe_checkout_session_id' => $sessionId])->save();
        }

        return (string) $session['url'];
    }

    /**
     * Mark an order paid (idempotent). Banner orders go live automatically
     * unless the admin has disabled auto-activation.
     */
    public function markPaid(AdOrder $order, ?string $paymentIntentId = null, ?string $sessionId = null): AdOrder
    {
        if ($order->paid_at !== null) {
            return $order;
        }

        $paidAt = now();
        $startsAt = $paidAt->copy();
        $endsAt = $this->calculateEndsAt($order, $startsAt);

        $status = AdOrder::STATUS_PAID;
        $bannerStatus = AdBanner::STATUS_PENDING;

        if ($order->isBanner()) {
            $autoActivate = filter_var(Settings::get('advertise.auto_activate_banners', '1'), FILTER_VALIDATE_BOOLEAN);

            if ($autoActivate) {
                $status = AdOrder::STATUS_ACTIVE;
                $bannerStatus = AdBanner::STATUS_ACTIVE;
            }
        }

        $order->forceFill([
            'status' => $status,
            'payment_status' => 'paid',
            'paid_at' => $paidAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'stripe_payment_intent_id' => $paymentIntentId ?: $order->stripe_payment_intent_id,
            'stripe_checkout_session_id' => $sessionId ?: $order->stripe_checkout_session_id,
        ])->save();

        $banner = $order->banner;

        if ($order->isBanner() && $banner) {
            $banner->forceFill([
                'status' => $bannerStatus,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])->save();
        }

        return $order->fresh(['banner', 'product']);
    }

    /**
     * End date for the purchased run. Sponsored posts stay featured for 30
     * days; backlinks and other one-time products have no end date.
     */
    public function calculateEndsAt(AdOrder $order, CarbonInterface $start): ?CarbonInterface
    {
        if ($order->unit === 'one_time') {
            return $order->product_key === 'promoted_post'
                ? $start->copy()->addDays(30)
                : null;
        }

        $quantity = max(1, $order->quantity);

        return $order->unit === 'week'
            ? $start->copy()->addWeeks($quantity)
            : $start->copy()->addMonths($quantity);
    }

    /**
     * Apply a paid Stripe Checkout Session payload to its order.
     *
     * @param  array<string, mixed>  $session
     */
    public function syncCheckoutSession(array $session): ?AdOrder
    {
        $order = null;
        $orderId = $session['metadata']['order_id'] ?? null;

        if (is_numeric($orderId)) {
            $order = AdOrder::query()->find((int) $orderId);
        }

        $reference = (string) ($session['client_reference_id'] ?? ($session['metadata']['order_reference'] ?? ''));

        if (! $order && $reference !== '') {
            $order = AdOrder::query()->where('reference', $reference)->first();
        }

        if (! $order) {
            return null;
        }

        $paymentStatus = (string) ($session['payment_status'] ?? '');

        if ($paymentStatus === 'paid') {
            $paymentIntent = $session['payment_intent'] ?? null;
            $sessionId = $session['id'] ?? null;

            return $this->markPaid(
                $order,
                is_string($paymentIntent) ? $paymentIntent : null,
                is_string($sessionId) ? $sessionId : null
            );
        }

        return $order;
    }

    /**
     * Save admin fulfilment changes: status, linked content, run dates,
     * notes and the matching banner state.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFromAdmin(AdOrder $order, array $data): AdOrder
    {
        $status = (string) ($data['status'] ?? $order->status);
        $contentId = array_key_exists('content_id', $data)
            ? (filled($data['content_id']) ? (int) $data['content_id'] : null)
            : $order->content_id;
        $startsAt = $this->parseDate($data['starts_at'] ?? null) ?? $order->starts_at;
        $endsAt = $this->parseDate($data['ends_at'] ?? null) ?? $order->ends_at;

        if ($order->isPromotion() && $status === AdOrder::STATUS_ACTIVE && ! $contentId) {
            throw ValidationException::withMessages([
                'content_id' => 'Select the content item to promote before activating this order.',
            ]);
        }

        if ($status === AdOrder::STATUS_ACTIVE && ($order->isPromotion() || $order->isBanner())) {
            $startsAt = $startsAt ?? now();

            if (blank($data['ends_at'] ?? null)) {
                if ($endsAt === null || filled($data['starts_at'] ?? null)) {
                    $endsAt = $this->calculateEndsAt($order, $startsAt);
                }
            }
        }

        $order->forceFill([
            'status' => $status,
            'content_id' => $contentId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'admin_notes' => array_key_exists('admin_notes', $data) ? $data['admin_notes'] : $order->admin_notes,
        ])->save();

        if ($order->isBanner() && $order->banner) {
            $this->syncBannerFromOrder($order);
        }

        return $order->fresh(['banner', 'product', 'content']);
    }

    /**
     * Mirror the order state onto its banner creative.
     */
    public function syncBannerFromOrder(AdOrder $order): void
    {
        $banner = $order->banner;

        if (! $banner) {
            return;
        }

        $bannerStatus = match ($order->status) {
            AdOrder::STATUS_ACTIVE => AdBanner::STATUS_ACTIVE,
            AdOrder::STATUS_COMPLETED => AdBanner::STATUS_EXPIRED,
            AdOrder::STATUS_CANCELLED => AdBanner::STATUS_REJECTED,
            default => AdBanner::STATUS_PENDING,
        };

        $banner->forceFill([
            'status' => $bannerStatus,
            'starts_at' => $order->starts_at,
            'ends_at' => $order->ends_at,
        ])->save();
    }

    protected function parseDate(mixed $value): ?CarbonInterface
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        return Carbon::parse($value);
    }
}
