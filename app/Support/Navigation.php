<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Collection;

/**
 * Code-defined site navigation with curated guide picks.
 *
 * The primary mega menu and top bar live in code — not in the database — so
 * the public navigation stays intentional and cannot be changed from the
 * admin area. Featured guide slugs are resolved to published articles at
 * render time, with missing or unpublished guides simply left out.
 */
class Navigation
{
    /**
     * Top bar links.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function topbar(): array
    {
        return [
            ['label' => 'Trip Planner', 'url' => '/trip-planner/'],
            ['label' => 'Beaches', 'url' => '/beaches/'],
            ['label' => 'Phuket Town', 'url' => '/phuket-town/'],
            ['label' => 'Karon', 'url' => '/karon/'],
            ['label' => 'Patong', 'url' => '/patong/'],
            ['label' => 'Bangla Road', 'url' => '/bangla-road-patong-beach/'],
            ['label' => 'Our Writers', 'url' => '/authors/'],
            ['label' => 'Advertise', 'url' => '/advertise/'],
        ];
    }

    /**
     * Primary mega menu items with resolved featured articles.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function primary(): array
    {
        $definitions = self::primaryDefinitions();
        $articles = self::articles(
            collect($definitions)->flatMap(fn (array $item): array => $item['featured_slugs'])->all()
        );

        return array_map(function (array $item) use ($articles): array {
            $item['featured'] = collect($item['featured_slugs'])
                ->map(fn (string $slug): ?Article => $articles->get($slug))
                ->filter()
                ->values()
                ->all();

            return $item;
        }, $definitions);
    }

    /**
     * Published articles keyed by slug, loaded in a single query.
     *
     * @param  array<int, string>  $slugs
     * @return Collection<string, Article>
     */
    protected static function articles(array $slugs): Collection
    {
        $unique = array_values(array_unique($slugs));

        if ($unique === []) {
            return collect();
        }

        return Article::query()
            ->published()
            ->with(['featuredImage', 'terms'])
            ->whereIn('slug', $unique)
            ->get()
            ->keyBy('slug');
    }

    /**
     * Curated menu structure. Link URLs point at site content, overview
     * filters and published guides; featured slugs become article cards.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function primaryDefinitions(): array
    {
        return [
            [
                'key' => 'beaches',
                'label' => 'Beaches',
                'url' => '/beaches/',
                'icon' => 'fa-umbrella-beach',
                'eyebrow' => 'Sun, sand & sea',
                'title' => 'Phuket Beaches',
                'description' => 'Find the right stretch of sand — from famous sunset strips to quiet family coves.',
                'cta_label' => 'View all beaches',
                'groups' => [
                    [
                        'title' => 'Explore by coast',
                        'links' => [
                            ['label' => 'West coast beaches', 'url' => '/beaches/?coast=western#beaches-browse', 'hint' => 'Patong, Karon, Kata & Bang Tao', 'icon' => 'fa-sun'],
                            ['label' => 'East coast beaches', 'url' => '/beaches/?coast=eastern#beaches-browse', 'hint' => 'Calm bays near Phuket Town', 'icon' => 'fa-water'],
                            ['label' => 'North coast beaches', 'url' => '/beaches/?coast=northern#beaches-browse', 'hint' => 'Long sands close to the airport', 'icon' => 'fa-umbrella'],
                            ['label' => 'South coast beaches', 'url' => '/beaches/?coast=southern#beaches-browse', 'hint' => 'Nai Harn, Rawai & sunset views', 'icon' => 'fa-anchor'],
                        ],
                    ],
                    [
                        'title' => 'Traveller favourites',
                        'links' => [
                            ['label' => 'Patong Beach', 'url' => '/beaches/patong-beach/', 'hint' => 'The island’s busiest beach, explained', 'icon' => 'fa-star'],
                            ['label' => 'Kata Beach', 'url' => '/beaches/kata-beach/', 'hint' => 'Surf, soft sand & easy cafes', 'icon' => 'fa-star'],
                            ['label' => 'Karon Beach', 'url' => '/beaches/karon-beach/', 'hint' => 'A long, calm family favourite', 'icon' => 'fa-star'],
                            ['label' => 'Nai Harn Beach', 'url' => '/beaches/nai-harn-beach/', 'hint' => 'Lagoon swims & sunset views', 'icon' => 'fa-star'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'Beaches with things to do nearby', 'url' => '/beaches/?activities=1#beaches-browse'],
                ],
                'featured_slugs' => ['best-phuket-beaches-hidden-gems', 'quiet-beaches-phuket-families'],
            ],
            [
                'key' => 'areas',
                'label' => 'Areas',
                'url' => '/cities/',
                'icon' => 'fa-location-dot',
                'eyebrow' => 'Find your base',
                'title' => 'Phuket Areas',
                'description' => 'Compare beach resorts and towns by vibe, beaches, nightlife and distance from the airport.',
                'cta_label' => 'Explore all areas',
                'groups' => [
                    [
                        'title' => 'Popular areas',
                        'links' => [
                            ['label' => 'Patong', 'url' => '/patong/', 'hint' => 'Beach days, Bangla Road & nightlife', 'icon' => 'fa-location-dot'],
                            ['label' => 'Phuket Town', 'url' => '/phuket-town/', 'hint' => 'Old Town culture, cafes & markets', 'icon' => 'fa-location-dot'],
                            ['label' => 'Karon', 'url' => '/karon/', 'hint' => 'Long beach & relaxed family days', 'icon' => 'fa-location-dot'],
                            ['label' => 'Kata', 'url' => '/kata/', 'hint' => 'Surf, cafes & easy evenings', 'icon' => 'fa-location-dot'],
                            ['label' => 'Rawai', 'url' => '/rawai/', 'hint' => 'Seafood, sunsets & island hops', 'icon' => 'fa-location-dot'],
                        ],
                    ],
                    [
                        'title' => 'Good to know',
                        'links' => [
                            ['label' => 'Is Phuket expensive?', 'url' => '/is-phuket-expensive/', 'hint' => 'What food, stays & trips really cost', 'icon' => 'fa-wallet'],
                            ['label' => 'Phuket on a budget', 'url' => '/phuket-on-a-budget/', 'hint' => 'Cheap eats, stays & transport tips', 'icon' => 'fa-piggy-bank'],
                            ['label' => 'Best time to visit', 'url' => '/best-time-to-visit-phuket/', 'hint' => 'Weather, crowds & prices by month', 'icon' => 'fa-calendar-days'],
                            ['label' => 'Public transport guide', 'url' => '/phuket-public-transport/', 'hint' => 'Buses, routes and fares', 'icon' => 'fa-bus'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'West coast', 'url' => '/cities/?region=west#cities-browse'],
                    ['label' => 'South coast', 'url' => '/cities/?region=south#cities-browse'],
                    ['label' => 'Central Phuket', 'url' => '/cities/?region=central#cities-browse'],
                    ['label' => 'North Phuket', 'url' => '/cities/?region=north#cities-browse'],
                ],
                'featured_slugs' => ['things-to-do-in-phuket-city-old-town', 'family-friendly-things-to-do-in-karon-beach-phuket'],
            ],
            [
                'key' => 'things-to-do',
                'label' => 'Things to Do',
                'url' => '/activities/',
                'icon' => 'fa-compass',
                'eyebrow' => 'Experiences & adventures',
                'title' => 'Things to Do',
                'description' => 'Island hops, night markets, viewpoints, culture and family days out across Phuket.',
                'cta_label' => 'Browse all activities',
                'groups' => [
                    [
                        'title' => 'Popular experiences',
                        'links' => [
                            ['label' => 'Phuket Night Markets', 'url' => '/phuket-night-markets/', 'hint' => 'Street food, stalls & live music', 'icon' => 'fa-store'],
                            ['label' => 'Sunset spots', 'url' => '/sunset-spots-phuket/', 'hint' => 'The best viewpoints on the island', 'icon' => 'fa-sun'],
                            ['label' => 'Island hopping tours', 'url' => '/best-island-hopping-tours-phuket/', 'hint' => 'Compare the best day trips', 'icon' => 'fa-ship'],
                            ['label' => 'Phi Phi viewpoints', 'url' => '/phi-phi-viewpoints-guide/', 'hint' => 'How to visit all three viewpoints', 'icon' => 'fa-mountain-sun'],
                            ['label' => 'Karon Temple Night Market', 'url' => '/karon-temple-night-market-food-guide/', 'hint' => 'Best street food in Phuket', 'icon' => 'fa-utensils'],
                        ],
                    ],
                    [
                        'title' => 'More inspiration',
                        'links' => [
                            ['label' => 'Top 5 attractions', 'url' => '/top-5-most-visited-attractions-in-phuket/', 'hint' => 'The island’s must-see icons', 'icon' => 'fa-camera-retro'],
                            ['label' => 'Surf House Patong', 'url' => '/surf-house-patong-phuket/', 'hint' => 'Surf, eat & party by the beach', 'icon' => 'fa-water'],
                            ['label' => 'Songkran in Phuket', 'url' => '/songkran-phuket-water-festival-guide/', 'hint' => 'Thailand’s famous water festival', 'icon' => 'fa-droplet'],
                            ['label' => 'Avoiding jet ski scams', 'url' => '/phuket-jet-ski-scam-advice/', 'hint' => 'Know the rules before you rent', 'icon' => 'fa-shield-halved'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'Bookable online', 'url' => '/activities/?booking=1#activities-browse'],
                    ['label' => 'Family-friendly', 'url' => '/activities/?family=1#activities-browse'],
                ],
                'featured_slugs' => ['things-to-do-in-phi-phi-islands', 'watching-muay-thai-in-phuket'],
            ],
            [
                'key' => 'restaurants',
                'label' => 'Restaurants',
                'url' => '/restaurants-phuket/',
                'icon' => 'fa-utensils',
                'eyebrow' => 'Eat & drink',
                'title' => 'Phuket Restaurants',
                'description' => 'From street stalls and night markets to beachfront seafood and special-occasion dining.',
                'cta_label' => 'Browse all restaurants',
                'groups' => [
                    [
                        'title' => 'Eat by area',
                        'links' => [
                            ['label' => 'Best restaurants in Patong', 'url' => '/best-restaurants-in-patong/', 'hint' => 'Beachfront, Thai & international', 'icon' => 'fa-location-dot'],
                            ['label' => 'Best restaurants in Karon', 'url' => '/best-restaurants-in-karon/', 'hint' => 'Family favourites & local spots', 'icon' => 'fa-location-dot'],
                            ['label' => 'Best restaurants in Rawai', 'url' => '/best-restaurants-in-rawai/', 'hint' => 'Seafood, brunch & sunset dinners', 'icon' => 'fa-location-dot'],
                            ['label' => 'Best restaurants in Surin', 'url' => '/best-restaurants-in-surin/', 'hint' => 'Casual lunches & fine dining', 'icon' => 'fa-location-dot'],
                        ],
                    ],
                    [
                        'title' => 'Food guides',
                        'links' => [
                            ['label' => 'Street food in Phuket', 'url' => '/street-food-phuket/', 'hint' => 'Markets, stalls & local prices', 'icon' => 'fa-bowl-food'],
                            ['label' => 'Fine dining in Phuket', 'url' => '/fine-dining-phuket/', 'hint' => 'Tasting menus & special nights', 'icon' => 'fa-champagne-glasses'],
                            ['label' => 'Vegetarian & vegan food', 'url' => '/vegetarian-vegan-food-phuket/', 'hint' => 'Plant-based spots & Thai classics', 'icon' => 'fa-leaf'],
                            ['label' => 'Food allergies in Phuket', 'url' => '/food-allergies-phuket/', 'hint' => 'How to eat safely in Thailand', 'icon' => 'fa-heart-pulse'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'Fine dining', 'url' => '/restaurants-phuket/?budget=5#restaurants-browse'],
                    ['label' => 'Budget eats', 'url' => '/restaurants-phuket/?budget=1#restaurants-browse'],
                    ['label' => 'Vegetarian-friendly', 'url' => '/restaurants-phuket/?diet=vegetarian#restaurants-browse'],
                    ['label' => 'Halal', 'url' => '/restaurants-phuket/?diet=halal#restaurants-browse'],
                ],
                'featured_slugs' => ['thai-food-in-phuket', 'seafood-phuket'],
            ],
            [
                'key' => 'hotels',
                'label' => 'Hotels',
                'url' => '/hotels-phuket/',
                'icon' => 'fa-bed',
                'eyebrow' => 'Sleep well',
                'title' => 'Phuket Hotels & Stays',
                'description' => 'Resorts, boutique stays and budget rooms — filter by area, budget and who is travelling.',
                'cta_label' => 'Browse all hotels',
                'groups' => [
                    [
                        'title' => 'Stay by traveller',
                        'links' => [
                            ['label' => 'Hotels for families', 'url' => '/hotels-phuket/?for=families#hotels-browse', 'hint' => 'Pools, kids clubs & family rooms', 'icon' => 'fa-children'],
                            ['label' => 'Hotels for couples', 'url' => '/hotels-phuket/?for=couples#hotels-browse', 'hint' => 'Romantic stays & quiet pools', 'icon' => 'fa-heart'],
                            ['label' => 'Beachfront hotels', 'url' => '/hotels-phuket/?setting=beachfront#hotels-browse', 'hint' => 'Step straight onto the sand', 'icon' => 'fa-umbrella-beach'],
                            ['label' => 'Luxury resorts', 'url' => '/hotels-phuket/?band=luxury#hotels-browse', 'hint' => 'Five-star stays & private villas', 'icon' => 'fa-crown'],
                            ['label' => 'Budget stays', 'url' => '/hotels-phuket/?band=budget#hotels-browse', 'hint' => 'Great-value rooms & guesthouses', 'icon' => 'fa-wallet'],
                        ],
                    ],
                    [
                        'title' => 'Plan your stay',
                        'links' => [
                            ['label' => 'Is Phuket expensive?', 'url' => '/is-phuket-expensive/', 'hint' => 'Real costs for food, stays & trips', 'icon' => 'fa-calculator'],
                            ['label' => 'Airport arrival guide', 'url' => '/phuket-airport-arrival-guide/', 'hint' => 'Immigration, SIMs & first steps', 'icon' => 'fa-plane-arrival'],
                            ['label' => 'Working remotely', 'url' => '/working-remotely-from-phuket/', 'hint' => 'WiFi, coworking & long stays', 'icon' => 'fa-laptop'],
                            ['label' => 'Renting a scooter', 'url' => '/renting-a-scooter-in-phuket/', 'hint' => 'Rules, safety & what to check', 'icon' => 'fa-motorcycle'],
                            ['label' => 'Money in Phuket', 'url' => '/money-in-phuket/', 'hint' => 'Cash, cards, ATMs & exchange', 'icon' => 'fa-money-bill-wave'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'Resorts', 'url' => '/hotels-phuket/?type=resort#hotels-browse'],
                    ['label' => 'Boutique', 'url' => '/hotels-phuket/?type=boutique#hotels-browse'],
                    ['label' => 'Beachside', 'url' => '/hotels-phuket/?setting=beachside#hotels-browse'],
                    ['label' => 'Adults only', 'url' => '/hotels-phuket/?for=adults_only#hotels-browse'],
                ],
                'featured_slugs' => ['where-to-stay-in-phuket', 'phuket-with-kids-family-travel-guide'],
            ],
            [
                'key' => 'nightlife',
                'label' => 'Nightlife',
                'url' => '/phuket-clubs-bars/',
                'icon' => 'fa-martini-glass-citrus',
                'eyebrow' => 'After dark',
                'title' => 'Phuket Nightlife',
                'description' => 'Beach clubs, rooftop bars, live music and big nights out — mostly around Patong and Bangla Road.',
                'cta_label' => 'Browse clubs & bars',
                'groups' => [
                    [
                        'title' => 'Nightlife guides',
                        'links' => [
                            ['label' => 'Complete guide to Bangla Road', 'url' => '/bangla-road-patong-beach/', 'hint' => 'Bars, prices & what to expect', 'icon' => 'fa-road'],
                            ['label' => 'Best beach clubs in Patong', 'url' => '/best-beach-clubs-in-patong/', 'hint' => 'Pools, sunset DJs & day beds', 'icon' => 'fa-champagne-glasses'],
                            ['label' => 'Best shisha bars in Patong', 'url' => '/best-shisha-bars-patong/', 'hint' => 'Chill lounges & late-night spots', 'icon' => 'fa-fire'],
                            ['label' => 'Best rooftop bars in Phuket', 'url' => '/best-rooftop-bars-phuket/', 'hint' => 'Sunset drinks with a view', 'icon' => 'fa-wine-glass'],
                        ],
                    ],
                    [
                        'title' => 'Find your scene',
                        'links' => [
                            ['label' => 'Nightclubs', 'url' => '/phuket-clubs-bars/?type=nightclub#clubs-browse', 'hint' => 'Late-night dance floors', 'icon' => 'fa-music'],
                            ['label' => 'Bars & pubs', 'url' => '/phuket-clubs-bars/?type=bar#clubs-browse', 'hint' => 'Casual drinks & live sport', 'icon' => 'fa-beer-mug-empty'],
                            ['label' => 'Rooftop bars', 'url' => '/phuket-clubs-bars/?type=rooftop#clubs-browse', 'hint' => 'Skyline views & cocktails', 'icon' => 'fa-building'],
                            ['label' => 'Shisha lounges', 'url' => '/phuket-clubs-bars/?type=shisha#clubs-browse', 'hint' => 'Relaxed late-night hangouts', 'icon' => 'fa-fire'],
                        ],
                    ],
                ],
                'featured_slugs' => ['rooftop-bars-patong', 'best-clubs-on-bangla-road-patong'],
            ],
            [
                'key' => 'travel-guide',
                'label' => 'Travel Guide',
                'url' => '/blog/',
                'icon' => 'fa-map-location-dot',
                'eyebrow' => 'Plan smarter',
                'title' => 'Phuket Travel Guide',
                'description' => 'Practical, up-to-date advice on arrivals, money, transport, weather and everything in between.',
                'cta_label' => 'Read all guides',
                'groups' => [
                    [
                        'title' => 'Plan your trip',
                        'links' => [
                            ['label' => 'Best time to visit', 'url' => '/best-time-to-visit-phuket/', 'hint' => 'Weather, crowds & prices by month', 'icon' => 'fa-calendar-days'],
                            ['label' => 'Phuket weather guide', 'url' => '/weather-guide/', 'hint' => 'Month-by-month weather & rainfall', 'icon' => 'fa-cloud-sun'],
                            ['label' => 'Money in Phuket', 'url' => '/money-in-phuket/', 'hint' => 'Cash, cards, ATMs & exchange', 'icon' => 'fa-money-bill-wave'],
                            ['label' => 'Is Phuket expensive?', 'url' => '/is-phuket-expensive/', 'hint' => 'What a trip really costs', 'icon' => 'fa-calculator'],
                            ['label' => 'Phuket with kids', 'url' => '/phuket-with-kids-family-travel-guide/', 'hint' => 'A practical family travel guide', 'icon' => 'fa-children'],
                        ],
                    ],
                    [
                        'title' => 'Getting around',
                        'links' => [
                            ['label' => 'Grab vs Bolt vs taxi', 'url' => '/grab-vs-bolt-vs-taxi-phuket/', 'hint' => 'Which ride-hailing app is cheapest', 'icon' => 'fa-taxi'],
                            ['label' => 'Public transport', 'url' => '/phuket-public-transport/', 'hint' => 'Buses, routes and fares', 'icon' => 'fa-bus'],
                            ['label' => 'Phuket ferry guide', 'url' => '/phuket-ferry-guide/', 'hint' => 'Routes, tickets & piers', 'icon' => 'fa-ship'],
                            ['label' => 'Renting a scooter', 'url' => '/renting-a-scooter-in-phuket/', 'hint' => 'Rules, safety & what to check', 'icon' => 'fa-motorcycle'],
                            ['label' => 'SIM cards & eSIMs', 'url' => '/best-sim-cards-and-esim-plans-in-phuket/', 'hint' => 'Stay connected from day one', 'icon' => 'fa-sim-card'],
                        ],
                    ],
                ],
                'chips' => [
                    ['label' => 'Travel Tips', 'url' => '/category/travel-tips/'],
                    ['label' => 'Weather Guides', 'url' => '/category/weather-guides/'],
                    ['label' => 'Food', 'url' => '/category/food/'],
                    ['label' => 'Activities', 'url' => '/category/activities/'],
                    ['label' => 'Laws & Regulations', 'url' => '/category/laws-regulations/'],
                ],
                'featured_slugs' => ['phuket-airport-arrival-guide', 'phuket-rainy-season-guide-what-to-expect-things-to-do'],
            ],
        ];
    }
}
