<?php

namespace App\Services\Admin;

use App\Models\Content;
use App\Models\Hotel;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Defines the admin form fields (custom fields stored in `content_meta`) for
 * every content type. Field types are rendered by
 * `resources/views/admin/partials/field.blade.php` and normalised by
 * `ContentWriter`.
 */
class ContentSchema
{
    /**
     * Blade views that pages can be rendered with.
     *
     * @var array<string, string>
     */
    public const PAGE_VIEWS = [
        '' => 'Default page template',
        'pages.home' => 'Homepage (pages.home)',
        'pages.hotels-overview' => 'Hotels overview (pages.hotels-overview)',
        'pages.restaurants-overview' => 'Restaurants overview (pages.restaurants-overview)',
        'pages.activities-overview' => 'Activities overview (pages.activities-overview)',
        'pages.beaches-overview' => 'Beaches overview (pages.beaches-overview)',
        'pages.clubs-overview' => 'Clubs & bars overview (pages.clubs-overview)',
        'pages.cities-overview' => 'Cities overview (pages.cities-overview)',
        'pages.blog' => 'Blog overview (pages.blog)',
        'pages.restaurant-guide' => 'Restaurant guide (pages.restaurant-guide)',
    ];

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    public static function sectionsFor(Content $content): array
    {
        return match ($content->type) {
            'post' => self::postSections(),
            'beach' => self::beachSections(),
            'activity' => self::activitySections(),
            'city' => self::citySections(),
            'club' => self::clubSections(),
            'hotel' => self::hotelSections(),
            'restaurant' => self::restaurantSections(),
            'page' => self::pageSections(),
            default => [],
        };
    }

    /**
     * Flat map of field definitions keyed by meta name.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fieldsFor(Content $content): array
    {
        $fields = [];

        foreach (self::sectionsFor($content) as $section) {
            foreach ($section['fields'] as $field) {
                $fields[$field['name']] = $field;
            }
        }

        return $fields;
    }

    /**
     * Taxonomies offered on the content form for a given type.
     *
     * @return array<int, string>
     */
    public static function taxonomiesFor(string $type): array
    {
        return match ($type) {
            'post' => ['category', 'post_tag'],
            'activity', 'restaurant' => ['location-type'],
            'club' => ['location-type', 'bar_type'],
            default => [],
        };
    }

    /**
     * Options for relation pickers.
     *
     * @return array<int, string>
     */
    public static function relationOptions(string $relation): array
    {
        if ($relation === 'user') {
            return User::query()->orderBy('name')->pluck('name', 'id')->all();
        }

        $query = $relation === 'city'
            ? Content::query()->where('type', 'city')
            : Content::query()->where('type', $relation);

        return $query->orderBy('title')->get(['id', 'title', 'status'])
            ->mapWithKeys(fn (Content $item) => [
                $item->id => trim((string) $item->title).($item->status === 'publish' ? '' : ' (draft)'),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function field(string $type, string $name, string $label, array $extra = []): array
    {
        return array_merge(['name' => $name, 'label' => $label, 'type' => $type], $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private static function text(string $name, string $label, array $extra = []): array
    {
        return self::field('text', $name, $label, $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private static function html(string $name, string $label, array $extra = []): array
    {
        return self::field('html', $name, $label, $extra + ['rows' => 8, 'wide' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function textarea(string $name, string $label, array $extra = []): array
    {
        return self::field('textarea', $name, $label, $extra + ['rows' => 4, 'wide' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function select(string $name, string $label, array $options, array $extra = []): array
    {
        return self::field('select', $name, $label, $extra + ['options' => $options]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function multi(string $name, string $label, array $options, array $extra = []): array
    {
        return self::field('multicheck', $name, $label, $extra + ['options' => $options, 'wide' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function list(string $name, string $label, array $extra = []): array
    {
        return self::field('list', $name, $label, $extra + ['wide' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function relation(string $name, string $label, string $relation, bool $multiple = true, array $extra = []): array
    {
        return self::field('relation', $name, $label, $extra + ['relation' => $relation, 'multiple' => $multiple, 'wide' => $multiple]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function media(string $name, string $label, array $extra = []): array
    {
        return self::field('media', $name, $label, $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private static function gallery(string $name, string $label, array $extra = []): array
    {
        return self::field('gallery', $name, $label, $extra + ['wide' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function tristate(string $name, string $label, array $extra = []): array
    {
        return self::field('tristate', $name, $label, $extra + ['options' => ['' => 'Not set', '1' => 'Yes', '0' => 'No']]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function checkbox(string $name, string $label, array $extra = []): array
    {
        return self::field('checkbox', $name, $label, $extra);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array{title: string, note: ?string, fields: array<int, array<string, mixed>>}
     */
    private static function section(string $title, array $fields, ?string $note = null): array
    {
        return ['title' => $title, 'note' => $note, 'fields' => $fields];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function postSections(): array
    {
        return [
            self::section('Related areas', [
                self::relation('city', 'Cities & areas', 'city', true, [
                    'help' => 'Areas this guide relates to. Used for related guides and city pages.',
                ]),
            ]),
            self::section('Location', [
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
            ], 'Optional. When both coordinates are set the guide shows a map.'),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function beachSections(): array
    {
        return [
            self::section('Beach details', [
                self::select('coast', 'Coast', Content::coastOptions()),
                self::select('beach_region', 'Region', [
                    'west' => 'West coast',
                    'east' => 'East coast',
                    'north' => 'North',
                    'south' => 'South',
                    'central' => 'Central',
                ]),
                self::text('beach_crowd', 'Crowd level', ['placeholder' => 'e.g. quiet, moderate, busy']),
                self::text('beach_swim', 'Swimming conditions', ['placeholder' => 'e.g. calm, moderate, strong currents']),
                self::tristate('beach_lifeguard', 'Lifeguard'),
                self::tristate('beach_parking', 'Parking'),
                self::list('beach_best_for', 'Best for', [
                    'help' => 'Comma separated, e.g. snorkelling, family, surfing, quiet',
                ]),
                self::list('beach_facilities', 'Facilities', [
                    'help' => 'Comma separated, e.g. sunbeds, massage, restaurants',
                ]),
            ]),
            self::section('Location', [
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
                self::html('location_text', 'Location description'),
            ]),
            self::section('Nearby activities', [
                self::relation('activities', 'Activities at this beach', 'activity'),
            ]),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function activitySections(): array
    {
        return [
            self::section('Activity details', [
                self::list('activity_type', 'Activity types', [
                    'help' => 'Comma separated, e.g. island, sightseeing, water sports',
                ]),
                self::text('activity_price', 'Price', ['placeholder' => 'e.g. from ฿1,200 or free']),
                self::text('activity_duration', 'Duration', ['placeholder' => 'e.g. half-day, full-day']),
                self::text('activity_difficulty', 'Difficulty', ['placeholder' => 'e.g. easy, moderate']),
                self::tristate('activity_family_friendly', 'Family friendly'),
                self::tristate('activity_indoor', 'Indoor (rainy day)'),
                self::tristate('activity_hotel_pickup', 'Hotel pickup'),
                self::select('base_fields_location_type', 'Location type', config('site.location_types', [])),
                self::field('url', 'booking_link', 'Booking link', [
                    'help' => 'Booking.com links are automatically wrapped with your CJ affiliate tracking link. Other providers are linked as-is.',
                ]),
                self::field('url', 'website_url', 'Website URL'),
            ]),
            self::section('Location', [
                self::relation('city', 'Cities & areas', 'city'),
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
                self::html('location_text', 'Location description'),
            ]),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function citySections(): array
    {
        return [
            self::section('Area guide', [
                self::text('city_atmosphere', 'Atmosphere', ['placeholder' => 'e.g. Lively, Relaxed, Family, Cultural']),
                self::text('city_airport_distance', 'Airport distance', ['placeholder' => 'e.g. 45 minutes-1 hour']),
                self::list('city_best_for', 'Best for', [
                    'help' => 'Comma separated, e.g. Beaches, Nightlife, Food, Shopping',
                ]),
                self::html('city_overview', 'Overview'),
                self::html('city_best_time_to_visit', 'Best time to visit'),
                self::html('city_getting_there', 'Getting there'),
            ]),
            self::section('Section introductions', [
                self::html('city_restaurants_intro', 'Restaurants intro'),
                self::html('city_clubs_intro', 'Nightlife intro'),
                self::html('city_activities_intro', 'Things to do intro'),
                self::html('city_locations_intro', 'Locations intro'),
            ]),
            self::section('Location', [
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
            ]),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function clubSections(): array
    {
        return [
            self::section('Venue details', [
                self::select('base_fields_location_type', 'Location type', config('site.location_types', [])),
                self::text('club_opening_hours', 'Opening hours'),
                self::text('club_price_level', 'Price level', ['placeholder' => '1-4 or budget / mid / premium / luxury']),
                self::list('club_vibe', 'Vibe', ['help' => 'Comma separated, e.g. rooftop, live music, beach club']),
                self::field('url', 'website_url', 'Website URL'),
            ]),
            self::section('Location', [
                self::relation('city', 'Cities & areas', 'city'),
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
                self::html('location_text', 'Location description'),
            ]),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function hotelSections(): array
    {
        $sections = [
            self::section('Hotel overview', [
                self::text('hotel_tagline', 'Tagline'),
                self::select('hotel_star_rating', 'Star rating', [
                    '' => 'Not set', '1' => '1 star', '2' => '2 stars', '3' => '3 stars', '4' => '4 stars', '5' => '5 stars',
                ]),
                self::select('hotel_price_band', 'Price band', ['' => 'Not set'] + config('site.price_bands', [])),
                self::select('hotel_property_type', 'Property type', ['' => 'Not set'] + config('site.hotel_property_types', [])),
                self::select('hotel_setting', 'Setting', ['' => 'Not set'] + config('site.hotel_settings', [])),
                self::field('number', 'hotel_price_from', 'Price from (THB per night)', ['min' => 0]),
                self::text('hotel_nearest_beach', 'Nearest beach', ['placeholder' => 'e.g. Patong Beach']),
                self::text('hotel_beach_distance', 'Beach distance', ['placeholder' => 'e.g. 2 min walk']),
                self::text('hotel_airport_distance', 'Airport distance', ['placeholder' => 'e.g. 45 min drive']),
                self::text('hotel_address', 'Address'),
                self::text('hotel_checkin_time', 'Check-in time', ['placeholder' => 'e.g. 14:00']),
                self::text('hotel_checkout_time', 'Check-out time', ['placeholder' => 'e.g. 12:00']),
                self::text('hotel_phone', 'Phone'),
                self::text('hotel_email', 'Email'),
                self::field('number', 'hotel_rooms_count', 'Number of rooms', ['min' => 0]),
                self::text('hotel_opened_year', 'Opened year'),
                self::text('hotel_renovated_year', 'Renovated year'),
                self::text('hotel_last_verified', 'Last verified', ['placeholder' => 'e.g. 2026-11-26']),
                self::field('url', 'hotel_website_url', 'Website URL'),
                self::field('url', 'hotel_booking_url', 'Booking URL', [
                    'help' => 'Paste the Booking.com hotel URL. It is automatically wrapped with your CJ affiliate tracking link on the hotel page. Leave empty to use a tracked Booking.com search for the hotel.',
                ]),
                self::checkbox('hotel_featured', 'Featured hotel'),
            ]),
            self::section('Highlights', [
                self::html('hotel_why_we_like', 'Why we like it'),
                self::html('hotel_good_to_know', 'Good to know'),
                self::multi('hotel_amenities', 'Amenities', config('site.hotel_amenities', [])),
                self::multi('hotel_best_for', 'Best for', config('site.hotel_best_for', [])),
                self::textarea('hotel_sources', 'Sources', ['rows' => 3, 'help' => 'One URL per line.']),
            ]),
            self::section('Location', [
                self::relation('city', 'Cities & areas', 'city'),
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
                self::html('location_text', 'Location description'),
            ]),
            self::section('Gallery', [
                self::gallery('hotel_gallery', 'Gallery images'),
            ], 'Pick as many images as you like at once. They appear in the order shown under the hotel photos.'),
        ];

        for ($i = 1; $i <= 4; $i++) {
            $sections[] = self::section('Room '.$i, [
                self::text("hotel_room_{$i}_name", 'Room name'),
                self::textarea("hotel_room_{$i}_description", 'Description', ['rows' => 3]),
                self::text("hotel_room_{$i}_occupancy", 'Occupancy', ['placeholder' => 'e.g. 2 adults + 1 child']),
                self::text("hotel_room_{$i}_size", 'Size', ['placeholder' => 'e.g. 32 sqm']),
                self::text("hotel_room_{$i}_price", 'Price', ['placeholder' => 'e.g. ฿4,200 / night']),
            ], 'Leave all fields empty to hide this room.');
        }

        return $sections;
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function restaurantSections(): array
    {
        return [
            self::section('Restaurant details', [
                self::text('address', 'Address'),
                self::select('budget', 'Budget level', ['' => 'Not set'] + config('site.budget_levels', [])),
                self::select('base_fields_location_type', 'Location type', ['' => 'Not set'] + config('site.location_types', [])),
                self::checkbox('vegetarian', 'Vegetarian friendly'),
                self::checkbox('halal', 'Halal'),
                self::text('opening_hours', 'Opening hours'),
                self::text('phone', 'Phone'),
                self::text('price_from', 'Price from', ['placeholder' => 'e.g. 150']),
                self::field('url', 'website_url', 'Website URL'),
                self::field('url', 'reservation_url', 'Reservation URL'),
                self::field('url', 'booking_link', 'Booking link'),
                self::text('last_verified', 'Last verified'),
            ]),
            self::section('Cuisine & features', [
                self::list('cuisine', 'Cuisines', ['help' => 'Comma separated, e.g. thai, seafood, vegetarian']),
                self::list('dietary', 'Dietary options', ['help' => 'Comma separated, e.g. vegetarian, halal, vegan']),
                self::list('features', 'Features', ['help' => 'Comma separated, e.g. reservations, parking, outdoor seating']),
                self::list('good_for', 'Good for', ['help' => 'Comma separated, e.g. couples, families, groups']),
                self::list('meals', 'Meals served', ['help' => 'Comma separated, e.g. breakfast, lunch, dinner']),
                self::list('setting', 'Setting', ['help' => 'Comma separated, e.g. street_side, air_conditioned']),
                self::textarea('sources', 'Sources', ['rows' => 3, 'help' => 'One URL per line.']),
            ]),
            self::section('Location', [
                self::relation('city', 'Cities & areas', 'city'),
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
                self::html('location_text', 'Location description'),
            ]),
        ];
    }

    /**
     * @return array<int, array{title: string, note: ?string, fields: array<int, array<string, mixed>>}>
     */
    private static function pageSections(): array
    {
        return [
            self::section('Homepage (pages.home view)', [
                self::text('home_hero_eyebrow', 'Hero eyebrow'),
                self::text('home_hero_title', 'Hero title'),
                self::textarea('home_hero_subtitle', 'Hero subtitle', ['rows' => 2]),
                self::media('home_hero_image', 'Hero background image'),
                self::text('home_hero_search_placeholder', 'Search placeholder'),
                self::text('home_hero_cta_label', 'Hero button label'),
                self::text('home_hero_cta_url', 'Hero button URL'),
                self::text('home_destinations_title', 'Destinations heading'),
                self::textarea('home_destinations_intro', 'Destinations intro', ['rows' => 2]),
                self::text('home_cta_title', 'Closing CTA title'),
                self::textarea('home_cta_text', 'Closing CTA text', ['rows' => 2]),
                self::text('home_cta_button_label', 'Closing CTA button label'),
                self::text('home_cta_button_url', 'Closing CTA button URL'),
            ], 'Used when the page view is pages.home.'),
            self::section('Hotels overview (pages.hotels-overview view)', [
                self::text('kho_hero_eyebrow', 'Hero eyebrow'),
                self::html('kho_intro', 'Hero intro'),
                self::html('kho_about_stays', 'About stays'),
                self::html('kho_stay_tips', 'Stay tips'),
                self::html('kho_seo_closing', 'SEO closing copy'),
                self::relation('kho_featured_hotels', 'Featured hotels', 'hotel'),
                self::relation('kho_featured_posts', 'Featured guides', 'post'),
            ], 'Used when the page view is pages.hotels-overview.'),
            self::section('Restaurants overview (pages.restaurants-overview view)', [
                self::html('ro_intro', 'Hero intro'),
                self::html('ro_food_guides_intro', 'Food guides intro'),
                self::html('ro_about_dining', 'About dining'),
                self::html('ro_dining_tips', 'Dining tips'),
                self::html('ro_seo_closing', 'SEO closing copy'),
                self::relation('ro_featured_restaurants_posts', 'Featured food guides', 'post'),
            ], 'Used when the page view is pages.restaurants-overview.'),
            self::section('Activities overview (pages.activities-overview view)', [
                self::text('ao_hero_eyebrow', 'Hero eyebrow'),
                self::html('ao_intro', 'Hero intro'),
                self::html('ao_about_activities', 'About activities'),
                self::html('ao_practical_tips', 'Practical tips'),
                self::html('ao_seo_closing', 'SEO closing copy'),
                self::relation('ao_featured_activities', 'Featured activities', 'activity'),
                self::relation('ao_featured_posts', 'Featured guides', 'post'),
            ], 'Used when the page view is pages.activities-overview.'),
            self::section('Beaches overview (pages.beaches-overview view)', [
                self::text('bo_hero_eyebrow', 'Hero eyebrow'),
                self::html('bo_intro', 'Hero intro'),
                self::html('bo_about_beaches', 'About beaches'),
                self::html('bo_beach_tips', 'Beach tips'),
                self::html('bo_seo_closing', 'SEO closing copy'),
                self::relation('bo_featured_beaches', 'Featured beaches', 'beach'),
                self::relation('bo_featured_posts', 'Featured guides', 'post'),
            ], 'Used when the page view is pages.beaches-overview.'),
            self::section('Clubs & bars overview (pages.clubs-overview view)', [
                self::text('cbo_hero_eyebrow', 'Hero eyebrow'),
                self::html('cbo_intro', 'Hero intro'),
                self::html('cbo_about_nightlife', 'About nightlife'),
                self::html('cbo_nightlife_tips', 'Nightlife tips'),
                self::html('cbo_seo_closing', 'SEO closing copy'),
                self::relation('cbo_featured_clubs', 'Featured clubs & bars', 'club'),
                self::relation('cbo_featured_posts', 'Featured guides', 'post'),
            ], 'Used when the page view is pages.clubs-overview.'),
            self::section('Blog overview (pages.blog view)', [
                self::text('blog_hero_eyebrow', 'Hero eyebrow'),
                self::html('blog_intro', 'Hero intro'),
                self::html('blog_seo_closing', 'SEO closing copy'),
                self::text('blog_featured_title', "Editor's picks heading"),
                self::relation('blog_featured_posts', "Editor's picks", 'post'),
            ], 'Used when the page view is pages.blog. Editor\'s picks default to the three newest guides.'),
            self::section('Restaurant guide (pages.restaurant-guide view)', [
                self::html('rg_intro', 'Hero intro'),
                self::html('rg_about_dining', 'About dining'),
                self::html('rg_what_to_eat', 'What to eat'),
                self::html('rg_dining_tips', 'Dining tips'),
                self::textarea('rg_top_picks_intro', 'Top picks intro', ['rows' => 2]),
                self::text('rg_best_time', 'Best time to visit'),
                self::select('rg_avg_budget', 'Typical budget', ['' => 'Not set'] + config('site.budget_levels', [])),
                self::list('rg_cuisines', 'Cuisines & dining styles'),
                self::relation('rg_city', 'City / area', 'city', false),
                self::relation('rg_featured_restaurants', 'Top restaurants', 'restaurant'),
                self::html('rg_seo_closing', 'SEO closing copy'),
            ], 'Used when the page view is pages.restaurant-guide.'),            self::section('About page extras', [
                self::text('about_cta_title', 'CTA title'),
                self::text('about_cta_button', 'CTA button label'),
                self::text('about_cta_url', 'CTA button URL'),
                self::relation('about_featured_authors', 'Featured authors', 'user'),
            ], 'Optional copy used by the About page.'),
            self::section('Cities overview page extras', [
                self::text('cto_hero_eyebrow', 'Hero eyebrow'),
                self::html('cto_intro', 'Hero intro'),
                self::html('cto_about_areas', 'About areas'),
                self::html('cto_regions_intro', 'Regions intro'),
                self::html('cto_region_intro_west', 'West region intro'),
                self::html('cto_region_intro_north', 'North region intro'),
                self::html('cto_region_intro_east', 'East region intro'),
                self::html('cto_region_intro_south', 'South region intro'),
                self::html('cto_region_intro_central', 'Central region intro'),
                self::html('cto_compare_intro', 'Compare areas intro'),
                self::html('cto_where_to_stay_tips', 'Where to stay tips'),
                self::html('cto_guides_intro', 'Guides intro'),
                self::html('cto_seo_closing', 'SEO closing copy'),
                self::relation('cto_featured_cities', 'Featured cities', 'city'),
            ], 'Optional copy for the Cities overview page.'),
            self::section('Location', [
                self::text('latitude', 'Latitude'),
                self::text('longitude', 'Longitude'),
            ], 'Optional. When both coordinates are set the page shows a map.'),
        ];
    }

    /**
     * Media records for gallery IDs, in the stored order.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Media>
     */
    public static function galleryItems(array $ids): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if ($ids === []) {
            return collect();
        }

        $items = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id) => $items->get($id))->filter()->values();
    }

    /**
     * Current stored value prepared for a form input.
     *
     * @param  array<string, mixed>  $field
     */
    public static function formValue(Content $content, array $field): mixed
    {
        $name = $field['name'];
        $type = $field['type'];

        if (in_array($type, ['multicheck', 'list'], true) || ($type === 'relation' && ! empty($field['multiple']))) {
            return array_map('strval', $content->metaList($name));
        }

        if ($type === 'checkbox') {
            return $content->metaBool($name) ? '1' : '0';
        }

        if ($type === 'gallery') {
            $ids = $content instanceof Hotel && $name === 'hotel_gallery'
                ? $content->galleryIds()
                : $content->metaIds($name);

            return array_map('strval', $ids);
        }

        $value = $content->metaValue($name, '');

        return is_scalar($value) ? (string) $value : '';
    }
}
