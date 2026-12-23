<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use Tests\TestCase;

/**
 * Google tag (gtag.js / Google Tag Manager) rendered in the public layout head.
 */
class AnalyticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }
    }

    protected function getPage(string $uri)
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    public function test_default_configuration_outputs_the_tophuket_google_tag_in_the_head(): void
    {
        $this->getPage('/')
            ->assertOk()
            ->assertSeeInOrder([
                '<head>',
                'https://www.googletagmanager.com/gtm.js?id=G-71LW8B6PL1',
                "gtag('config', 'G-71LW8B6PL1');",
                '</head>',
            ], false);
    }

    public function test_content_pages_load_the_google_tag(): void
    {
        config(['analytics.enabled' => true, 'analytics.google_tag_id' => 'G-TEST123456']);

        $this->getPage('/cannabis-in-phuket/')
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtm.js?id=G-TEST123456', false)
            ->assertSee("gtag('config', 'G-TEST123456');", false);
    }

    public function test_no_google_tag_is_output_when_analytics_are_disabled(): void
    {
        config(['analytics.enabled' => false, 'analytics.google_tag_id' => 'G-TEST123456']);

        $this->getPage('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtm.js', false)
            ->assertDontSee('dataLayer', false);
    }

    public function test_no_google_tag_is_output_when_the_tag_id_is_invalid(): void
    {
        config(['analytics.enabled' => true, 'analytics.google_tag_id' => 'not-a-tag-id']);

        $this->getPage('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('dataLayer', false);
    }
}
