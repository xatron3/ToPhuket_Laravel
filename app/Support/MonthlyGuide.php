<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Collection;

/**
 * Code-defined month-by-month guide for the homepage.
 *
 * Seasonal highlights (Songkran in March and April, the rainy season from May
 * to October, the dry high season from November to February) cannot be derived
 * from the content database, so the mapping lives in code — like navigation —
 * while guide slugs are resolved to published articles at render time. Missing
 * or unpublished guides are simply left out.
 *
 * Extra highlights can be added from the admin panel (monthly-guide page) and
 * are stored in the `monthly_guide.highlights` setting. They are merged with the
 * code-defined highlights; a custom row for the same slug replaces the hint and
 * icon of the built-in one instead of duplicating it.
 */
class MonthlyGuide
{
    public const SETTING_KEY = 'monthly_guide.highlights';

    /**
     * Font Awesome solid icons offered in the admin panel for custom highlights.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        'fa-star' => 'Star',
        'fa-gift' => 'Gift',
        'fa-calendar-days' => 'Calendar',
        'fa-droplet' => 'Water / Songkran',
        'fa-cloud-showers-heavy' => 'Rain',
        'fa-sun' => 'Sun',
        'fa-umbrella-beach' => 'Beach',
        'fa-fire' => 'Fire / festival',
        'fa-music' => 'Music',
        'fa-utensils' => 'Food',
        'fa-martini-glass-citrus' => 'Nightlife',
        'fa-bed' => 'Hotels',
        'fa-camera' => 'Sightseeing',
        'fa-plane' => 'Travel',
        'fa-money-bill-wave' => 'Money',
        'fa-fish' => 'Marine life',
        'fa-person-swimming' => 'Swimming',
        'fa-landmark' => 'Culture',
        'fa-spa' => 'Spa / wellness',
        'fa-shopping-bag' => 'Shopping',
        'fa-ticket' => 'Events',
        'fa-bullhorn' => 'News',
    ];

    /**
     * Every month keyed by its calendar number, with resolved guide articles.
     *
     * @return array<int, array{
     *     number: int,
     *     name: string,
     *     short: string,
     *     season: string,
     *     season_label: string,
     *     summary: string,
     *     high: float,
     *     low: float,
     *     humidity: int,
     *     rainy_days: int,
     *     is_current: bool,
     *     weather_guide: Article|null,
     *     highlights: array<int, array{article: Article, hint: string, icon: string}>
     * }>
     */
    public static function all(): array
    {
        $definitions = self::definitions();
        $customHighlights = self::customHighlights();
        $articles = self::articles($definitions, $customHighlights);
        $currentMonth = (int) now()->month;

        $months = [];

        foreach ($definitions as $number => $definition) {
            $weatherGuide = $articles->get($definition['weather_slug']);

            /* Keyed by slug so a custom row can refine a built-in highlight. */
            $highlights = [];

            foreach ($definition['highlights'] as $highlight) {
                $article = $articles->get($highlight['slug']);

                if ($article) {
                    $highlights[$highlight['slug']] = [
                        'article' => $article,
                        'hint' => $highlight['hint'],
                        'icon' => $highlight['icon'],
                    ];
                }
            }

            foreach ($customHighlights as $custom) {
                if ($custom['month'] !== $number) {
                    continue;
                }

                $article = $articles->get($custom['slug']);

                if (! $article) {
                    continue;
                }

                $existing = $highlights[$custom['slug']] ?? null;

                $highlights[$custom['slug']] = [
                    'article' => $article,
                    'hint' => $custom['hint'] !== '' ? $custom['hint'] : ($existing['hint'] ?? ''),
                    'icon' => $custom['icon'] !== '' ? $custom['icon'] : ($existing['icon'] ?? 'fa-star'),
                ];
            }

            $months[$number] = [
                'number' => $number,
                'name' => $definition['name'],
                'short' => $definition['short'],
                'season' => $definition['season'],
                'season_label' => $definition['season_label'],
                'summary' => $definition['summary'],
                'high' => $definition['high'],
                'low' => $definition['low'],
                'humidity' => $definition['humidity'],
                'rainy_days' => $definition['rainy_days'],
                'is_current' => $number === $currentMonth,
                'weather_guide' => $weatherGuide instanceof Article ? $weatherGuide : null,
                'highlights' => array_values($highlights),
            ];
        }

        return $months;
    }

    /**
     * A single month with resolved guides, or null for a number outside 1–12.
     *
     * @return array{
     *     number: int,
     *     name: string,
     *     short: string,
     *     season: string,
     *     season_label: string,
     *     summary: string,
     *     high: float,
     *     low: float,
     *     humidity: int,
     *     rainy_days: int,
     *     is_current: bool,
     *     weather_guide: Article|null,
     *     highlights: array<int, array{article: Article, hint: string, icon: string}>
     * }|null
     */
    public static function forMonth(int $month): ?array
    {
        return self::all()[$month] ?? null;
    }

    /**
     * Admin-defined highlights stored in the settings table, normalised and
     * filtered to valid months and slugs.
     *
     * @return array<int, array{month: int, slug: string, hint: string, icon: string}>
     */
    private static function customHighlights(): array
    {
        $rows = [];

        foreach (Settings::array(self::SETTING_KEY, []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $month = (int) ($row['month'] ?? 0);
            $slug = trim((string) ($row['slug'] ?? ''));

            if ($month < 1 || $month > 12 || $slug === '') {
                continue;
            }

            $icon = (string) ($row['icon'] ?? '');

            $rows[] = [
                'month' => $month,
                'slug' => $slug,
                'hint' => trim((string) ($row['hint'] ?? '')),
                'icon' => array_key_exists($icon, self::ICONS) ? $icon : '',
            ];
        }

        return $rows;
    }

    /**
     * Published articles referenced by the month definitions and custom
     * highlights, keyed by slug.
     *
     * @param  array<int, array<string, mixed>>  $definitions
     * @param  array<int, array{month: int, slug: string, hint: string, icon: string}>  $customHighlights
     * @return Collection<string, Article>
     */
    private static function articles(array $definitions, array $customHighlights): Collection
    {
        $slugs = collect($definitions)
            ->flatMap(fn (array $definition): array => array_merge(
                [$definition['weather_slug']],
                array_column($definition['highlights'], 'slug'),
            ))
            ->merge(array_column($customHighlights, 'slug'))
            ->unique()
            ->values()
            ->all();

        return Article::query()
            ->published()
            ->whereIn('slug', $slugs)
            ->get()
            ->keyBy('slug');
    }

    /**
     * Climate averages follow the month table on the Weather Guide page so the
     * homepage snapshot matches the published guide content.
     *
     * @return array<int, array{
     *     name: string,
     *     short: string,
     *     season: string,
     *     season_label: string,
     *     summary: string,
     *     high: float,
     *     low: float,
     *     humidity: int,
     *     rainy_days: int,
     *     weather_slug: string,
     *     highlights: array<int, array{slug: string, hint: string, icon: string}>
     * }>
     */
    private static function definitions(): array
    {
        return [
            1 => [
                'name' => 'January',
                'short' => 'Jan',
                'season' => 'dry',
                'season_label' => 'Dry season · High season',
                'summary' => 'One of the best months to visit Phuket: sunny, dry and comfortably warm, with calm seas and very little rain. It is peak season, so book stays and tours early.',
                'high' => 31.4,
                'low' => 24.4,
                'humidity' => 70,
                'rainy_days' => 8,
                'weather_slug' => 'phuket-weather-guide-january',
                'highlights' => [
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Why November to April is peak season'),
                ],
            ],
            2 => [
                'name' => 'February',
                'short' => 'Feb',
                'season' => 'dry',
                'season_label' => 'Dry season · High season',
                'summary' => 'Dry, sunny and clear — arguably the most reliable weather of the year, with only a handful of rainy days. Peak-season crowds and prices continue.',
                'high' => 32.5,
                'low' => 25.3,
                'humidity' => 70,
                'rainy_days' => 3,
                'weather_slug' => 'phuket-weather-guide-february',
                'highlights' => [
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Why November to April is peak season'),
                ],
            ],
            3 => [
                'name' => 'March',
                'short' => 'Mar',
                'season' => 'hot',
                'season_label' => 'Hot season · End of high season',
                'summary' => 'Hot and sunny with plenty of blue sky and little rain. High season is winding down, so beaches are still busy while prices start to ease.',
                'high' => 33.1,
                'low' => 26.1,
                'humidity' => 73,
                'rainy_days' => 6,
                'weather_slug' => 'phuket-weather-guide-march',
                'highlights' => [
                    self::highlight('songkran-phuket-water-festival-guide', 'fa-droplet', 'Thailand’s New Year water festival, 13–15 April'),
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Weather, crowds and prices month by month'),
                ],
            ],
            4 => [
                'name' => 'April',
                'short' => 'Apr',
                'season' => 'hot',
                'season_label' => 'Hot season · Songkran month',
                'summary' => 'One of the hottest months, with plenty of sunshine and the first signs of the coming monsoon. Songkran, Thailand’s New Year water festival, takes over the island on 13–15 April.',
                'high' => 32.9,
                'low' => 26.3,
                'humidity' => 75,
                'rainy_days' => 15,
                'weather_slug' => 'phuket-weather-guide-april',
                'highlights' => [
                    self::highlight('songkran-phuket-water-festival-guide', 'fa-droplet', 'Thailand’s New Year water festival, 13–15 April'),
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Weather, crowds and prices month by month'),
                ],
            ],
            5 => [
                'name' => 'May',
                'short' => 'May',
                'season' => 'rainy',
                'season_label' => 'Rainy season begins',
                'summary' => 'The rainy season begins, though rain usually falls in short bursts with sunshine in between. Crowds thin out and hotel prices drop.',
                'high' => 31.6,
                'low' => 26.0,
                'humidity' => 81,
                'rainy_days' => 19,
                'weather_slug' => 'phuket-weather-guide-may',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            6 => [
                'name' => 'June',
                'short' => 'Jun',
                'season' => 'rainy',
                'season_label' => 'Rainy season · Green season',
                'summary' => 'Green season at its lushest: warm, humid and much quieter, with occasional heavy showers and plenty of sunny spells.',
                'high' => 31.2,
                'low' => 25.5,
                'humidity' => 80,
                'rainy_days' => 19,
                'weather_slug' => 'phuket-weather-guide-june',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            7 => [
                'name' => 'July',
                'short' => 'Jul',
                'season' => 'rainy',
                'season_label' => 'Rainy season · Southwest monsoon',
                'summary' => 'The southwest monsoon brings higher humidity, heavier showers and rougher west-coast seas, but there is still plenty of sunshine and fewer tourists.',
                'high' => 30.8,
                'low' => 25.1,
                'humidity' => 80,
                'rainy_days' => 17,
                'weather_slug' => 'phuket-weather-guide-july',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            8 => [
                'name' => 'August',
                'short' => 'Aug',
                'season' => 'rainy',
                'season_label' => 'Rainy season · Green season',
                'summary' => 'A mixed month in the rainy season: expect some wet days alongside sunny periods, with lighter crowds and good-value stays.',
                'high' => 30.8,
                'low' => 25.0,
                'humidity' => 82,
                'rainy_days' => 15,
                'weather_slug' => 'phuket-weather-guide-august',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            9 => [
                'name' => 'September',
                'short' => 'Sep',
                'season' => 'rainy',
                'season_label' => 'Rainy season · Wettest month',
                'summary' => 'Traditionally the wettest month, with the most rainy days of the year. It is also the quietest and cheapest time for many hotels.',
                'high' => 30.3,
                'low' => 24.7,
                'humidity' => 82,
                'rainy_days' => 23,
                'weather_slug' => 'phuket-weather-guide-september',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            10 => [
                'name' => 'October',
                'short' => 'Oct',
                'season' => 'rainy',
                'season_label' => 'Rainy season · Transition month',
                'summary' => 'A transition month as the rain starts to ease and the island heads into high season. Weather stays changeable, but crowds are still light.',
                'high' => 30.5,
                'low' => 24.7,
                'humidity' => 83,
                'rainy_days' => 18,
                'weather_slug' => 'phuket-weather-guide-october',
                'highlights' => [
                    self::highlight('phuket-rainy-season-guide-what-to-expect-things-to-do', 'fa-cloud-showers-heavy', 'What the southwest monsoon really means for your trip'),
                ],
            ],
            11 => [
                'name' => 'November',
                'short' => 'Nov',
                'season' => 'dry',
                'season_label' => 'Dry season begins',
                'summary' => 'The start of the dry season: less rain, calmer seas and more comfortable temperatures, without the December peak-season rush.',
                'high' => 30.6,
                'low' => 24.4,
                'humidity' => 83,
                'rainy_days' => 13,
                'weather_slug' => 'phuket-weather-guide-november',
                'highlights' => [
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Why the dry season is the best time to visit'),
                ],
            ],
            12 => [
                'name' => 'December',
                'short' => 'Dec',
                'season' => 'dry',
                'season_label' => 'Dry season · Peak season',
                'summary' => 'Dry, sunny and comfortably warm with a festive atmosphere. It is peak season, so book accommodation and tours early.',
                'high' => 30.8,
                'low' => 24.1,
                'humidity' => 80,
                'rainy_days' => 9,
                'weather_slug' => 'phuket-weather-guide-december',
                'highlights' => [
                    self::highlight('christmas-and-new-year-in-phuket', 'fa-gift', 'Events, fireworks and festive travel tips'),
                    self::highlight('best-time-to-visit-phuket', 'fa-calendar-days', 'Why the dry season is the best time to visit'),
                ],
            ],
        ];
    }

    /**
     * @return array{slug: string, hint: string, icon: string}
     */
    private static function highlight(string $slug, string $icon, string $hint): array
    {
        return ['slug' => $slug, 'hint' => $hint, 'icon' => $icon];
    }
}
