<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Models\User;
use App\Support\Ads;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Google AdSense integration: admin settings, /ads.txt, the AdSense script and
 * the ad slots rendered across the public page types.
 */
class AdsenseTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }

        $this->clearAdsense();
    }

    protected function tearDown(): void
    {
        $this->clearAdsense();

        parent::tearDown();
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'adsense-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /**
     * @param  array{client?: string, slots?: array<string, string>}  $overrides
     */
    protected function configureAdsense(array $overrides = []): void
    {
        Settings::set('adsense.enabled', '1');
        Settings::set('adsense.client', $overrides['client'] ?? 'ca-pub-1234567890123456');

        foreach (array_keys(Ads::PLACEMENTS) as $placement) {
            $slot = $overrides['slots'][$placement] ?? (string) (1000000000 + array_search($placement, array_keys(Ads::PLACEMENTS), true));

            Settings::set('adsense.slots.'.$placement, $slot);
        }
    }

    protected function clearAdsense(): void
    {
        Settings::set('adsense.enabled', null);
        Settings::set('adsense.client', null);

        foreach (array_keys(Ads::PLACEMENTS) as $placement) {
            Settings::set('adsense.slots.'.$placement, null);
        }
    }

    protected function getPage(string $uri)
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    public function test_no_ads_are_output_until_a_publisher_id_is_configured(): void
    {
        $this->assertFalse(Ads::enabled());

        $this->getPage('/')
            ->assertOk()
            ->assertDontSee('adsbygoogle', false)
            ->assertDontSee('data-ad-wrapper', false);

        $this->getPage('/cannabis-in-phuket/')
            ->assertOk()
            ->assertDontSee('adsbygoogle', false);

        $this->get('/ads.txt')->assertNotFound();
    }

    public function test_pages_load_the_adsense_script_and_render_labelled_slots(): void
    {
        $this->configureAdsense([
            'slots' => [
                'in_article' => '1111111111',
                'article_end' => '2222222222',
                'sidebar' => '3333333333',
                'in_feed' => '4444444444',
                'footer' => '5555555555',
            ],
        ]);

        $home = $this->getPage('/');

        $home->assertOk()
            ->assertSee('pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890123456', false)
            ->assertSee('name="google-adsense-account" content="ca-pub-1234567890123456"', false)
            ->assertSee('data-ad-client="ca-pub-1234567890123456"', false)
            ->assertSee('data-ad-slot="4444444444"', false)
            ->assertSee('data-ad-slot="5555555555"', false)
            ->assertSee('data-full-width-responsive="true"', false)
            ->assertSee('aria-label="Advertisement"', false)
            ->assertSee('>Advertisement<', false);

        $post = $this->getPage('/cannabis-in-phuket/');

        $post->assertOk()
            ->assertSee('data-ad-slot="1111111111"', false)
            ->assertSee('data-ad-slot="2222222222"', false)
            ->assertSee('data-ad-slot="3333333333"', false)
            ->assertSee('data-ad-slot="5555555555"', false)
            ->assertSeeInOrder(['data-entry-body', 'data-ad-slot="1111111111"', 'data-ad-slot="2222222222"', 'Frequently Asked Questions']);
    }

    public function test_overview_hubs_render_in_feed_sidebar_and_footer_slots(): void
    {
        $this->configureAdsense([
            'slots' => [
                'in_article' => '1111111111',
                'article_end' => '2222222222',
                'sidebar' => '3333333333',
                'in_feed' => '4444444444',
                'footer' => '5555555555',
            ],
        ]);

        $this->getPage('/hotels-phuket/')
            ->assertOk()
            ->assertSee('data-ad-slot="4444444444"', false)
            ->assertSee('data-ad-slot="3333333333"', false)
            ->assertSee('data-ad-slot="5555555555"', false);
    }

    public function test_disabling_adsense_hides_configured_units(): void
    {
        $this->configureAdsense();
        Settings::set('adsense.enabled', '0');

        $this->assertFalse(Ads::enabled());

        $this->getPage('/')
            ->assertOk()
            ->assertDontSee('adsbygoogle', false)
            ->assertDontSee('data-ad-wrapper', false);
    }

    public function test_ads_txt_lists_the_configured_publisher(): void
    {
        $this->configureAdsense();

        $this->get('/ads.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0', false);
    }

    public function test_admin_can_save_adsense_settings(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('AdSense')
            ->assertSee('Publisher ID');

        $this->put(route('admin.settings.update'), [
            'name' => 'ToPhuket',
            'tagline' => 'Phuket Travel Guide',
            'adsense_enabled' => '1',
            'adsense_client' => 'pub-1234567890123456',
            'adsense_slots' => [
                'in_article' => '1111111111',
                'article_end' => '',
                'sidebar' => '3333333333',
                'in_feed' => '',
                'footer' => '5555555555',
            ],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('site_settings', ['key' => 'adsense.enabled', 'value' => '1']);
        $this->assertDatabaseHas('site_settings', ['key' => 'adsense.client', 'value' => 'pub-1234567890123456']);
        $this->assertDatabaseHas('site_settings', ['key' => 'adsense.slots.in_article', 'value' => '1111111111']);
        $this->assertDatabaseHas('site_settings', ['key' => 'adsense.slots.sidebar', 'value' => '3333333333']);
        $this->assertDatabaseMissing('site_settings', ['key' => 'adsense.slots.article_end']);
        $this->assertDatabaseMissing('site_settings', ['key' => 'adsense.slots.in_feed']);

        $this->assertTrue(Ads::enabled());
        $this->assertSame('ca-pub-1234567890123456', Ads::client());
        $this->assertTrue(Ads::has('in_article'));
        $this->assertFalse(Ads::has('article_end'));
    }

    public function test_admin_settings_reject_invalid_adsense_values(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.settings.update'), [
            'name' => 'ToPhuket',
            'adsense_client' => 'not-a-publisher-id',
            'adsense_slots' => [
                'in_article' => 'not-a-slot',
            ],
        ])->assertSessionHasErrors(['adsense_client', 'adsense_slots.in_article']);
    }
}
