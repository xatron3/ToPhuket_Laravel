<?php

namespace Tests\Unit;

use App\Models\Content;
use App\Models\ContentMeta;
use App\Services\MapService;
use Tests\TestCase;

class ContentMapTest extends TestCase
{
    public function test_strip_legacy_maps_removes_google_embed_block(): void
    {
        $html = '<p>Intro</p><div class="content-map" style="height:500px"><iframe src="https://www.google.com/maps?q=Patong+Beach&amp;z=14&amp;output=embed"></iframe><p class="map-link"><a href="https://www.google.com/maps/search/Patong%20Beach">View on Google Maps</a></p></div><p>Outro</p>';

        $stripped = Content::stripLegacyMaps($html);

        $this->assertStringNotContainsString('google.com/maps', $stripped);
        $this->assertStringNotContainsString('content-map', $stripped);
        $this->assertStringNotContainsString('map-link', $stripped);
        $this->assertStringContainsString('<p>Intro</p>', $stripped);
        $this->assertStringContainsString('<p>Outro</p>', $stripped);
    }

    public function test_strip_legacy_maps_leaves_regular_html_untouched(): void
    {
        $html = '<p>Hello <strong>Phuket</strong></p>';

        $this->assertSame($html, Content::stripLegacyMaps($html));
    }

    public function test_coordinates_are_parsed_and_validated(): void
    {
        $content = new Content(['title' => 'Test place']);
        $content->setRelation('meta', collect([
            new ContentMeta(['name' => 'latitude', 'value' => '7.89476']),
            new ContentMeta(['name' => 'longitude', 'value' => '98.29487']),
        ]));

        $this->assertSame(7.89476, $content->latitude());
        $this->assertSame(98.29487, $content->longitude());
        $this->assertTrue($content->hasCoordinates());
    }

    public function test_invalid_coordinates_are_ignored(): void
    {
        $content = new Content(['title' => 'Broken place']);
        $content->setRelation('meta', collect([
            new ContentMeta(['name' => 'latitude', 'value' => 'not-a-number']),
            new ContentMeta(['name' => 'longitude', 'value' => '999']),
        ]));

        $this->assertNull($content->latitude());
        $this->assertNull($content->longitude());
        $this->assertFalse($content->hasCoordinates());
    }

    public function test_missing_coordinates_return_null(): void
    {
        $content = new Content(['title' => 'No coordinates']);
        $content->setRelation('meta', collect());

        $this->assertNull($content->latitude());
        $this->assertNull($content->longitude());
        $this->assertFalse($content->hasCoordinates());
    }

    public function test_nearby_map_flags_the_current_page_as_primary(): void
    {
        $post = new Content(['id' => 0, 'type' => 'post', 'title' => 'Guide with a location']);
        $post->setRelation('meta', collect([
            new ContentMeta(['name' => 'latitude', 'value' => '7.89476']),
            new ContentMeta(['name' => 'longitude', 'value' => '98.29487']),
        ]));

        $payload = app(MapService::class)->nearby($post);

        $this->assertNotEmpty($payload['markers']);

        $primary = $payload['markers'][0];

        $this->assertTrue($primary['primary']);
        $this->assertSame('post', $primary['type']);
        $this->assertSame('Guides', $primary['typeLabel']);
        $this->assertSame('Guide with a location', $primary['title']);
        $this->assertArrayNotHasKey('url', $primary);
        $this->assertEqualsWithDelta(7.89476, $primary['lat'], 0.00001);
        $this->assertEqualsWithDelta(98.29487, $primary['lng'], 0.00001);
    }
}
