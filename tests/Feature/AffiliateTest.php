<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Activity;
use App\Models\Hotel;
use App\Models\User;
use App\Support\Affiliate;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Admin affiliate tool (CJ / Booking.com) and tracked links on the public
 * hotel and activity pages.
 */
class AffiliateTest extends TestCase
{
    use DatabaseTransactions;

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'affiliate-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    protected function configureAffiliate(array $overrides = []): void
    {
        Settings::set('affiliate.enabled', $overrides['enabled'] ?? '1');
        Settings::set('affiliate.publisher_id', $overrides['publisher_id'] ?? '101899632');
        Settings::set('affiliate.booking_link_id', $overrides['booking_link_id'] ?? '11891539');
        Settings::set('affiliate.click_domain', $overrides['click_domain'] ?? 'www.anrdoezrs.net');
        Settings::set('affiliate.sid_prefix', 'tophuket');
        Settings::set('affiliate.booking_aid', null);
        Settings::set('affiliate.link_template', null);
        Settings::set('affiliate.company_id', '1234567');
        Settings::set('affiliate.access_token', 'cj-test-token');
    }

    protected function getPage(string $uri)
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    public function test_admin_can_view_and_save_affiliate_settings(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.affiliate.index'))
            ->assertOk()
            ->assertSee('CJ Affiliate')
            ->assertSee('Affiliate settings')
            ->assertSee('Link builder')
            ->assertSee('CJ travel product search');

        $this->put(route('admin.affiliate.settings.update'), [
            'enabled' => '1',
            'publisher_id' => '101899632',
            'booking_link_id' => '11891539',
            'click_domain' => 'www.jdoqocy.com',
            'sid_prefix' => 'tophuket',
            'booking_aid' => '',
            'company_id' => '1234567',
            'access_token' => 'secret-token',
        ])->assertRedirect(route('admin.affiliate.index'));

        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.enabled', 'value' => '1']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.publisher_id', 'value' => '101899632']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.booking_link_id', 'value' => '11891539']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.access_token', 'value' => 'secret-token']);

        $this->assertTrue(Affiliate::enabled());
        $this->assertSame('www.jdoqocy.com', Affiliate::clickDomain());

        $this->get(route('admin.affiliate.index'))->assertOk()->assertSee('Affiliate links are live');
    }

    public function test_admin_can_import_a_cj_tracking_link_to_configure_affiliate_links(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.affiliate.import'), [
            'tracking_link' => 'https://www.jdoqocy.com/click-101942057-11891539?url=https%3A%2F%2Fwww.booking.com%2F&sid=demo',
        ])
            ->assertRedirect(route('admin.affiliate.index'))
            ->assertSessionHas('status', 'CJ link imported: PID 101942057, link ID 11891539, domain www.jdoqocy.com. Affiliate wrapping is enabled.');

        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.enabled', 'value' => '1']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.publisher_id', 'value' => '101942057']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.booking_link_id', 'value' => '11891539']);
        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.click_domain', 'value' => 'www.jdoqocy.com']);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'affiliate.link_template',
            'value' => 'https://www.jdoqocy.com/click-101942057-11891539?sid={sid}&url={url_encoded}',
        ]);

        $this->assertTrue(Affiliate::enabled());
    }

    public function test_admin_import_accepts_path_style_cj_links(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.affiliate.import'), [
            'tracking_link' => 'https://www.anrdoezrs.net/links/101942057/type/dlg/sid/demo/https://www.booking.com/hotel/th/kata.html',
        ])
            ->assertRedirect(route('admin.affiliate.index'))
            ->assertSessionHas('status', 'CJ link imported: PID 101942057, domain www.anrdoezrs.net. Affiliate wrapping is enabled.');

        $this->assertDatabaseHas('site_settings', ['key' => 'affiliate.publisher_id', 'value' => '101942057']);
        $this->assertDatabaseHas('site_settings', [
            'key' => 'affiliate.link_template',
            'value' => 'https://www.anrdoezrs.net/links/101942057/type/dlg/sid/{sid}/{url}',
        ]);

        $this->assertTrue(Affiliate::enabled());
    }

    public function test_admin_import_rejects_links_that_are_not_cj_links(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.affiliate.import'), [
            'tracking_link' => 'https://www.booking.com/hotel/th/kata.html',
        ])
            ->assertRedirect(route('admin.affiliate.index'))
            ->assertSessionHas('error');
    }

    public function test_saving_manual_settings_clears_an_imported_link_template(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();
        Settings::set('affiliate.link_template', 'https://www.jdoqocy.com/click-101899632-11891539?sid={sid}&url={url_encoded}');

        $this->put(route('admin.affiliate.settings.update'), [
            'enabled' => '1',
            'publisher_id' => '101899632',
            'booking_link_id' => '11891539',
            'click_domain' => 'www.anrdoezrs.net',
        ])->assertRedirect(route('admin.affiliate.index'));

        $this->assertDatabaseMissing('site_settings', ['key' => 'affiliate.link_template']);
    }

    public function test_link_builder_wraps_booking_urls_and_rejects_other_hosts(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();

        $this->get(route('admin.affiliate.index', [
            'action' => 'link',
            'url' => 'https://www.booking.com/hotel/th/kata-beach-resort.html',
            'sid' => 'guide-kata',
        ]))
            ->assertOk()
            ->assertSee('click-101899632-11891539', false)
            ->assertSee('tophuket-guide-kata', false)
            ->assertSee('Generated link');

        $this->get(route('admin.affiliate.index', [
            'action' => 'link',
            'url' => 'https://www.example.com/not-booking',
            'sid' => 'guide-kata',
        ]))
            ->assertOk()
            ->assertSee('Only Booking.com URLs can be wrapped');
    }

    public function test_link_builder_creates_prefilled_booking_search_links(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();

        $this->get(route('admin.affiliate.index', [
            'action' => 'search_link',
            'search_query' => 'Kata Beach',
            'checkin' => '2026-01-10',
            'checkout' => '2026-01-17',
            'adults' => '2',
            'children' => '1',
            'rooms' => '1',
            'currency' => 'THB',
            'sid' => 'home',
        ]))
            ->assertOk()
            ->assertSee('sid=tophuket-home', false)
            ->assertSee('ss%3DKata%2BBeach', false)
            ->assertSee('checkin%3D2026-01-10', false)
            ->assertSee('selected_currency%3DTHB', false);
    }

    public function test_cj_connection_test_lists_travel_feeds(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();

        Http::preventStrayRequests();
        Http::fake([
            'https://ads.api.cj.com/query' => Http::response([
                'data' => [
                    'productFeeds' => [
                        'totalCount' => 2,
                        'count' => 0,
                        'limit' => 0,
                        'resultList' => [],
                    ],
                ],
            ]),
        ]);

        $this->post(route('admin.affiliate.test'))
            ->assertRedirect(route('admin.affiliate.index'))
            ->assertSessionHas('status', 'CJ connection OK - 2 travel feed(s) found.');
    }

    public function test_admin_can_search_the_cj_travel_product_feed(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();

        Http::preventStrayRequests();
        Http::fake([
            'https://ads.api.cj.com/query' => Http::response([
                'data' => [
                    'travelExperienceProducts' => [
                        'totalCount' => 2,
                        'count' => 2,
                        'limit' => 24,
                        'resultList' => [
                            [
                                'id' => 'hotel-1',
                                'adId' => '1001',
                                'advertiserId' => '4347392',
                                'advertiserName' => 'Booking.com',
                                'title' => 'Kata Beach Resort',
                                'description' => 'Beachfront resort in Kata.',
                                'link' => 'https://www.booking.com/hotel/th/kata-beach-resort.html',
                                'imageLink' => 'https://cf.bstatic.com/image.jpg',
                                'price' => ['amount' => '3200.00', 'currency' => 'THB'],
                                'salePrice' => null,
                                'travelType' => 'hotel',
                                'destinationCity' => 'Kata Beach',
                                'destinationCountry' => 'TH',
                                'starRating' => '4',
                                'freeCancellation' => 'yes',
                                'freeBreakfast' => 'no',
                                'duration' => null,
                                'categoryName' => 'Hotels',
                                'lastUpdated' => '2026-12-19T10:00:00Z',
                                'linkCode' => ['clickUrl' => 'https://www.kqzyfj.com/click-101899632-11891539?url=hotel&cjsku=hotel-1'],
                            ],
                            [
                                'id' => 'activity-1',
                                'adId' => '1002',
                                'advertiserId' => '4347392',
                                'advertiserName' => 'Booking.com',
                                'title' => 'Phi Phi Island Day Tour',
                                'description' => 'Speedboat tour.',
                                'link' => 'https://www.booking.com/attractions/th/phi-phi.html',
                                'imageLink' => null,
                                'price' => ['amount' => '1500.00', 'currency' => 'THB'],
                                'salePrice' => null,
                                'travelType' => 'activity',
                                'destinationCity' => 'Phuket',
                                'destinationCountry' => 'TH',
                                'starRating' => null,
                                'freeCancellation' => 'yes',
                                'freeBreakfast' => null,
                                'duration' => 'Full day',
                                'categoryName' => 'Tours',
                                'lastUpdated' => '2026-12-19T10:00:00Z',
                                'linkCode' => ['clickUrl' => 'https://www.kqzyfj.com/click-101899632-11891539?url=activity&cjsku=activity-1'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->get(route('admin.affiliate.index', [
            'catalog' => '1',
            'q' => 'Kata',
            'type' => 'all',
            'currency' => 'THB',
            'joined' => '1',
        ]))
            ->assertOk()
            ->assertSee('Kata Beach Resort')
            ->assertSee('Phi Phi Island Day Tour')
            ->assertSee('Copy tracked link')
            ->assertSee('click-101899632-11891539', false);

        Http::assertSent(function ($request): bool {
            if ($request->url() !== 'https://ads.api.cj.com/query') {
                return false;
            }

            $body = $request->data();
            $variables = (array) ($body['variables'] ?? []);

            return $request->hasHeader('Authorization', 'Bearer cj-test-token')
                && str_contains((string) ($body['query'] ?? ''), 'travelExperienceProducts')
                && ($variables['keywords'] ?? null) === ['Kata']
                && ($variables['companyId'] ?? null) === '1234567'
                && ($variables['pid'] ?? null) === '101899632'
                && ($variables['partnerStatus'] ?? null) === 'JOINED'
                && ($variables['serviceableAreas'] ?? null) === ['TH'];
        });

        $this->get(route('admin.affiliate.index', [
            'catalog' => '1',
            'q' => 'Kata',
            'type' => 'hotel',
            'currency' => 'THB',
            'joined' => '1',
        ]))
            ->assertOk()
            ->assertSee('Kata Beach Resort')
            ->assertDontSee('Phi Phi Island Day Tour');
    }

    public function test_cj_api_errors_are_shown_in_the_admin(): void
    {
        $this->actingAs($this->admin());
        $this->configureAffiliate();

        Http::preventStrayRequests();
        Http::fake([
            'https://ads.api.cj.com/query' => Http::response([
                'errors' => [['message' => 'Unauthorized']],
            ]),
        ]);

        $this->get(route('admin.affiliate.index', ['catalog' => '1', 'q' => 'Phuket']))
            ->assertOk()
            ->assertSee('CJ API error: Unauthorized');
    }

    public function test_hotel_page_uses_a_tracked_link_and_affiliate_disclosure(): void
    {
        $this->configureAffiliate();

        $hotel = Hotel::query()->create([
            'title' => 'Affiliate Test Hotel',
            'slug' => 'affiliate-test-hotel',
            'status' => 'publish',
            'excerpt' => 'A test hotel.',
        ]);

        $hotel->meta()->create([
            'name' => 'hotel_booking_url',
            'value' => 'https://www.booking.com/hotel/th/affiliate-test-hotel.html',
        ]);

        $this->getPage('/hotels-phuket/affiliate-test-hotel/')
            ->assertOk()
            ->assertSee(
                'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-hotel-affiliate-test-hotel&amp;url=',
                false
            )
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee('We may earn a commission');
    }

    public function test_hotel_page_falls_back_to_a_tracked_booking_search(): void
    {
        $this->configureAffiliate();

        $hotel = Hotel::query()->create([
            'title' => 'Affiliate Fallback Hotel',
            'slug' => 'affiliate-fallback-hotel',
            'status' => 'publish',
        ]);

        $hotel->meta()->create(['name' => 'hotel_website_url', 'value' => 'https://www.example-hotel.com/']);

        $this->getPage('/hotels-phuket/affiliate-fallback-hotel/')
            ->assertOk()
            ->assertSee(
                'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-hotel-affiliate-fallback-hotel&amp;url=',
                false
            )
            ->assertSee('searchresults.html%3Fss%3DAffiliate%2BFallback%2BHotel', false);
    }

    public function test_hotel_with_its_own_booking_engine_gets_a_tracked_booking_search_and_keeps_its_website(): void
    {
        $this->configureAffiliate();

        $hotel = Hotel::query()->create([
            'title' => 'Direct Booking Hotel',
            'slug' => 'direct-booking-hotel',
            'status' => 'publish',
        ]);

        $hotel->meta()->create(['name' => 'hotel_booking_url', 'value' => 'https://www.directbookinghotel.com/book']);
        $hotel->meta()->create(['name' => 'hotel_website_url', 'value' => 'https://www.directbookinghotel.com/']);

        $this->getPage('/hotels-phuket/direct-booking-hotel/')
            ->assertOk()
            ->assertSee(
                'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-hotel-direct-booking-hotel&amp;url=',
                false
            )
            ->assertSee('searchresults.html%3Fss%3DDirect%2BBooking%2BHotel', false)
            ->assertSee('https://www.directbookinghotel.com/', false)
            ->assertSee('rel="sponsored nofollow noopener"', false);
    }

    public function test_activity_page_tracks_booking_com_links_only(): void
    {
        $this->configureAffiliate();

        $activity = Activity::query()->create([
            'title' => 'Affiliate Test Activity',
            'slug' => 'affiliate-test-activity',
            'status' => 'publish',
        ]);

        $activity->meta()->create([
            'name' => 'booking_link',
            'value' => 'https://www.booking.com/attractions/th/affiliate-test-activity.html',
        ]);

        $this->getPage('/affiliate-test-activity/')
            ->assertOk()
            ->assertSee(
                'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-activity-affiliate-test-activity&amp;url=',
                false
            )
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertSee('We may earn a commission');

        $activity->meta()->where('name', 'booking_link')->update([
            'value' => 'https://www.getyourguide.com/phuket-l32589/tour-t123/',
        ]);

        $this->getPage('/affiliate-test-activity/')
            ->assertOk()
            ->assertSee('https://www.getyourguide.com/phuket-l32589/tour-t123/', false)
            ->assertDontSee('click-101899632-11891539', false)
            ->assertDontSee('We may earn a commission');
    }

    public function test_disabled_affiliate_links_are_rendered_untracked(): void
    {
        $this->configureAffiliate(['enabled' => '0']);

        $hotel = Hotel::query()->create([
            'title' => 'Plain Link Hotel',
            'slug' => 'plain-link-hotel',
            'status' => 'publish',
        ]);

        $hotel->meta()->create([
            'name' => 'hotel_booking_url',
            'value' => 'https://www.booking.com/hotel/th/plain-link-hotel.html',
        ]);

        $this->getPage('/hotels-phuket/plain-link-hotel/')
            ->assertOk()
            ->assertSee('https://www.booking.com/hotel/th/plain-link-hotel.html', false)
            ->assertDontSee('click-101899632-11891539', false)
            ->assertDontSee('We may earn a commission');
    }
}
