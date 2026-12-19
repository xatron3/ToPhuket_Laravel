<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\AdBanner;
use App\Models\AdOrder;
use App\Models\AdProduct;
use App\Models\Hotel;
use App\Models\User;
use App\Services\Advertise\AdvertiseService;
use App\Support\Promotions;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Public advertise catalogue, product pages, Stripe checkout/webhook flow,
 * banner rendering/tracking, promoted content and admin management.
 */
class AdvertiseTest extends TestCase
{
    use DatabaseTransactions;

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'advertise-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    protected function product(string $key): AdProduct
    {
        return AdProduct::query()->where('key', $key)->firstOrFail()->load('variants');
    }

    protected function getPage(string $uri): TestResponse
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    protected function configureStripe(): void
    {
        config([
            'services.stripe.key' => 'pk_test_fake',
            'services.stripe.secret' => 'sk_test_fake',
            'services.stripe.webhook_secret' => 'whsec_test_fake_signing_secret',
        ]);
    }

    protected function fakeStripeCheckout(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_12345',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_12345',
            ], 200),
        ]);
    }

    protected function webhookPayload(AdOrder $order, string $event = 'checkout.session.completed'): string
    {
        return json_encode([
            'id' => 'evt_test_123',
            'type' => $event,
            'data' => [
                'object' => [
                    'id' => $order->stripe_checkout_session_id ?: 'cs_test_12345',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_test_12345',
                    'client_reference_id' => $order->reference,
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'order_reference' => $order->reference,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    protected function signedWebhookHeader(string $payload, string $secret = 'whsec_test_fake_signing_secret'): string
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return "t={$timestamp},v1={$signature}";
    }

    protected function postWebhook(string $payload, string $signatureHeader): TestResponse
    {
        return $this->call('POST', route('advertise.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signatureHeader,
        ], $payload);
    }

    public function test_advertise_landing_and_product_pages_render_the_active_catalogue(): void
    {
        AdProduct::query()->create([
            'key' => 'test_inactive_product',
            'name' => 'Hidden Test Product',
            'slug' => 'hidden-test-product',
            'unit' => 'month',
            'price_cents' => 9900,
            'min_quantity' => 1,
            'max_quantity' => 12,
            'is_active' => false,
            'sort_order' => 99,
        ]);

        $this->getPage('/advertise/')
            ->assertOk()
            ->assertSee('Reach travellers planning their Phuket trip')
            ->assertSee('Promoted Hotel Listing')
            ->assertSee('Banner Advertising')
            ->assertSee('$149')
            ->assertSee('$104.30')
            ->assertSee('30% off')
            ->assertSee(route('advertise.show', 'promoted-hotels'), false)
            ->assertDontSee('Hidden Test Product');

        $this->getPage('/advertise/banner-ads/')
            ->assertOk()
            ->assertSee('Banner Advertising')
            ->assertSee('Header leaderboard')
            ->assertSee('$75')
            ->assertSee('$52.50')
            ->assertSee('970 × 90 px')
            ->assertSee('name="banner_file"', false)
            ->assertSee('data-advertise-form', false)
            ->assertSee('data-discount-percent="30"', false)
            ->assertSee('Frequently asked questions')
            ->assertSee('application/ld+json', false);

        $this->getPage('/advertise/hidden-test-product/')->assertNotFound();
    }

    public function test_advertise_links_appear_in_the_footer_contact_form_header_and_homepage(): void
    {
        $this->getPage('/')
            ->assertOk()
            ->assertSee('Own a hotel, restaurant or tour in Phuket?')
            ->assertSee('Advertise with us')
            ->assertSee('Advertise options');

        $this->getPage('/contact/')
            ->assertOk()
            ->assertSee('Advertise with us')
            ->assertSee('See advertise options')
            ->assertSee('href="/advertise/"', false);
    }

    public function test_promoted_hotel_order_creates_a_stripe_checkout_session_with_sale_and_volume_discounts(): void
    {
        $this->configureStripe();
        $this->fakeStripeCheckout();

        $response = $this->post(route('advertise.orders.store', 'promoted-hotels'), [
            'name' => 'Jane Hotelier',
            'email' => 'jane@example.com',
            'company' => 'Hotel Test',
            'listing_name' => 'Test Resort',
            'website_url' => 'https://hotel.example.com',
            'quantity' => 3,
        ]);

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_12345');

        $order = AdOrder::query()->latest('id')->firstOrFail();

        $this->assertSame('promoted_hotel', $order->product_key);
        $this->assertSame(AdOrder::STATUS_PENDING, $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(3, $order->quantity);
        $this->assertSame(14900, $order->unit_price_cents);
        $this->assertSame(44700, $order->subtotal_cents);
        $this->assertSame(30, $order->sale_discount_percent);
        $this->assertSame(13410, $order->sale_discount_cents);
        $this->assertSame(10, $order->volume_discount_percent);
        $this->assertSame(17880, $order->discount_cents);
        $this->assertSame(26820, $order->total_cents);
        $this->assertSame('cs_test_12345', $order->stripe_checkout_session_id);
        $this->assertStringStartsWith('TP-AD-', $order->reference);

        Http::assertSent(function (ClientRequest $request) use ($order): bool {
            if ($request->url() !== 'https://api.stripe.com/v1/checkout/sessions') {
                return false;
            }

            return $request['mode'] === 'payment'
                && $request['managed_payments']['enabled'] === 'false'
                && (int) $request['line_items'][0]['price_data']['unit_amount'] === 26820
                && $request['line_items'][0]['price_data']['currency'] === 'usd'
                && $request['customer_email'] === 'jane@example.com'
                && $request['metadata']['order_id'] === (string) $order->id
                && str_contains((string) $request['success_url'], 'session_id={CHECKOUT_SESSION_ID}');
        });
    }

    public function test_banner_order_uploads_creative_and_goes_live_after_stripe_webhook(): void
    {
        Storage::fake('public');
        $this->configureStripe();
        $this->fakeStripeCheckout();

        $path = tempnam(sys_get_temp_dir(), 'tph').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nH0AAAAASUVORK5CYII='));
        $file = new UploadedFile($path, 'banner.png', 'image/png', null, true);

        $response = $this->post(route('advertise.orders.store', 'banner-ads'), [
            'name' => 'Banner Buyer',
            'email' => 'banner@example.com',
            'company' => 'Banner Co',
            'variant' => 'header',
            'quantity' => 4,
            'target_url' => 'https://example.com/offer',
            'alt_text' => 'Test banner creative',
            'banner_file' => $file,
        ]);

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_12345');

        $order = AdOrder::query()->latest('id')->firstOrFail();
        $banner = $order->banner;

        $this->assertNotNull($banner);
        $this->assertSame(AdBanner::STATUS_PENDING, $banner->status);
        $this->assertSame('header', $banner->placement);
        $this->assertSame(7500, $order->unit_price_cents);
        $this->assertSame(30000, $order->subtotal_cents);
        $this->assertSame(30, $order->sale_discount_percent);
        $this->assertSame(9000, $order->sale_discount_cents);
        $this->assertSame(10, $order->volume_discount_percent);
        $this->assertSame(12000, $order->discount_cents);
        $this->assertSame(18000, $order->total_cents);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->postWebhook('{}', 't='.time().',v1=bad')->assertStatus(400);
        $this->assertSame(AdOrder::STATUS_PENDING, $order->fresh()->status);

        $payload = $this->webhookPayload($order);
        $this->postWebhook($payload, $this->signedWebhookHeader($payload))
            ->assertOk()
            ->assertJsonPath('received', true);

        $order->refresh()->load('banner');
        $banner->refresh();

        $this->assertSame(AdOrder::STATUS_ACTIVE, $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->starts_at);
        $this->assertSame(AdBanner::STATUS_ACTIVE, $banner->status);
        $this->assertTrue($banner->ends_at->between(now()->addWeeks(4)->subMinute(), now()->addWeeks(4)->addMinute()));

        $this->getPage('/advertise/')
            ->assertOk()
            ->assertSee('data-banner-region="header"', false)
            ->assertSee($banner->url(), false)
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee(route('advertise.banner.click', $banner->id), false)
            ->assertSee(route('advertise.banner.impression', $banner->id), false);

        $this->get(route('advertise.banner.click', $banner->id))
            ->assertRedirect('https://example.com/offer');
        $this->assertSame(1, $banner->fresh()->clicks);

        $this->get(route('advertise.banner.impression', $banner->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif');
        $this->assertSame(1, $banner->fresh()->impressions);

        @unlink($path);
    }

    public function test_pay_button_redirects_to_stripe_checkout(): void
    {
        $this->configureStripe();
        $this->fakeStripeCheckout();

        $order = app(AdvertiseService::class)->createOrder($this->product('promoted_hotel'), null, [
            'name' => 'Pay Buyer',
            'email' => 'pay@example.com',
            'listing_name' => 'Pay Hotel',
        ], 1);

        $this->post(route('advertise.orders.pay', $order->reference))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_12345');

        $this->assertSame('cs_test_12345', $order->fresh()->stripe_checkout_session_id);
    }

    public function test_pay_button_surfaces_the_stripe_error_on_the_order_page(): void
    {
        $this->configureStripe();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'error' => ['message' => 'The provided key does not have the required permissions for Checkout Sessions.'],
            ], 403),
        ]);

        $order = app(AdvertiseService::class)->createOrder($this->product('promoted_hotel'), null, [
            'name' => 'Pay Error Buyer',
            'email' => 'pay-error@example.com',
            'listing_name' => 'Pay Error Hotel',
        ], 1);

        $response = $this->post(route('advertise.orders.pay', $order->reference));

        $response->assertRedirect(route('advertise.orders.show', $order->reference));
        $response->assertSessionHas('error', 'We could not start the secure checkout: The provided key does not have the required permissions for Checkout Sessions.');

        $this->getPage(route('advertise.orders.show', $order->reference, false))
            ->assertOk()
            ->assertSee('The provided key does not have the required permissions for Checkout Sessions.');
    }

    public function test_orders_can_be_submitted_without_stripe_and_show_on_the_order_page(): void
    {
        config(['services.stripe.secret' => null]);

        $response = $this->post(route('advertise.orders.store', 'backlinks'), [
            'name' => 'Link Buyer',
            'email' => 'link@example.com',
            'listing_name' => 'Link Co',
            'target_url' => 'https://example.com/target',
            'anchor_text' => 'Phuket guide',
            'quantity' => 1,
        ]);

        $order = AdOrder::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('advertise.orders.show', $order->reference));
        $response->assertSessionHas('status');

        $this->assertSame('backlink', $order->product_key);
        $this->assertSame(AdOrder::STATUS_PENDING, $order->status);
        $this->assertSame(19900, $order->subtotal_cents);
        $this->assertSame(30, $order->sale_discount_percent);
        $this->assertSame(5970, $order->sale_discount_cents);
        $this->assertSame(5970, $order->discount_cents);
        $this->assertSame(13930, $order->total_cents);
        $this->assertSame('https://example.com/target', $order->target_url);
        $this->assertSame('Phuket guide', $order->anchor_text);

        $this->getPage(route('advertise.orders.show', $order->reference, false))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Complete your payment')
            ->assertSee('Sale discount (30% off)')
            ->assertSee('$139.30')
            ->assertSee('Online card payments are not switched on yet.');
    }

    public function test_admin_can_link_and_activate_promoted_content_for_a_paid_order(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $hotel = Hotel::query()->create([
            'title' => 'Promoted Test Hotel',
            'slug' => 'promoted-test-hotel',
            'status' => 'publish',
            'excerpt' => 'A promoted test hotel.',
        ]);

        $otherHotel = Hotel::query()->create([
            'title' => 'Regular Test Hotel',
            'slug' => 'regular-test-hotel',
            'status' => 'publish',
        ]);

        $product = $this->product('promoted_hotel');
        $service = app(AdvertiseService::class);

        $order = $service->createOrder($product, null, [
            'name' => 'Promo Buyer',
            'email' => 'promo@example.com',
            'listing_name' => 'Promoted Test Hotel',
        ], 1);
        $service->markPaid($order);

        $this->assertSame(AdOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertTrue(Promotions::content('hotel')->where('id', $hotel->id)->isEmpty());

        $this->put(route('admin.advertise.orders.update', $order->id), [
            'status' => AdOrder::STATUS_ACTIVE,
            'content_id' => $hotel->id,
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'ends_at' => '',
            'admin_notes' => 'Activated in test.',
        ])->assertRedirect(route('admin.advertise.orders.show', $order->id));

        $order->refresh();

        $this->assertSame(AdOrder::STATUS_ACTIVE, $order->status);
        $this->assertSame($hotel->id, (int) $order->content_id);
        $this->assertNotNull($order->ends_at);

        $this->assertTrue(Promotions::isPromoted($hotel->id));
        $this->assertSame([$hotel->id], Promotions::activeContentIds('hotel'));
        $this->assertSame($hotel->id, Promotions::mergeInto('hotel', collect([$otherHotel]))->first()->id);

        $this->getPage('/hotels-phuket/')
            ->assertOk()
            ->assertSee('Promoted Test Hotel')
            ->assertSee('Sponsored');

        $this->getPage('/admin/advertise/orders/'.$order->id)
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Promoted Test Hotel');
    }

    public function test_admin_can_manage_ad_orders_banners_and_product_prices(): void
    {
        $this->actingAs($this->admin());

        $hotelProduct = $this->product('promoted_hotel');

        $this->getPage('/admin/advertise/orders')
            ->assertOk()
            ->assertSee('Ad orders');

        $this->getPage('/admin/advertise/banners')
            ->assertOk()
            ->assertSee('Banners');

        $this->getPage('/admin/advertise/products')
            ->assertOk()
            ->assertSee('Products &amp; pricing', false)
            ->assertSee('Site-wide discount')
            ->assertSee('Promoted Hotel Listing')
            ->assertSee('Header leaderboard');

        $this->put(route('admin.advertise.products.update'), [
            'auto_activate_banners' => '0',
            'discount_percent' => '25',
            'products' => [
                $hotelProduct->id => [
                    'name' => 'Promoted Hotel Listing Plus',
                    'tagline' => 'Updated tagline',
                    'description' => 'Updated description',
                    'price' => '199',
                    'min_quantity' => 1,
                    'max_quantity' => 12,
                    'is_active' => '1',
                    'sort_order' => 1,
                ],
            ],
        ])->assertRedirect(route('admin.advertise.products.index'));

        $hotelProduct->refresh();

        $this->assertSame('Promoted Hotel Listing Plus', $hotelProduct->name);
        $this->assertSame(19900, $hotelProduct->price_cents);
        $this->assertSame('Updated tagline', $hotelProduct->tagline);
        $this->assertDatabaseHas('site_settings', ['key' => 'advertise.auto_activate_banners', 'value' => '0']);
        $this->assertDatabaseHas('site_settings', ['key' => 'advertise.discount_percent', 'value' => '25']);

        $this->getPage('/advertise/promoted-hotels/')
            ->assertOk()
            ->assertSee('Promoted Hotel Listing Plus')
            ->assertSee('$199')
            ->assertSee('$149.25')
            ->assertSee('25% off');
    }

    public function test_admin_can_edit_a_banner_campaign(): void
    {
        $this->actingAs($this->admin());
        Storage::fake('public');

        $bannerProduct = $this->product('banner_ads');

        $order = AdOrder::query()->create([
            'ad_product_id' => $bannerProduct->id,
            'product_key' => 'banner_ads',
            'product_name' => $bannerProduct->name,
            'variant_key' => 'header',
            'variant_label' => 'Header leaderboard',
            'advertiser_name' => 'Banner Admin',
            'advertiser_email' => 'banner-admin@example.com',
            'quantity' => 1,
            'unit' => 'week',
            'unit_price_cents' => 7500,
            'subtotal_cents' => 7500,
            'discount_cents' => 0,
            'total_cents' => 7500,
            'currency' => 'usd',
            'status' => AdOrder::STATUS_ACTIVE,
            'payment_status' => 'paid',
            'paid_at' => now(),
            'starts_at' => now(),
            'ends_at' => now()->addWeek(),
        ]);

        Storage::disk('public')->put('banners/test-banner.png', 'fake');

        $banner = AdBanner::query()->create([
            'ad_order_id' => $order->id,
            'advertiser_name' => 'Banner Admin',
            'placement' => 'header',
            'image_path' => 'banners/test-banner.png',
            'link_url' => 'https://example.com/old',
            'status' => AdBanner::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addWeek(),
        ]);

        $this->getPage('/admin/advertise/banners/'.$banner->id.'/edit')
            ->assertOk()
            ->assertSee('Edit banner')
            ->assertSee('Banner Admin');

        $this->put(route('admin.advertise.banners.update', $banner->id), [
            'placement' => 'sidebar',
            'link_url' => 'https://example.com/new',
            'alt_text' => 'Updated alt',
            'status' => AdBanner::STATUS_PAUSED,
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addWeeks(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('admin.advertise.banners.edit', $banner->id));

        $banner->refresh();

        $this->assertSame('sidebar', $banner->placement);
        $this->assertSame('https://example.com/new', $banner->link_url);
        $this->assertSame('Updated alt', $banner->alt_text);
        $this->assertSame(AdBanner::STATUS_PAUSED, $banner->status);
    }

    public function test_banners_stay_pending_for_review_when_auto_activation_is_disabled(): void
    {
        Storage::fake('public');
        config(['services.stripe.secret' => null]);
        Settings::set('advertise.auto_activate_banners', '0');

        $path = tempnam(sys_get_temp_dir(), 'tph').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nH0AAAAASUVORK5CYII='));
        $file = new UploadedFile($path, 'review.png', 'image/png', null, true);

        $this->post(route('advertise.orders.store', 'banner-ads'), [
            'name' => 'Review Buyer',
            'email' => 'review@example.com',
            'variant' => 'footer',
            'quantity' => 1,
            'target_url' => 'https://example.com/review',
            'banner_file' => $file,
        ])->assertRedirect();

        $order = AdOrder::query()->latest('id')->firstOrFail();
        $order = app(AdvertiseService::class)->markPaid($order);

        $this->assertSame(AdOrder::STATUS_PAID, $order->status);
        $this->assertSame(AdBanner::STATUS_PENDING, $order->banner->status);

        // A pending banner is not rendered on the public site until reviewed.
        $this->getPage('/advertise/')
            ->assertOk()
            ->assertDontSee('data-banner-region="footer"', false);

        @unlink($path);
    }

    public function test_returning_from_stripe_marks_the_order_paid(): void
    {
        $product = $this->product('promoted_restaurant');
        $service = app(AdvertiseService::class);

        $order = $service->createOrder($product, null, [
            'name' => 'Return Buyer',
            'email' => 'return@example.com',
            'listing_name' => 'Return Restaurant',
        ], 1);

        $this->configureStripe();

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_return' => Http::response([
                'id' => 'cs_test_return',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_return',
                'client_reference_id' => $order->reference,
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'order_reference' => $order->reference,
                ],
            ], 200),
        ]);

        $this->getPage(route('advertise.orders.show', $order->reference, false).'?session_id=cs_test_return')
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Payment received');

        $order->refresh();

        $this->assertSame(AdOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('pi_test_return', $order->stripe_payment_intent_id);
    }

    public function test_expire_command_completes_finished_promotions_and_banners(): void
    {
        $service = app(AdvertiseService::class);

        $promotion = $service->createOrder($this->product('promoted_activity'), null, [
            'name' => 'Expire Buyer',
            'email' => 'expire@example.com',
            'listing_name' => 'Old Tour',
        ], 1);

        $promotion->forceFill([
            'status' => AdOrder::STATUS_ACTIVE,
            'payment_status' => 'paid',
            'paid_at' => now()->subMonth(),
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ])->save();

        $bannerProduct = $this->product('banner_ads');
        $bannerOrder = $service->createOrder($bannerProduct, $bannerProduct->variants->firstWhere('key', 'sidebar'), [
            'name' => 'Banner Expire',
            'email' => 'banner-expire@example.com',
            'target_url' => 'https://example.com/expired',
        ], 1);

        $bannerOrder->forceFill([
            'status' => AdOrder::STATUS_ACTIVE,
            'payment_status' => 'paid',
            'paid_at' => now()->subWeeks(2),
            'starts_at' => now()->subWeeks(2),
            'ends_at' => now()->subDay(),
        ])->save();

        $banner = AdBanner::query()->create([
            'ad_order_id' => $bannerOrder->id,
            'advertiser_name' => 'Banner Expire',
            'placement' => 'sidebar',
            'image_path' => 'banners/expired.png',
            'link_url' => 'https://example.com/expired',
            'status' => AdBanner::STATUS_ACTIVE,
            'starts_at' => now()->subWeeks(2),
            'ends_at' => now()->subDay(),
        ]);

        $this->artisan('advertise:expire')->assertSuccessful();

        $this->assertSame(AdOrder::STATUS_COMPLETED, $promotion->fresh()->status);
        $this->assertSame(AdOrder::STATUS_COMPLETED, $bannerOrder->fresh()->status);
        $this->assertSame(AdBanner::STATUS_EXPIRED, $banner->fresh()->status);
    }

    public function test_admin_can_update_banner_placement_prices(): void
    {
        $this->actingAs($this->admin());

        $product = $this->product('banner_ads');
        $variant = $product->variants->firstWhere('key', 'header');

        $this->put(route('admin.advertise.products.update'), [
            'auto_activate_banners' => '1',
            'discount_percent' => '30',
            'products' => [
                $product->id => [
                    'name' => $product->name,
                    'tagline' => $product->tagline,
                    'description' => $product->description,
                    'price' => '49.00',
                    'min_quantity' => 1,
                    'max_quantity' => 52,
                    'is_active' => '1',
                    'sort_order' => $product->sort_order,
                ],
            ],
            'variants' => [
                $variant->id => [
                    'label' => 'Top leaderboard',
                    'description' => 'Updated placement',
                    'price' => '89.50',
                    'is_active' => '1',
                    'sort_order' => 1,
                ],
            ],
        ])->assertRedirect(route('admin.advertise.products.index'));

        $this->assertSame(4900, $product->fresh()->price_cents);

        $variant->refresh();

        $this->assertSame('Top leaderboard', $variant->label);
        $this->assertSame(8950, $variant->price_cents);
    }
}
