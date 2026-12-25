<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Models\ContentMeta;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Redirect;
use App\Models\Term;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Smoke tests for the site. They are read-only and run against the content
 * database; the transaction rolls back the 404 log rows the missing-page
 * smoke test would otherwise leave behind.
 */
class SiteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }
    }

    public function test_content_is_seeded(): void
    {
        $this->assertSame(339, Content::query()->count());
        $this->assertSame(4170, ContentMeta::query()->count());
        $this->assertSame(719, Media::query()->count());
        $this->assertSame(103, Term::query()->count());
        $this->assertSame(1535, Faq::query()->count());
        $this->assertSame(175, Redirect::query()->count());

        $published = Content::query()->published()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all();

        $this->assertSame(21, (int) $published['page']);
        $this->assertSame(64, (int) $published['post']);
        $this->assertSame(33, (int) $published['beach']);
        $this->assertSame(51, (int) $published['activity']);
        $this->assertSame(14, (int) $published['city']);
        $this->assertSame(26, (int) $published['club']);
        $this->assertSame(60, (int) $published['hotel']);
        $this->assertSame(70, (int) $published['restaurant']);

        foreach (['post_meta', 'settings', 'elementor_templates', 'acf_fields'] as $legacyTable) {
            $this->assertFalse(Schema::hasTable($legacyTable), "Legacy table {$legacyTable} still exists");
        }
    }

    /**
     * Laravel's test client strips trailing slashes from relative URLs, so the
     * canonical trailing-slash middleware is disabled for page rendering tests
     * (it has its own dedicated test below).
     */
    protected function getPage(string $uri): TestResponse
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    public function test_homepage_renders_with_seo_metadata(): void
    {
        $response = $this->getPage('/');

        $response->assertOk();
        $response->assertSee('<title>ToPhuket - Phuket Travel Guide</title>', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('home-hero', false);
        $response->assertSee('site-header', false);
        $response->assertSee('site-footer', false);
    }

    public function test_homepage_monthly_guide_opens_on_the_current_month(): void
    {
        $this->travelTo('2026-04-15 09:00:00');

        $response = $this->getPage('/');

        $response->assertOk();
        $response->assertSee('id="phuket-by-month"', false);
        $response->assertSee('data-month-tabs', false);
        $response->assertSee('id="month-tab-4" aria-selected="true"', false);
        $response->assertSee('id="month-tab-5" aria-selected="false"', false);
        $response->assertSee('id="month-panel-4" role="tabpanel"', false);
        $response->assertSee('data-month-panel="5" hidden', false);
        $response->assertSee('April in Phuket', false);
        $response->assertSee('/phuket-weather-guide-april/', false);
        $response->assertSee('/songkran-phuket-water-festival-guide/', false);
        $response->assertSee('/phuket-weather-guide-december/', false);
        $response->assertSee('/christmas-and-new-year-in-phuket/', false);
    }

    public function test_primary_navigation_renders_code_defined_mega_menu_with_curated_guides(): void
    {
        $response = $this->getPage('/');

        $response->assertOk();
        $response->assertSee('data-mega-nav', false);
        $response->assertSee('data-mega-panel', false);
        $response->assertSee('data-mega-toggle', false);
        $response->assertSee('Editor&rsquo;s picks', false);
        $response->assertSee('/best-phuket-beaches-hidden-gems/', false);
        $response->assertSee('/where-to-stay-in-phuket/', false);
        $response->assertSee('/thai-food-in-phuket/', false);
        $response->assertSee('/rooftop-bars-patong/', false);
        $response->assertSee('/phuket-airport-arrival-guide/', false);
        $response->assertSee('/beaches/?coast=western#beaches-browse', false);
    }

    public function test_beach_page_uses_clean_html_and_keeps_url_structure(): void
    {
        $response = $this->getPage('/beaches/patong-beach/');

        $response->assertOk();
        $response->assertSee('Patong Beach', false);
        $response->assertSee('/beaches/patong-beach/', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('<h2>', false);
        $response->assertSee('<p>', false);
        $response->assertDontSee('el-container', false);
        $response->assertDontSee('elementor', false);
    }

    public function test_media_urls_and_contact_form_render(): void
    {
        $this->getPage('/beaches/')
            ->assertOk()
            ->assertSee('/storage/uploads/', false)
            ->assertDontSee('/wp-content/uploads/', false);

        $this->getPage('/contact/')
            ->assertOk()
            ->assertSee('contact-form', false)
            ->assertSee('name="email"', false);

        $response = $this->get('/wp-content/uploads/2025/03/Patong-Beach-1024x576-Full-View.jpg');
        $response->assertStatus(301);
        $this->assertStringEndsWith(
            '/storage/uploads/2025/03/Patong-Beach-1024x576-Full-View.jpg',
            (string) $response->headers->get('Location')
        );
    }

    public function test_article_has_seo_title_article_schema_and_faq_schema(): void
    {
        $response = $this->getPage('/cannabis-in-phuket/');

        $response->assertOk();
        $response->assertSee('Travel Guide (2026) - ToPhuket', false);
        $response->assertSee('"@type":"Article"', false);
        $response->assertSee('"@type":"FAQPage"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_new_adult_and_couple_guides_render_with_seo_and_faq_schema(): void
    {
        $this->getPage('/phuket-activities-for-adults/')
            ->assertOk()
            ->assertSee('Phuket Activities for Adults: 25 Fun Things to Do (2026) - ToPhuket', false)
            ->assertSee('/best-clubs-on-bangla-road-patong/', false)
            ->assertSee('What are the best activities in Phuket for adults?', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->getPage('/phuket-for-couples/')
            ->assertOk()
            ->assertSee('Phuket for Couples: Romantic Beaches, Dinners', false)
            ->assertSee('/promthep-cape-viewpoint/', false)
            ->assertSee('Is Phuket a good destination for couples?', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_new_activity_pages_render_with_seo_and_faq_schema(): void
    {
        $pages = [
            '/phuket-elephant-sanctuary/' => 'Phuket Elephant Sanctuary: Ethical Elephant Visit Guide - ToPhuket',
            '/blue-elephant-thai-cooking-class/' => 'Blue Elephant Thai Cooking Class in Phuket: What to Expect - ToPhuket',
            '/simon-cabaret-phuket/' => 'Simon Cabaret Phuket: Show Times, Tickets &amp; Tips - ToPhuket',
            '/phuket-sunset-cruise/' => 'Phuket Sunset Cruise: Promthep Cape Catamaran Guide - ToPhuket',
            '/phuket-atv-tours/' => 'ATV Tours in Phuket: Jungle &amp; Big Buddha Ride Guide - ToPhuket',
            '/john-grays-sea-canoe-phuket/' => 'John Gray&#039;s Sea Canoe Phuket: Phang Nga Bay Kayaking Guide - ToPhuket',
            '/khai-islands-half-day-tour/' => 'Khai Islands Half-Day Tour from Phuket: What to Expect - ToPhuket',
            '/baba-tastes-phuket-food-tour/' => 'Baba Tastes Phuket Food Tour: Old Town Tastings Guide - ToPhuket',
            '/siam-niramit-phuket/' => 'Siam Niramit Phuket: Show Times, Tickets &amp; Visitor Guide - ToPhuket',
        ];

        foreach ($pages as $path => $title) {
            $this->getPage($path)
                ->assertOk()
                ->assertSee($title, false)
                ->assertSee('"@type":"FAQPage"', false)
                ->assertSee('Book now', false)
                ->assertSee('/activities/', false);
        }
    }

    public function test_expanded_guides_render_and_old_alcohol_post_is_consolidated(): void
    {
        $this->getPage('/best-rooftop-bars-phuket/')
            ->assertOk()
            ->assertSee('Best Rooftop Bars &amp; Restaurants in Phuket', false)
            ->assertSee('Halo Rooftop Bar', false)
            ->assertSee('Sizzle Rooftop Restaurant', false)
            ->assertSee('The Kata Rocks Clubhouse', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->getPage('/phuket-weather-guide-june/')
            ->assertOk()
            ->assertSee('Is June a Good Time to Visit Phuket?', false)
            ->assertSee('What to Pack for Phuket in June', false)
            ->assertSee('/phuket-weather-guide-may/', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->getPage('/family-friendly-things-to-do-in-karon-beach-phuket/')
            ->assertOk()
            ->assertSee('Things to Do in Karon Beach', false)
            ->assertSee('Where to Stay in Karon Beach', false)
            ->assertSee('Karon Viewpoint', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->getPage('/thailand-alcohol-rules-2025-afternoon-ban-lifted-in-december/')
            ->assertOk()
            ->assertSee('Thailand Alcohol Rules 2026', false)
            ->assertSee('180-day', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->getPage('/thailand-new-alcohol-rules-2025/')
            ->assertOk()
            ->assertSee('rel="canonical" href="https://tophuket.com/thailand-alcohol-rules-2025-afternoon-ban-lifted-in-december/"', false)
            ->assertSee('/thailand-alcohol-rules-2025-afternoon-ban-lifted-in-december/', false);
    }

    public function test_hotel_custom_fields_are_rendered(): void
    {
        $response = $this->getPage('/hotels-phuket/royal-palace/');

        $response->assertOk();
        $response->assertSee('The Royal Paradise Hotel', false);
        $response->assertSee('Rooms &amp; Suites', false);
        $response->assertSee('Amenities &amp; Facilities', false);
        $response->assertSee('135/23, 123/15-16 Rat-U-Thit 200 Pee Road', false);
    }

    public function test_hotel_sidebar_shows_compact_nearest_beach_and_airport_facts(): void
    {
        $response = $this->getPage('/hotels-phuket/the-surin-phuket/');

        $response->assertOk();
        $response->assertSee('Pansea Beach · beachfront', false);
        $response->assertSee('25 min drive · 15 km', false);
        $response->assertSee('title="Pansea Beach — Direct beachfront access on Pansea Beach; Surin Beach is about 200 m away."', false);

        // Legacy rows stored a beach content ID; the sidebar resolves it to the beach name.
        $response = $this->getPage('/hotels-phuket/royal-palace/');

        $response->assertOk();
        $response->assertSee('Patong Beach · 9 min walk', false);
    }

    public function test_hotel_cards_resolve_legacy_nearest_beach_ids_to_names(): void
    {
        $response = $this->getPage('/hotels-phuket/');

        $response->assertOk();
        $response->assertSee('Patong Beach', false);
        $response->assertDontSee('aria-hidden="true"></i>73', false);
    }

    public function test_restaurant_guide_page_uses_custom_fields(): void
    {
        $response = $this->getPage('/best-restaurants-in-patong/');

        $response->assertOk();
        $response->assertSee('Cuisines &amp; Dining Styles', false);
        $response->assertSee('Frequently Asked Questions', false);
    }

    public function test_city_page_renders_area_guide(): void
    {
        $response = $this->getPage('/kata/');

        $response->assertOk();
        $response->assertSee('Kata at a Glance', false);
        $response->assertSee('Restaurants in Kata', false);
    }

    public function test_cities_overview_renders_area_hub(): void
    {
        $response = $this->getPage('/cities/');

        $response->assertOk();
        $response->assertSee('id="cities-browse"', false);
        $response->assertSee('Phuket Areas by Region', false);
        $response->assertSee('Compare Phuket Areas', false);
        $response->assertSee('Where to Stay Guides', false);

        $this->getPage('/cities/?region=west')
            ->assertOk()
            ->assertSee('Showing <strong class="text-brand-900">', false);

        $this->getPage('/cities/?q=zzzznotathing')
            ->assertOk()
            ->assertSee('No areas match those filters', false);
    }

    public function test_beaches_overview_renders_beach_hub(): void
    {
        $response = $this->getPage('/beaches/');

        $response->assertOk();
        $response->assertSee('id="beaches-browse"', false);
        $response->assertSee('Phuket Beaches by Coast', false);
        $response->assertSee('All Beaches in Phuket', false);
        $response->assertSee('About Phuket Beaches', false);
        $response->assertDontSee('loop-grid', false);

        $this->getPage('/beaches/?coast=western')
            ->assertOk()
            ->assertSee('Showing <strong class="text-brand-900">', false);

        $this->getPage('/beaches/?q=zzzznotathing')
            ->assertOk()
            ->assertSee('No beaches match those filters', false);
    }

    public function test_clubs_overview_renders_nightlife_hub(): void
    {
        $response = $this->getPage('/phuket-clubs-bars/');

        $response->assertOk();
        $response->assertSee('id="clubs-browse"', false);
        $response->assertSee('Phuket Nightlife by Area', false);
        $response->assertSee('All Clubs &amp; Bars in Phuket', false);
        $response->assertSee('About Phuket Nightlife', false);
        $response->assertDontSee('loop-grid', false);

        $this->getPage('/phuket-clubs-bars/?type=nightclub')
            ->assertOk()
            ->assertSee('Showing <strong class="text-brand-900">8</strong> of 26 venues', false);

        $this->getPage('/phuket-clubs-bars/?q=zzzznotathing')
            ->assertOk()
            ->assertSee('No clubs or bars match those filters', false);
    }

    public function test_legacy_urls_redirect_permanently(): void
    {
        $expect = [
            '/cities/patong/' => '/patong/',
            '/activity/parasailing/' => '/parasailing/',
            '/hotels/royal-palace/' => '/hotels-phuket/royal-palace/',
            '/hotels/' => '/hotels-phuket/',
            '/phuket-city/' => '/phuket-town/',
            '/the-complete-guide-to-cannabis-in-phuket/' => '/cannabis-in-phuket/',
        ];

        foreach ($expect as $from => $to) {
            $response = $this->get($from);
            $response->assertStatus(301);
            $this->assertSame(rtrim((string) config('app.url'), '/').$to, $response->headers->get('Location'), "Redirect for {$from}");
        }
    }

    public function test_missing_trailing_slash_redirects_to_canonical_url(): void
    {
        $response = $this->get('/beaches/patong-beach');

        $response->assertStatus(301);
        $this->assertSame(rtrim((string) config('app.url'), '/').'/beaches/patong-beach/', $response->headers->get('Location'));
    }

    public function test_sitemap_index_uses_legacy_url_names(): void
    {
        $response = $this->get('/sitemap_index.xml');

        $response->assertOk();
        $response->assertSee('beaches-sitemap.xml', false);
        $response->assertSee('hotels-sitemap.xml', false);
        $response->assertSee('post-sitemap.xml', false);
        $response->assertSee('category-sitemap.xml', false);

        $this->get('/beaches-sitemap.xml')->assertOk()->assertSee('/beaches/patong-beach/', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false);
    }

    public function test_search_and_404(): void
    {
        $this->getPage('/search?s=cannabis')->assertOk()->assertSee('Cannabis in Phuket', false);
        $this->getPage('/this-page-does-not-exist/')->assertNotFound();
    }

    public function test_search_page_groups_results_by_category(): void
    {
        $response = $this->getPage('/search?s=patong');

        $response->assertOk();
        $response->assertSee('Search results', false);
        $response->assertSee('All results', false);
        $response->assertSee('id="search-group-city"', false);
        $response->assertSee('id="search-group-hotel"', false);
        $response->assertSee('id="search-group-beach"', false);
        $response->assertSee('data-search-autocomplete', false);
        $response->assertSee('role="combobox"', false);

        $filtered = $this->getPage('/search?s=patong&type=beach');

        $filtered->assertOk();
        $filtered->assertSee('id="search-group-beach"', false);
        $filtered->assertDontSee('id="search-group-hotel"', false);
        $filtered->assertDontSee('id="search-group-restaurant"', false);
    }

    public function test_search_page_without_query_shows_popular_searches_and_categories(): void
    {
        $this->getPage('/search')
            ->assertOk()
            ->assertSee('What are you looking for?', false)
            ->assertSee('Browse by category', false)
            ->assertSee('Patong Beach', false);
    }

    public function test_home_hero_has_search_autocomplete(): void
    {
        $this->getPage('/')
            ->assertOk()
            ->assertSee('data-search-autocomplete', false)
            ->assertSee('id="hero-search-field"', false)
            ->assertSee('aria-controls="hero-search-field-suggestions"', false);
    }

    public function test_search_suggestions_endpoint_groups_matches(): void
    {
        $response = $this->getJson('/search/suggestions?q=patong');

        $response->assertOk();
        $response->assertJsonPath('query', 'patong');
        $response->assertJsonStructure([
            'query',
            'total',
            'all_url',
            'groups' => [['key', 'label', 'short', 'icon', 'total', 'url', 'items' => [['title', 'subtitle', 'url', 'image', 'icon']]]],
            'popular',
        ]);

        $groups = collect($response->json('groups'))->keyBy('key');

        $this->assertTrue($groups->has('city'));
        $this->assertTrue($groups->has('hotel'));
        $this->assertTrue($groups->has('beach'));
        $this->assertSame('Patong', $groups['city']['items'][0]['title']);
        $this->assertSame('/patong/', $groups['city']['items'][0]['url']);
        $this->assertStringContainsString('coast', $groups['beach']['items'][0]['subtitle']);
        $this->assertCount(4, $groups['hotel']['items']);
        $this->assertGreaterThan(4, $groups['hotel']['total']);
    }

    public function test_search_suggestions_endpoint_returns_popular_searches_for_empty_query(): void
    {
        $response = $this->getJson('/search/suggestions?q=');

        $response->assertOk();
        $response->assertJsonPath('query', '');
        $response->assertJsonPath('groups', []);
        $response->assertJsonPath('popular.0.label', 'Patong Beach');
    }

    public function test_search_suggestions_endpoint_handles_no_matches(): void
    {
        $response = $this->getJson('/search/suggestions?q=zzzznotathing');

        $response->assertOk();
        $response->assertJsonPath('total', 0);
        $response->assertJsonPath('groups', []);
    }
}
