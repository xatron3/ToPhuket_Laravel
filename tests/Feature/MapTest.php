<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Services\MapService;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Map smoke tests. They are read-only and run against the content database.
 */
class MapTest extends TestCase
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

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function mapConfigs(string $html): array
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query('//*[@data-map-config]');

        $this->assertNotFalse($nodes);

        $configs = [];

        foreach ($nodes as $node) {
            $decoded = json_decode($node->getAttribute('data-map-config'), true);
            $this->assertIsArray($decoded, 'Map config should be valid JSON');
            $configs[] = $decoded;
        }

        return $configs;
    }

    public function test_homepage_renders_explorer_map_with_all_place_categories(): void
    {
        $response = $this->getPage('/');

        $response->assertOk();
        $response->assertSee('Explore Phuket on the Map', false);
        $response->assertSee('data-map', false);
        $response->assertSee('data-map-filter="beach"', false);
        $response->assertSee('data-map-filter="hotel"', false);
        $response->assertSee('data-map-filter="restaurant"', false);
        $response->assertSee('data-map-filter="activity"', false);
        $response->assertSee('data-map-filter="club"', false);
        $response->assertSee('tiles.openfreemap.org', false);
        $response->assertDontSee('google.com/maps', false);

        $configs = $this->mapConfigs($response->getContent());
        $this->assertNotEmpty($configs);

        $config = $configs[0];
        $this->assertTrue($config['filter']);
        $this->assertTrue($config['fit']);
        $this->assertGreaterThan(100, count($config['markers']));

        $types = array_unique(array_column($config['markers'], 'type'));

        foreach (['beach', 'hotel', 'restaurant', 'activity', 'club'] as $type) {
            $this->assertContains($type, $types);
        }

        $markersByUrl = [];

        foreach ($config['markers'] as $marker) {
            $this->assertIsNumeric($marker['lat']);
            $this->assertIsNumeric($marker['lng']);
            $this->assertNotEmpty($marker['title']);
            $this->assertStringStartsWith('/', $marker['url']);
            $this->assertGreaterThan(6.5, $marker['lat']);
            $this->assertLessThan(9.5, $marker['lat']);
            $this->assertGreaterThan(97.0, $marker['lng']);
            $this->assertLessThan(99.5, $marker['lng']);

            $markersByUrl[$marker['url']] = $marker;
        }

        $this->assertArrayHasKey('/beaches/patong-beach/', $markersByUrl);
        $this->assertSame('beach', $markersByUrl['/beaches/patong-beach/']['type']);
        $this->assertEqualsWithDelta(7.89476, $markersByUrl['/beaches/patong-beach/']['lat'], 0.0001);
        $this->assertEqualsWithDelta(98.29487, $markersByUrl['/beaches/patong-beach/']['lng'], 0.0001);
    }

    public function test_content_pages_render_maps_without_google_maps(): void
    {
        $pages = [
            '/beaches/patong-beach/' => ['type' => 'beach', 'zoom' => 14],
            '/hotels-phuket/royal-palace/' => ['type' => 'hotel', 'zoom' => 15],
            '/acqua-restaurant/' => ['type' => 'restaurant', 'zoom' => 16],
            '/karon-viewpoint/' => ['type' => 'activity', 'zoom' => 15],
            '/illuzion-club-phuket/' => ['type' => 'club', 'zoom' => 15],
        ];

        foreach ($pages as $url => $expected) {
            $response = $this->getPage($url);

            $response->assertOk();
            $response->assertSee('data-map', false);
            $response->assertSee('tiles.openfreemap.org', false);
            $response->assertSee('data-map-filter="all"', false);
            $response->assertSee('data-map-filter="'.$expected['type'].'"', false);
            $response->assertDontSee('google.com/maps', false);
            $response->assertDontSee('content-map', false);

            $configs = $this->mapConfigs($response->getContent());

            $this->assertCount(1, $configs, "Expected exactly one map on {$url}");

            $config = $configs[0];

            $this->assertFalse($config['fit']);
            $this->assertTrue($config['fitOnFilter']);
            $this->assertTrue($config['filter']);
            $this->assertTrue($config['openPopup']);
            $this->assertSame($expected['zoom'], $config['zoom']);

            $primary = $config['markers'][0];

            $this->assertTrue($primary['primary']);
            $this->assertSame($expected['type'], $primary['type']);
            $this->assertNotEmpty($primary['title']);
            $this->assertIsNumeric($primary['lat']);
            $this->assertIsNumeric($primary['lng']);
            $this->assertEqualsWithDelta($primary['lat'], $config['center'][0], 0.00001);
            $this->assertEqualsWithDelta($primary['lng'], $config['center'][1], 0.00001);
            $this->assertCount(1, array_filter($config['markers'], static fn (array $marker) => ! empty($marker['primary'])));
        }
    }

    public function test_map_markers_include_a_thumbnail_for_the_popup_card(): void
    {
        $service = app(MapService::class);
        $content = Content::query()->published()->where('slug', 'patong-beach')->firstOrFail();

        $marker = $service->marker($content);

        $this->assertNotNull($marker);
        $this->assertArrayHasKey('image', $marker);
        $this->assertStringStartsWith('/storage/uploads/', $marker['image']);

        $markersByUrl = [];

        foreach ($service->homepage()['markers'] as $homepageMarker) {
            $markersByUrl[$homepageMarker['url']] = $homepageMarker;
        }

        $this->assertArrayHasKey('/beaches/patong-beach/', $markersByUrl);
        $this->assertSame($marker['image'], $markersByUrl['/beaches/patong-beach/']['image']);
    }

    public function test_single_page_map_centers_on_the_place_marker(): void
    {
        $response = $this->getPage('/wat-chalong-temple/');

        $response->assertOk();
        $response->assertSee('data-map-filter="all"', false);
        $response->assertSee('data-map-filter="activity"', false);
        $response->assertSee('data-map-filter="restaurant"', false);

        $config = $this->mapConfigs($response->getContent())[0];

        $this->assertFalse($config['fit']);
        $this->assertTrue($config['fitOnFilter']);
        $this->assertSame(15, $config['zoom']);
        $this->assertTrue($config['openPopup']);
        // Wat Chalong is south of the island centre; the map must start on it.
        $this->assertEqualsWithDelta(7.84673, $config['center'][0], 0.0001);
        $this->assertEqualsWithDelta(98.336872, $config['center'][1], 0.0001);

        $primary = $config['markers'][0];

        $this->assertTrue($primary['primary']);
        $this->assertSame('activity', $primary['type']);
        $this->assertSame('Wat Chalong', $primary['title']);
        $this->assertEqualsWithDelta($config['center'][0], $primary['lat'], 0.0001);
        $this->assertEqualsWithDelta($config['center'][1], $primary['lng'], 0.0001);
        $this->assertArrayNotHasKey('url', $primary);

        // Nearby places are included so the single-page map can be filtered,
        // and they all sit within the nearby radius of the place.
        $this->assertGreaterThan(1, count($config['markers']));

        foreach (array_slice($config['markers'], 1) as $marker) {
            $this->assertLessThanOrEqual(
                MapService::NEARBY_RADIUS_KM + 0.001,
                $this->distanceKm($primary['lat'], $primary['lng'], $marker['lat'], $marker['lng'])
            );
        }
    }

    public function test_map_service_builds_filterable_nearby_payload_for_single_pages(): void
    {
        $content = Content::query()->published()->where('slug', 'wat-chalong-temple')->firstOrFail();
        $payload = app(MapService::class)->nearby($content);

        $this->assertNotEmpty($payload['markers']);
        $this->assertTrue($payload['markers'][0]['primary']);
        $this->assertSame('activity', $payload['markers'][0]['type']);
        $this->assertArrayNotHasKey('url', $payload['markers'][0]);

        $keys = array_column($payload['categories'], 'key');

        $this->assertSame(['beach', 'hotel', 'restaurant', 'activity', 'club'], array_values(array_intersect(
            array_keys(MapService::TYPES),
            $keys
        )));

        $typedMarkers = array_filter($payload['markers'], static fn (array $marker) => isset(MapService::TYPES[$marker['type']]));
        $this->assertSame(count($typedMarkers), array_sum(array_column($payload['categories'], 'count')));
    }

    protected function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * asin(min(1.0, sqrt($a)));
    }

    public function test_legacy_google_maps_embeds_are_stripped_from_guides(): void
    {
        $response = $this->getPage('/bangla-road-patong-beach/');

        $response->assertOk();
        $response->assertDontSee('google.com/maps', false);
        $response->assertDontSee('content-map', false);
        $response->assertDontSee('map-link', false);
        $response->assertSee('Bangla Road', false);
    }
}
