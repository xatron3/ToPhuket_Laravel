<?php

namespace App\Http\Controllers;

use App\Models\AdBanner;
use App\Models\AdOrder;
use App\Models\AdProduct;
use App\Models\Content;
use App\Services\Advertise\AdvertiseService;
use App\Services\SeoBuilder;
use App\Support\Advertise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public advertising pages: catalogue, product landing pages, order forms,
 * Stripe checkout hand-off, order status, webhook and banner tracking.
 */
class AdvertiseController extends Controller
{
    public function __construct(private readonly AdvertiseService $advertise) {}

    public function index(): View
    {
        $products = AdProduct::query()->active()->ordered()->with('variants')->get();

        return view('advertise.index', [
            'products' => $products,
            'seo' => SeoBuilder::advertiseIndex($products),
            'stats' => $this->siteStats(),
        ]);
    }

    public function show(string $slug): View
    {
        $product = AdProduct::query()->active()->with('variants')->where('slug', $slug)->firstOrFail();
        $copy = $product->copy();
        $variants = $product->activeVariants();
        $faqs = array_values(array_filter(
            (array) ($copy['faqs'] ?? []),
            fn ($faq): bool => is_array($faq) && ! empty($faq['question']) && ! empty($faq['answer'])
        ));

        return view('advertise.show', [
            'product' => $product,
            'copy' => $copy,
            'variants' => $variants,
            'quantityOptions' => Advertise::quantityOptions($product),
            'faqs' => $faqs,
            'seo' => SeoBuilder::advertiseProduct($product, $faqs),
            'stats' => $this->siteStats(),
            'stripeReady' => Advertise::stripeConfigured(),
            'otherProducts' => AdProduct::query()->active()->ordered()->with('variants')->where('id', '!=', $product->id)->get(),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = AdProduct::query()->active()->with('variants')->where('slug', $slug)->firstOrFail();
        $variants = $product->activeVariants();

        $isBanner = $product->key === 'banner_ads';
        $isBacklink = $product->key === 'backlink';
        $isPromoted = in_array($product->key, ['promoted_hotel', 'promoted_restaurant', 'promoted_activity', 'promoted_post'], true);

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:60'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'quantity' => ['required', 'integer', 'min:'.$product->min_quantity, 'max:'.$product->maxQuantity()],
        ];

        if ($variants->isNotEmpty()) {
            $rules['variant'] = ['required', Rule::in($variants->pluck('key')->all())];
        }

        if ($isPromoted || $isBacklink) {
            $rules['listing_name'] = ['required', 'string', 'max:160'];
        }

        if ($isBacklink) {
            $rules['target_url'] = ['required', 'url:http,https', 'max:500'];
            $rules['anchor_text'] = ['required', 'string', 'max:120'];
        }

        if ($isBanner) {
            $rules['target_url'] = ['required', 'url:http,https', 'max:500'];
            $rules['alt_text'] = ['nullable', 'string', 'max:255'];
            $rules['banner_file'] = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.Advertise::bannerMaxUploadKb()];
        }

        $data = $request->validate($rules, [
            'target_url.required' => 'Please enter the URL your ad or link should point to.',
            'banner_file.required' => 'Please upload your banner image.',
            'banner_file.max' => 'The banner image may not be larger than '.Advertise::bannerMaxUploadKb().' KB.',
        ]);

        $variant = $variants->isNotEmpty()
            ? $variants->firstWhere('key', (string) ($data['variant'] ?? ''))
            : null;

        $order = $this->advertise->createOrder($product, $variant, [
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'target_url' => $data['target_url'] ?? null,
            'anchor_text' => $data['anchor_text'] ?? null,
            'listing_name' => $data['listing_name'] ?? null,
            'notes' => $data['notes'] ?? null,
            'alt_text' => $data['alt_text'] ?? null,
            'ip_address' => $request->ip(),
        ], (int) $data['quantity'], $request->file('banner_file'));

        if (! Advertise::stripeConfigured()) {
            return redirect()
                ->route('advertise.orders.show', $order->reference)
                ->with('status', 'Your order has been received. Online card payments are not switched on yet — we will email you a secure payment link.');
        }

        try {
            $url = $this->advertise->startCheckout($order);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('advertise.orders.show', $order->reference)
                ->with('error', $this->checkoutErrorMessage($exception));
        }

        return redirect()->away($url);
    }

    public function showOrder(Request $request, string $reference): View
    {
        $order = AdOrder::query()->with(['product', 'banner', 'content'])->where('reference', $reference)->firstOrFail();

        $sessionId = trim((string) $request->query('session_id', ''));

        if ($sessionId !== '' && ! $order->isPaid() && Advertise::stripeConfigured()) {
            try {
                $session = $this->advertise->stripe()->retrieveCheckoutSession($sessionId);

                if ($session !== null) {
                    $this->advertise->syncCheckoutSession($session);
                    $order->refresh()->load(['product', 'banner', 'content']);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return view('advertise.order', [
            'order' => $order,
            'cancelled' => $request->boolean('cancelled'),
            'stripeReady' => Advertise::stripeConfigured(),
            'seo' => SeoBuilder::advertiseOrder($order),
        ]);
    }

    public function pay(string $reference): RedirectResponse
    {
        $order = AdOrder::query()->where('reference', $reference)->firstOrFail();

        if ($order->isPaid()) {
            return redirect()->route('advertise.orders.show', $order->reference)->with('status', 'This order has already been paid.');
        }

        if (! Advertise::stripeConfigured()) {
            return redirect()->route('advertise.orders.show', $order->reference)->with('error', 'Online card payments are not switched on yet.');
        }

        try {
            $url = $this->advertise->startCheckout($order);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('advertise.orders.show', $order->reference)->with('error', $this->checkoutErrorMessage($exception));
        }

        return redirect()->away($url);
    }

    /**
     * Human-readable message for a failed Stripe Checkout start. Includes the
     * Stripe API message so key/permission problems can be fixed quickly.
     */
    protected function checkoutErrorMessage(\Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        return $message !== ''
            ? 'We could not start the secure checkout: '.$message
            : 'We could not start the secure checkout. Please try again.';
    }

    /**
     * Stripe webhook endpoint. Verified with the webhook signing secret so the
     * order state can be settled without the buyer returning to the site.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        if (! $this->advertise->stripe()->verifyWebhookSignature($payload, is_string($signature) ? $signature : null)) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $type = (string) ($event['type'] ?? '');
        $session = $event['data']['object'] ?? null;

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true) && is_array($session)) {
            $this->advertise->syncCheckoutSession($session);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Track a banner click and send the visitor to the advertiser's URL.
     */
    public function bannerClick(int $banner): RedirectResponse
    {
        $adBanner = AdBanner::query()->findOrFail($banner);

        if ($adBanner->isActive()) {
            $adBanner->increment('clicks');
        }

        $url = trim((string) $adBanner->link_url);

        abort_unless(preg_match('#^https?://#i', $url) === 1, 404);

        return redirect()->away($url);
    }

    /**
     * 1×1 transparent GIF used to count banner impressions.
     */
    public function bannerImpression(int $banner): Response
    {
        $adBanner = AdBanner::query()->find($banner);

        if ($adBanner && $adBanner->isActive()) {
            $adBanner->increment('impressions');
        }

        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200)
            ->header('Content-Type', 'image/gif')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Published content counts used as social proof on the advertise pages.
     *
     * @return array<int, array{label: string, value: int, icon: string}>
     */
    protected function siteStats(): array
    {
        $counts = Content::query()
            ->published()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            ['label' => 'Hotels & stays', 'value' => (int) ($counts['hotel'] ?? 0), 'icon' => 'fa-bed'],
            ['label' => 'Restaurants', 'value' => (int) ($counts['restaurant'] ?? 0), 'icon' => 'fa-utensils'],
            ['label' => 'Things to do', 'value' => (int) ($counts['activity'] ?? 0), 'icon' => 'fa-compass'],
            ['label' => 'Travel guides', 'value' => (int) ($counts['post'] ?? 0), 'icon' => 'fa-newspaper'],
        ];
    }
}
