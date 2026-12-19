<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Services\SearchService;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Relevance tests for the site search. They are read-only and run against the
 * seeded content database, like SiteTest.
 */
class SearchServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }
    }

    public function test_destination_query_orders_area_then_beach_then_related_groups(): void
    {
        $results = $this->search('Patong');

        $this->assertSame(['city', 'beach'], $results['groups']->take(2)->pluck('key')->all());
        $this->assertSame('Patong', $results['groups'][0]['items'][0]->title);
        $this->assertSame('Patong Beach', $results['groups'][1]['items'][0]->title);

        $hotels = $this->group($results, 'hotel');

        $this->assertNotNull($hotels);
        $this->assertStringContainsString('Patong', (string) $hotels['items'][0]->title);
        $this->assertGreaterThan(4, $hotels['total']);
    }

    public function test_plural_category_query_matches_every_item_and_puts_its_group_first(): void
    {
        $hotels = $this->search('hotels');
        $restaurants = $this->search('restaurants');

        $this->assertSame('hotel', $hotels['groups'][0]['key']);
        $this->assertSame(24, $hotels['counts']['hotel']);
        $this->assertSame('restaurant', $restaurants['groups'][0]['key']);
        $this->assertSame(70, $restaurants['counts']['restaurant']);
    }

    public function test_intent_phrase_returns_matching_content_types_first(): void
    {
        $results = $this->search('things to do');

        $this->assertSame('activity', $results['groups'][0]['key']);
        $this->assertSame(42, $results['counts']['activity']);

        $page = $this->group($results, 'page');

        $this->assertNotNull($page);
        $this->assertSame('Things to Do in Phuket', $page['items'][0]->title);
    }

    public function test_structured_meta_flags_find_items_that_never_mention_the_word(): void
    {
        $results = $this->search('halal');
        $restaurants = $this->group($results, 'restaurant');

        $this->assertNotNull($restaurants);
        $this->assertSame('Phuket Surf House', $restaurants['items'][0]->title);
        $this->assertNotNull($this->group($results, 'hotel'));
        $this->assertSame(0, $results['counts']['city']);
    }

    public function test_filler_words_do_not_exclude_relevant_restaurants(): void
    {
        $results = $this->search('best restaurants in patong');
        $restaurants = $this->group($results, 'restaurant');

        $this->assertSame('restaurant', $results['groups'][0]['key']);
        $this->assertNotNull($restaurants);
        $this->assertGreaterThanOrEqual(10, $restaurants['total']);
        $this->assertStringContainsString('Patong', (string) $restaurants['items'][0]->title);

        $pages = $this->group($results, 'page');

        $this->assertNotNull($pages);
        $this->assertSame('Best restaurants in Patong', $pages['items'][0]->title);
    }

    public function test_reversed_word_order_matches_the_entity_title(): void
    {
        $results = $this->search('beach patong');
        $beach = $this->group($results, 'beach');

        $this->assertSame('beach', $results['groups'][0]['key']);
        $this->assertNotNull($beach);
        $this->assertSame(['Patong Beach'], $beach['items']->pluck('title')->all());
    }

    public function test_suggestions_order_groups_by_relevance(): void
    {
        $suggestions = app(SearchService::class)->suggest('patong');

        $this->assertSame(['city', 'beach'], array_slice(array_column($suggestions['groups'], 'key'), 0, 2));
        $this->assertSame('Patong', $suggestions['groups'][0]['items'][0]['title']);
        $this->assertSame('Patong Beach', $suggestions['groups'][1]['items'][0]['title']);
    }

    public function test_typo_query_falls_back_to_the_closest_known_word(): void
    {
        $results = $this->search('patnog');

        $this->assertSame('patong', $results['corrected']);
        $this->assertSame('Patong', $results['groups'][0]['items'][0]->title);

        $this->withoutMiddleware(NormalizeTrailingSlash::class)
            ->getJson('/search/suggestions?q=patnog')
            ->assertOk()
            ->assertJsonPath('corrected', 'patong')
            ->assertJsonPath('groups.0.key', 'city')
            ->assertJsonPath('groups.0.items.0.title', 'Patong');
    }

    public function test_typo_query_results_page_explains_the_correction(): void
    {
        $this->withoutMiddleware(NormalizeTrailingSlash::class)
            ->get('/search?s=patnog')
            ->assertOk()
            ->assertSee('Showing results for', false)
            ->assertSee('Patong Beach', false);
    }

    public function test_unknown_query_returns_no_results(): void
    {
        $results = $this->search('zzzznotathing');

        $this->assertSame(0, $results['total']);
        $this->assertTrue($results['groups']->isEmpty());
    }

    /**
     * @return array<string, mixed>
     */
    protected function search(string $query): array
    {
        return app(SearchService::class)->results($query);
    }

    /**
     * @param  array<string, mixed>  $results
     * @return array<string, mixed>|null
     */
    protected function group(array $results, string $key): ?array
    {
        /** @var Collection<int, array<string, mixed>> $groups */
        $groups = $results['groups'];

        return $groups->firstWhere('key', $key);
    }
}
