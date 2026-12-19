<?php

namespace Tests\Feature;

use App\Models\Content;
use Tests\TestCase;

/**
 * Smoke tests for the read-only content bridge endpoints Spacestation pulls
 * from. They run against the content database without modifying it.
 */
class ContentBridgeTest extends TestCase
{
    private const TOKEN = 'test-bridge-token';

    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }

        config(['content_bridge.token' => self::TOKEN]);
    }

    public function test_inventory_requires_the_configured_bridge_token(): void
    {
        $this->getJson('/api/bridge/inventory')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid bridge token.');

        $this->withToken('wrong-token')
            ->getJson('/api/bridge/inventory')
            ->assertUnauthorized();

        config(['content_bridge.token' => null]);

        $this->getJson('/api/bridge/inventory')
            ->assertStatus(503)
            ->assertJsonPath('message', 'The content bridge is not configured.');
    }

    public function test_inventory_returns_site_taxonomies_and_content_items(): void
    {
        $response = $this->withToken(self::TOKEN)->getJson('/api/bridge/inventory');

        $response->assertOk()
            ->assertJsonPath('site.name', 'ToPhuket')
            ->assertJsonPath('totals.items', 285)
            ->assertJsonPath('totals.matched', 285)
            ->assertJsonStructure([
                'site' => ['name', 'tagline', 'url', 'homePageId', 'urlBases', 'typeLabels'],
                'generatedAt',
                'revision',
                'totals' => ['items', 'matched', 'byType', 'byStatus'],
                'terms' => [['id', 'taxonomy', 'name', 'slug', 'path', 'url']],
                'items' => [[
                    'id', 'type', 'typeLabel', 'status', 'title', 'slug', 'path', 'url', 'excerpt',
                    'seoTitle', 'seoDescription', 'effectiveTitle', 'effectiveDescription', 'canonicalUrl',
                    'noindex', 'nofollow', 'wordCount', 'readingTime', 'headings',
                    'links' => ['internal', 'external'],
                    'categories', 'tags', 'locationTypes', 'barTypes', 'cities',
                    'locationType', 'coast', 'budget', 'featuredImage', 'faqCount',
                    'publishedAt', 'modifiedAt', 'updatedAt',
                ]],
            ]);

        $items = collect($response->json('items'));
        $post = $items->firstWhere('slug', 'bangla-road-patong-beach');

        $this->assertNotNull($post);
        $this->assertSame('post', $post['type']);
        $this->assertSame('Guides', $post['typeLabel']);
        $this->assertSame('/bangla-road-patong-beach/', $post['path']);
        $this->assertStringEndsWith('/bangla-road-patong-beach/', $post['url']);
        $this->assertSame('Complete Guide to Bangla Road Patong – Best Bars, Prices & Nightlife', $post['title']);
        $this->assertNotEmpty($post['seoDescription']);
        $this->assertSame($post['title'].' - ToPhuket', $post['effectiveTitle']);
        $this->assertGreaterThan(100, $post['wordCount']);
        $this->assertContains('guides', array_column($post['categories'], 'slug'));
        $this->assertNotEmpty($post['headings']);
        $this->assertSame(2, $post['headings'][0]['level']);
        $this->assertContains('/patong/', array_column($post['links']['internal'], 'path'));
        $this->assertArrayNotHasKey('content', $post);

        $terms = collect($response->json('terms'));
        $this->assertTrue($terms->contains(
            fn (array $term) => $term['taxonomy'] === 'category'
                && $term['slug'] === 'guides'
                && $term['path'] === '/category/guides/'
        ));
    }

    public function test_inventory_filters_by_type_and_status(): void
    {
        $posts = $this->withToken(self::TOKEN)->getJson('/api/bridge/inventory?type=post');

        $posts->assertOk()->assertJsonPath('totals.matched', 62);
        $this->assertTrue(collect($posts->json('items'))->every(
            fn (array $item) => $item['type'] === 'post'
        ));

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/inventory?type=post,beach')
            ->assertOk()
            ->assertJsonPath('totals.matched', 95);

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/inventory?status=draft')
            ->assertOk()
            ->assertJsonPath('totals.matched', 0)
            ->assertJsonPath('items', []);

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/inventory?status=all')
            ->assertOk()
            ->assertJsonPath('totals.matched', 285);

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/inventory?type=nope')
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/inventory?status=archived')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_show_returns_full_content_with_headings_links_and_faqs(): void
    {
        $content = Content::query()->published()->where('slug', 'bangla-road-patong-beach')->firstOrFail();

        $response = $this->withToken(self::TOKEN)->getJson('/api/bridge/content/'.$content->id);

        $response->assertOk()
            ->assertJsonPath('id', $content->id)
            ->assertJsonPath('slug', 'bangla-road-patong-beach')
            ->assertJsonStructure(['content', 'text', 'faqs', 'meta', 'author', 'headings', 'links']);

        $this->assertStringContainsString('<h2>Where Is Bangla Road?</h2>', $response->json('content'));
        $this->assertStringContainsString('<a href="/patong/">Patong</a>', $response->json('content'));
        $this->assertContains('/patong/', array_column($response->json('links.internal'), 'path'));

        $withFaqs = Content::query()->published()->has('faqs')->firstOrFail();

        $faqResponse = $this->withToken(self::TOKEN)->getJson('/api/bridge/content/'.$withFaqs->id);

        $faqResponse->assertOk();
        $this->assertGreaterThan(0, $faqResponse->json('faqCount'));
        $this->assertNotEmpty($faqResponse->json('faqs'));
        $this->assertArrayHasKey('question', $faqResponse->json('faqs.0'));
        $this->assertArrayHasKey('answer', $faqResponse->json('faqs.0'));

        $this->withToken(self::TOKEN)
            ->getJson('/api/bridge/content/99999999')
            ->assertNotFound();

        $this->flushHeaders()
            ->getJson('/api/bridge/content/'.$content->id)
            ->assertUnauthorized();
    }
}
