<?php

namespace Tests\Unit;

use App\Models\AdProduct;
use App\Models\AdProductVariant;
use App\Services\Advertise\AdvertiseService;
use App\Services\Advertise\StripeClient;
use App\Support\Advertise;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdvertisePricingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Use the config default (30%) so a stored admin override never leaks
        // into the pricing assertions.
        Settings::set('advertise.discount_percent', null);
    }

    protected function service(): AdvertiseService
    {
        return new AdvertiseService(new StripeClient);
    }

    public function test_site_wide_discount_and_automatic_volume_discounts_stack(): void
    {
        $product = new AdProduct([
            'key' => 'promoted_hotel',
            'unit' => 'month',
            'price_cents' => 14900,
            'min_quantity' => 1,
            'max_quantity' => 12,
        ]);

        $quarterly = $this->service()->price($product, null, 3);

        $this->assertSame(14900, $quarterly['unit_price_cents']);
        $this->assertSame(44700, $quarterly['subtotal_cents']);
        $this->assertSame(30, $quarterly['sale_discount_percent']);
        $this->assertSame(13410, $quarterly['sale_discount_cents']);
        $this->assertSame(10, $quarterly['volume_discount_percent']);
        $this->assertSame(4470, $quarterly['volume_discount_cents']);
        $this->assertSame(40, $quarterly['discount_percent']);
        $this->assertSame(17880, $quarterly['discount_cents']);
        $this->assertSame(26820, $quarterly['total_cents']);

        $annual = $this->service()->price($product, null, 12);

        $this->assertSame(178800, $annual['subtotal_cents']);
        $this->assertSame(30, $annual['sale_discount_percent']);
        $this->assertSame(53640, $annual['sale_discount_cents']);
        $this->assertSame(20, $annual['volume_discount_percent']);
        $this->assertSame(35760, $annual['volume_discount_cents']);
        $this->assertSame(50, $annual['discount_percent']);
        $this->assertSame(89400, $annual['discount_cents']);
        $this->assertSame(89400, $annual['total_cents']);
    }

    public function test_variant_price_is_used_for_banner_placements(): void
    {
        $product = new AdProduct([
            'key' => 'banner_ads',
            'unit' => 'week',
            'price_cents' => 4500,
            'min_quantity' => 1,
            'max_quantity' => 52,
        ]);
        $variant = new AdProductVariant([
            'key' => 'header',
            'label' => 'Header leaderboard',
            'price_cents' => 7500,
        ]);

        $pricing = $this->service()->price($product, $variant, 4);

        $this->assertSame(7500, $pricing['unit_price_cents']);
        $this->assertSame(30000, $pricing['subtotal_cents']);
        $this->assertSame(30, $pricing['sale_discount_percent']);
        $this->assertSame(9000, $pricing['sale_discount_cents']);
        $this->assertSame(10, $pricing['volume_discount_percent']);
        $this->assertSame(3000, $pricing['volume_discount_cents']);
        $this->assertSame(40, $pricing['discount_percent']);
        $this->assertSame(12000, $pricing['discount_cents']);
        $this->assertSame(18000, $pricing['total_cents']);
    }

    public function test_one_time_products_get_the_site_wide_discount_only(): void
    {
        $product = new AdProduct([
            'key' => 'backlink',
            'unit' => 'one_time',
            'price_cents' => 19900,
            'min_quantity' => 1,
            'max_quantity' => 1,
        ]);

        $pricing = $this->service()->price($product, null, 1);

        $this->assertSame(30, $pricing['sale_discount_percent']);
        $this->assertSame(5970, $pricing['sale_discount_cents']);
        $this->assertSame(0, $pricing['volume_discount_percent']);
        $this->assertSame(0, $pricing['volume_discount_cents']);
        $this->assertSame(30, $pricing['discount_percent']);
        $this->assertSame(5970, $pricing['discount_cents']);
        $this->assertSame(13930, $pricing['total_cents']);

        $this->assertSame('$199', Advertise::money(19900));
        $this->assertSame('$199.00', Advertise::moneyExact(19900));
        $this->assertSame('$149.50', Advertise::money(14950));
        $this->assertSame('$139.30', Advertise::money(Advertise::salePrice(19900)));
        $this->assertSame(0, Advertise::discountPercent('month', 2));
        $this->assertSame(10, Advertise::discountPercent('month', 3));
        $this->assertSame(15, Advertise::discountPercent('month', 6));
        $this->assertSame(20, Advertise::discountPercent('month', 12));
    }

    public function test_the_site_wide_discount_can_be_changed_or_switched_off(): void
    {
        Settings::set('advertise.discount_percent', '50');

        $this->assertSame(50, Advertise::globalDiscountPercent());
        $this->assertSame('$74.50', Advertise::money(Advertise::salePrice(14900)));

        Settings::set('advertise.discount_percent', '0');

        $this->assertSame(0, Advertise::globalDiscountPercent());
        $this->assertSame(14900, Advertise::salePrice(14900));
    }

    public function test_stripe_secret_and_restricted_keys_are_accepted_and_webhook_secret_is_validated(): void
    {
        config(['services.stripe.secret' => 'sk_live_example']);
        $this->assertTrue(Advertise::stripeConfigured());

        config(['services.stripe.secret' => 'rk_live_example']);
        $this->assertTrue(Advertise::stripeConfigured());
        $this->assertTrue($this->service()->stripe()->configured());

        config(['services.stripe.secret' => 'pk_live_example']);
        $this->assertFalse(Advertise::stripeConfigured());

        config(['services.stripe.secret' => '']);
        $this->assertFalse(Advertise::stripeConfigured());

        config(['services.stripe.webhook_secret' => 'whsec_...']);
        $this->assertFalse(Advertise::webhookConfigured());

        config(['services.stripe.webhook_secret' => 'whsec_1234567890abcdef1234567890abcdef']);
        $this->assertTrue(Advertise::webhookConfigured());
        $this->assertTrue($this->service()->stripe()->webhookConfigured());
    }
}
