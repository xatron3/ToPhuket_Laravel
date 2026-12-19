<?php

namespace Tests\Unit;

use App\Support\Ads;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdsInjectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Settings::set('adsense.enabled', '1');
        Settings::set('adsense.client', 'ca-pub-1234567890123456');
        Settings::set('adsense.slots.in_article', '1111111111');
        Settings::set('adsense.slots.sidebar', null);
    }

    protected function tearDown(): void
    {
        Settings::set('adsense.enabled', null);
        Settings::set('adsense.client', null);
        Settings::set('adsense.slots.in_article', null);
        Settings::set('adsense.slots.sidebar', null);

        parent::tearDown();
    }

    public function test_client_accepts_bare_and_prefixed_publisher_ids_and_rejects_invalid_ones(): void
    {
        $this->assertSame('ca-pub-1234567890123456', Ads::client());

        Settings::set('adsense.client', 'pub-1234567890123456');
        $this->assertSame('ca-pub-1234567890123456', Ads::client());
        $this->assertTrue(Ads::enabled());

        Settings::set('adsense.client', 'pub-123');
        $this->assertSame('', Ads::client());
        $this->assertFalse(Ads::enabled());
        $this->assertFalse(Ads::has('in_article'));
    }

    public function test_in_article_ads_are_inserted_after_top_level_paragraphs_only(): void
    {
        $html = '<p>One</p><p>Two</p><p>Three</p><p>Four</p><h2>Heading</h2><p>Five</p>';
        $result = Ads::injectIntoContent($html);

        $this->assertSame(1, substr_count($result, 'data-ad-slot="1111111111"'));

        $thirdParagraphEnd = strpos($result, '<p>Three</p>') + strlen('<p>Three</p>');
        $fourthParagraphStart = strpos($result, '<p>Four</p>');
        $adPosition = strpos($result, 'data-ad-slot="1111111111"');

        $this->assertGreaterThan($thirdParagraphEnd, $adPosition);
        $this->assertLessThan($fourthParagraphStart, $adPosition);
    }

    public function test_in_article_ads_stop_at_the_configured_maximum(): void
    {
        $html = implode('', array_map(fn (int $i) => "<p>Paragraph {$i}</p>", range(1, 14)));

        $result = Ads::injectIntoContent($html);

        $this->assertSame(2, substr_count($result, 'data-ad-slot="1111111111"'));
    }

    public function test_ads_are_not_inserted_inside_lists_tables_or_quotes(): void
    {
        $list = '<ul><li><p>One</p></li><li><p>Two</p></li><li><p>Three</p></li><li><p>Four</p></li></ul>';
        $this->assertSame($list, Ads::injectIntoContent($list));

        $table = '<table><tr><td><p>One</p></td></tr><tr><td><p>Two</p></td></tr><tr><td><p>Three</p></td></tr></table>';
        $this->assertSame($table, Ads::injectIntoContent($table));

        $quote = '<blockquote><p>One</p><p>Two</p><p>Three</p><p>Four</p></blockquote>';
        $this->assertSame($quote, Ads::injectIntoContent($quote));
    }

    public function test_nothing_is_injected_when_the_placement_has_no_slot(): void
    {
        $html = '<p>One</p><p>Two</p><p>Three</p><p>Four</p>';

        $this->assertFalse(Ads::has('sidebar'));
        $this->assertSame($html, Ads::injectIntoContent($html, 'sidebar'));
        $this->assertSame($html, Ads::injectIntoContent($html, 'not_a_placement'));
    }

    public function test_short_content_is_left_unchanged(): void
    {
        $html = '<p>One</p><p>Two</p>';

        $this->assertSame($html, Ads::injectIntoContent($html));
    }
}
