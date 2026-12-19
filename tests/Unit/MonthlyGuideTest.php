<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Support\MonthlyGuide;
use Tests\TestCase;

/**
 * Read-only tests for the homepage month-by-month guide. They run against the
 * content database.
 */
class MonthlyGuideTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Article::query()->where('slug', 'phuket-weather-guide-january')->doesntExist()) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }
    }

    public function test_every_month_links_to_its_weather_guide_with_climate_averages(): void
    {
        $months = MonthlyGuide::all();

        $this->assertCount(12, $months);

        foreach ($months as $number => $month) {
            $this->assertSame($number, $month['number']);
            $this->assertSame('phuket-weather-guide-'.strtolower($month['name']), $month['weather_guide']?->slug, "Weather guide for {$month['name']}");
            $this->assertGreaterThan($month['low'], $month['high']);
            $this->assertGreaterThan(0, $month['rainy_days']);
        }
    }

    public function test_songkran_is_highlighted_in_march_and_april(): void
    {
        foreach ([3, 4] as $month) {
            $this->assertContains('songkran-phuket-water-festival-guide', $this->highlightSlugs($month), "Songkran highlight for month {$month}");
        }

        $this->assertNotContains('songkran-phuket-water-festival-guide', $this->highlightSlugs(5));
    }

    public function test_rainy_season_guide_is_highlighted_from_may_to_october(): void
    {
        foreach (range(5, 10) as $month) {
            $this->assertContains('phuket-rainy-season-guide-what-to-expect-things-to-do', $this->highlightSlugs($month), "Rainy season highlight for month {$month}");
        }

        $this->assertNotContains('phuket-rainy-season-guide-what-to-expect-things-to-do', $this->highlightSlugs(4));
    }

    public function test_christmas_and_new_year_guide_is_highlighted_in_december(): void
    {
        $this->assertContains('christmas-and-new-year-in-phuket', $this->highlightSlugs(12));
        $this->assertNotContains('christmas-and-new-year-in-phuket', $this->highlightSlugs(11));
    }

    public function test_best_time_to_visit_guide_is_highlighted_in_the_dry_season(): void
    {
        foreach ([1, 2, 11, 12] as $month) {
            $this->assertContains('best-time-to-visit-phuket', $this->highlightSlugs($month), "Best time highlight for month {$month}");
        }
    }

    public function test_only_the_current_month_is_flagged_from_the_application_clock(): void
    {
        $this->travelTo('2026-07-01 12:00:00');

        $months = MonthlyGuide::all();

        $this->assertTrue($months[7]['is_current']);
        $this->assertCount(1, array_filter($months, fn (array $month): bool => $month['is_current']));
    }

    public function test_out_of_range_months_return_null(): void
    {
        $this->assertNull(MonthlyGuide::forMonth(0));
        $this->assertNull(MonthlyGuide::forMonth(13));
    }

    /**
     * @return array<int, string>
     */
    private function highlightSlugs(int $month): array
    {
        $monthly = MonthlyGuide::forMonth($month);

        $this->assertIsArray($monthly);

        return array_map(
            fn (array $highlight): string => $highlight['article']->slug,
            $monthly['highlights']
        );
    }
}
