<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Smoke tests for the /blog/ hub. They are read-only and run against the
 * content database.
 */
class BlogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }
    }

    /**
     * Laravel's test client strips trailing slashes from relative URLs, so the
     * canonical trailing-slash middleware is disabled for page rendering tests.
     */
    protected function getPage(string $uri): TestResponse
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    public function test_blog_hub_renders_sections_picks_topics_and_pagination(): void
    {
        $response = $this->getPage('/blog/');

        $response->assertOk();
        $response->assertSee('Phuket Travel Guides &amp; Blog', false);
        $response->assertSee('id="blog-picks"', false);
        $response->assertSee('id="blog-topics"', false);
        $response->assertSee('id="blog-browse"', false);
        $response->assertSee('id="blog-weather"', false);
        $response->assertSee('Phuket Guides by Topic', false);
        $response->assertSee('Browse Every Phuket Guide', false);
        $response->assertSee('Phuket Weather by Month', false);
        $response->assertSee('Editor&#039;s Picks', false);
        $response->assertDontSee('Editor&amp;#039;', false);
        $response->assertSee('Our blog is where we dive deeper', false);
        $response->assertDontSee('Understanding the local laws and regulations', false);
        $response->assertDontSee('Phuket is an incredible destination', false);
        $response->assertSee('Beaches &amp; Islands', false);
        $response->assertSee('Nightlife', false);
        $response->assertSee('Where to Stay', false);
        $response->assertSee('id="blog-q"', false);
        $response->assertSee('id="blog-category"', false);
        $response->assertSee('Published guides', false);
        $response->assertSee('Page 1 of 8', false);
        $response->assertSee('page=2#blog-browse', false);
        $response->assertSee('/phuket-weather-guide-january/', false);
        $response->assertSee('/phuket-weather-guide-december/', false);
        $response->assertDontSee('loop-grid', false);
    }

    public function test_blog_topic_filter_narrows_the_archive(): void
    {
        $response = $this->getPage('/blog/?category=nightlife');

        $response->assertOk();
        $response->assertSee('Showing <strong class="text-brand-900">1–8</strong> of 8 guides', false);
        $response->assertSee('/best-clubs-on-bangla-road-patong/', false);
        $response->assertSee('/rooftop-bars-patong/', false);
        $response->assertDontSee('/best-hotels-in-phuket/', false);
        $response->assertDontSee('id="blog-picks"', false);
    }

    public function test_blog_search_with_no_matches_shows_the_empty_state(): void
    {
        $this->getPage('/blog/?q=zzzznotathing')
            ->assertOk()
            ->assertSee('No guides match those filters', false)
            ->assertSee('Reset filters', false);
    }

    public function test_blog_second_page_returns_older_guides(): void
    {
        $response = $this->getPage('/blog/?page=2');

        $response->assertOk();
        $response->assertSee('Page 2 of 8', false);
        $response->assertSee('/fine-dining-phuket/', false);
        $response->assertSee('page=3#blog-browse', false);
    }

    public function test_new_blog_topic_categories_have_archives(): void
    {
        $this->getPage('/category/nightlife/')
            ->assertOk()
            ->assertSee('Nightlife', false)
            ->assertSee('/best-clubs-on-bangla-road-patong/', false);

        $this->getPage('/category/beaches-islands/')
            ->assertOk()
            ->assertSee('Beaches &amp; Islands', false)
            ->assertSee('/best-phuket-beaches-hidden-gems/', false);

        $this->getPage('/category/where-to-stay/')
            ->assertOk()
            ->assertSee('/where-to-stay-in-phuket/', false);
    }

    public function test_blog_card_uses_the_most_specific_category_and_a_summary(): void
    {
        $post = Content::query()->where('slug', 'best-phuket-beaches-hidden-gems')->firstOrFail();
        $post->load(['terms', 'categories']);

        $this->assertSame('Beaches & Islands', $post->primaryCategoryName());
        $this->assertNotSame('', $post->summary());

        $this->getPage('/blog/?q=hidden')
            ->assertOk()
            ->assertSee('/best-phuket-beaches-hidden-gems/', false)
            ->assertSee('Beaches &amp; Islands', false);
    }
}
