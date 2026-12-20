<?php

namespace App\Services\Admin;

use App\Models\City;
use App\Models\Hotel;
use Illuminate\Support\Str;

/**
 * Builds the ChatGPT prompt that produces a hotel review as JSON, and exports
 * an existing hotel into the same JSON shape so it can be updated through the
 * prompt/import workflow.
 */
class HotelPromptBuilder
{
    /**
     * City / area options keyed by slug.
     *
     * @return array<string, string>
     */
    public function cityOptions(): array
    {
        return City::query()
            ->orderBy('menu_order')
            ->orderBy('title')
            ->get(['title', 'slug'])
            ->mapWithKeys(fn (City $city) => [(string) $city->slug => (string) $city->title])
            ->all();
    }

    /**
     * Slug of the first area linked to a hotel.
     */
    public function areaSlugFor(Hotel $hotel): string
    {
        $cities = $hotel->relatedCities();

        return $cities === [] ? '' : (string) $cities[0]->slug;
    }

    /**
     * Full prompt for one hotel (new or existing).
     */
    public function build(string $hotelName, string $areaSlug = '', string $notes = '', ?Hotel $existing = null): string
    {
        $hotelName = trim($hotelName) !== '' ? trim($hotelName) : (string) ($existing?->title ?? '');
        $cities = $this->cityOptions();
        $areaSlug = array_key_exists($areaSlug, $cities) ? $areaSlug : ($existing ? $this->areaSlugFor($existing) : '');
        $areaLabel = $areaSlug !== '' ? ($cities[$areaSlug] ?? $areaSlug) : '';
        $notes = trim($notes);
        $schema = $existing
            ? $this->exportHotel($existing)
            : $this->exampleJson($hotelName, $areaSlug);

        $lines = [
            'You are an expert Phuket travel writer and researcher creating content for ToPhuket.com.',
            '',
            'TASK',
            "Research the Phuket hotel below using current, reliable sources (the hotel's official website, its Booking.com property page, Google Hotels, TripAdvisor and recent guest reviews). Use web search when available. Write an original, accurate hotel review and return ONE JSON object that follows the schema at the end of this prompt.",
            '',
            'HOTEL',
            '- Name: '.$hotelName,
            '- Area / city slug: '.($areaSlug !== '' ? $areaSlug.' ('.$areaLabel.')' : '(choose the best match from the allowed city slugs below)'),
            '- Editor notes: '.($notes !== '' ? $notes : 'none'),
            '',
            'OUTPUT RULES (READ CAREFULLY)',
            '1. Reply with the JSON object ONLY. No markdown code fences, no explanation and no text before or after the JSON.',
            '2. Include every key shown in the JSON schema. Keep the JSON valid (double quotes, no trailing commas, no comments).',
            '3. Never invent facts. If a detail cannot be verified (phone, email, exact prices, room sizes, opening years), use "" or null (or [] for lists). It is better to omit an unverified detail than to guess.',
            "4. ALWAYS include meta.hotel_booking_url as the hotel's exact Booking.com property page URL, e.g. https://www.booking.com/hotel/th/<booking-slug>.html. Search Booking.com for \"<hotel name> <area>\" to find it. If you cannot find the exact property page, use a Booking.com search URL instead: https://www.booking.com/searchresults.html?ss=<URL-encoded hotel name and area>. Never put Agoda, Expedia, Trip.com or the hotel's own website in hotel_booking_url. Do NOT add affiliate or tracking parameters - the site wraps the Booking.com link automatically.",
            "5. Put the hotel's own official website in meta.hotel_website_url (empty if none).",
            '6. meta.hotel_sources must be an array of the URLs you used, including the Booking.com URL and the official website when available.',
            '7. Use ONLY the allowed keys listed in the FIELD REFERENCE for select, multicheck and relation fields. meta.city must be an array of city slugs from the allowed list (for example ["patong"]).',
            "8. Dates: meta.hotel_last_verified is today's date (YYYY-MM-DD); published_at is the current date-time in ISO 8601.",
            '9. Images: set featured_image_id to null and meta.hotel_gallery to []. The editor attaches images in the admin after importing.',
            '10. slug is lowercase and hyphenated, based on the hotel name. When an EXISTING HOTEL JSON section is included below, keep its "id" and "slug" and use the existing details as the base for your update.',
            '11. Write in British English. Prices are in Thai baht (THB). Distances use metres, minutes or kilometres as appropriate.',
            '',
            'WRITING GUIDELINES',
            '- excerpt: 140-180 characters summarising the hotel, the area and who it suits.',
            '- content: 700-1100 words of clean HTML using <p>, <h2>, <h3>, <ul>, <li>, <strong>, <em> and <a>. Do NOT include an <h1> (the page template adds it). No inline styles, scripts, iframes or embedded maps. Use 4-6 <h2> sections such as: Location and getting around; Rooms and suites; Food and drink; Facilities and atmosphere; Who it is best for; Verdict.',
            '- Internal links in content: link to the area page and beaches with relative URLs, e.g. <a href="/cities/patong/">Patong</a> or <a href="/beaches/kata-beach/">Kata Beach</a>. Use the city slug from the allowed list and the beach name in lowercase-hyphenated form.',
            '- meta.hotel_tagline: one clear sentence (max 180 characters).',
            '- meta.hotel_why_we_like: a <ul> with 4-6 concrete reasons grounded in the research.',
            '- meta.hotel_good_to_know: a <ul> with 4-6 practical caveats (noise, hills, walking distance, extra charges, renovation, etc.).',
            '- meta.location_text: 1-2 short HTML paragraphs describing the location and getting around.',
            '- meta.hotel_amenities and meta.hotel_best_for: arrays of allowed keys only.',
            '- meta.hotel_price_from: approximate lowest nightly rate in THB as an integer (or null if unknown).',
            '- meta.hotel_nearest_beach: beach name as plain text (e.g. "Kata Beach").',
            '- meta.hotel_beach_distance: one short line, max ~30 characters (e.g. "3 min walk", "150 m walk", "5 min drive", "Beachfront"). No sentences.',
            '- meta.hotel_airport_distance: one short line, max ~30 characters (e.g. "45 min drive", "25 min drive · 15 km"). No sentences.',
            '- rooms: up to 4 room types (name is required; description, occupancy, size and price are optional - use "" when unknown). Example price: "฿4,200 / night".',
            '- faqs: 4-6 question/answer pairs. Questions end with "?" and answers are short HTML paragraphs (<p>...</p>).',
            '- seo_title: max ~60 characters. seo_description: ~150 characters, compelling and accurate.',
            '',
            'ALLOWED AREA / CITY SLUGS',
        ];

        foreach ($cities as $slug => $title) {
            $lines[] = '- '.$slug.' = '.$title;
        }

        $lines[] = '';
        $lines[] = 'FIELD REFERENCE';

        foreach ($this->fieldReference() as $line) {
            $lines[] = $line;
        }

        $lines[] = '';
        $lines[] = $existing
            ? 'EXISTING HOTEL JSON (update this record; keep its id and slug, improve weak fields and fill missing ones with researched content)'
            : 'JSON SCHEMA (copy this structure and replace the placeholder values with researched content)';
        $lines[] = (string) json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return implode("\n", $lines);
    }

    /**
     * Export an existing hotel into the prompt/import JSON shape.
     *
     * @return array<string, mixed>
     */
    public function exportHotel(Hotel $hotel): array
    {
        $fields = ContentSchema::fieldsFor($hotel);
        $citySlugs = City::query()
            ->get(['id', 'slug'])
            ->mapWithKeys(fn (City $city) => [(string) $city->id => (string) $city->slug])
            ->all();
        $meta = [];

        foreach ($fields as $name => $field) {
            if (preg_match('/^hotel_room_\d+_/', (string) $name)) {
                continue;
            }

            $meta[$name] = $this->exportMetaValue($name, $field, ContentSchema::formValue($hotel, $field), $citySlugs);
        }

        return [
            'id' => $hotel->id,
            'title' => (string) $hotel->title,
            'slug' => (string) $hotel->slug,
            'status' => (string) $hotel->status,
            'excerpt' => (string) ($hotel->excerpt ?? ''),
            'content' => (string) ($hotel->content ?? ''),
            'published_at' => $hotel->published_at?->toIso8601String(),
            'menu_order' => (int) $hotel->menu_order,
            'seo_title' => $hotel->seo_title,
            'seo_description' => $hotel->seo_description,
            'canonical_url' => $hotel->canonical_url,
            'robots_noindex' => (bool) $hotel->robots_noindex,
            'robots_nofollow' => (bool) $hotel->robots_nofollow,
            'featured_image_id' => $hotel->featured_image_id ? (int) $hotel->featured_image_id : null,
            'meta' => $meta,
            'rooms' => array_map(static fn (array $room) => [
                'name' => $room['name'],
                'description' => $room['description'],
                'occupancy' => $room['occupancy'],
                'size' => $room['size'],
                'price' => $room['price'],
            ], $hotel->rooms()),
            'faqs' => $hotel->faqs()->get()->map(static fn ($faq) => [
                'question' => (string) $faq->question,
                'answer' => (string) ($faq->answer ?? ''),
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, string>  $citySlugs
     */
    private function exportMetaValue(string $name, array $field, mixed $value, array $citySlugs): mixed
    {
        $type = (string) ($field['type'] ?? 'text');

        if ($name === 'city') {
            return array_values(array_filter(array_map(
                static fn ($id) => $citySlugs[(string) $id] ?? null,
                (array) $value
            )));
        }

        return match ($type) {
            'checkbox' => (string) $value === '1',
            'multicheck', 'list', 'relation' => array_values(array_map('strval', (array) $value)),
            'gallery' => array_values(array_map('intval', array_filter((array) $value))),
            'number' => is_numeric($value) ? (int) $value : null,
            'textarea' => $name === 'hotel_sources'
                ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value) ?: [])))
                : (string) $value,
            default => is_scalar($value) ? (string) $value : '',
        };
    }

    /**
     * Placeholder JSON for a new hotel.
     *
     * @return array<string, mixed>
     */
    public function exampleJson(string $hotelName, string $areaSlug = ''): array
    {
        $hotel = $this->schemaHotel();
        $hotelName = trim($hotelName);

        return [
            'title' => $hotelName !== '' ? $hotelName : 'Hotel Name',
            'slug' => Str::slug($hotelName) ?: 'hotel-name',
            'status' => 'publish',
            'excerpt' => 'One or two sentences (140-180 characters) describing the hotel, its area and who it suits.',
            'content' => "<p>Introductory paragraph...</p>\n<h2>Location and getting around</h2>\n<p>...</p>\n<h2>Rooms and suites</h2>\n<p>...</p>\n<h2>Food and drink</h2>\n<p>...</p>\n<h2>Facilities and atmosphere</h2>\n<p>...</p>\n<h2>Who it is best for</h2>\n<p>...</p>\n<h2>Verdict</h2>\n<p>...</p>",
            'published_at' => now()->toIso8601String(),
            'menu_order' => 0,
            'seo_title' => ($hotelName !== '' ? $hotelName.' Review' : 'Hotel Review'),
            'seo_description' => 'One or two sentences (about 150 characters) for search results.',
            'canonical_url' => null,
            'robots_noindex' => false,
            'robots_nofollow' => false,
            'featured_image_id' => null,
            'meta' => $this->metaExample($hotel, $areaSlug),
            'rooms' => [
                [
                    'name' => 'Example Room Type',
                    'description' => 'Short room description.',
                    'occupancy' => '2 adults',
                    'size' => '32 sqm',
                    'price' => '฿4,200 / night',
                ],
            ],
            'faqs' => [
                ['question' => 'Example question?', 'answer' => '<p>Short, accurate answer.</p>'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function metaExample(Hotel $hotel, string $areaSlug): array
    {
        $meta = [];

        foreach (ContentSchema::fieldsFor($hotel) as $name => $field) {
            if (preg_match('/^hotel_room_\d+_/', (string) $name)) {
                continue;
            }

            $meta[$name] = $this->exampleValue($field, $areaSlug);
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function exampleValue(array $field, string $areaSlug): mixed
    {
        $name = (string) $field['name'];
        $type = (string) $field['type'];

        return match ($type) {
            'select' => $this->exampleSelect($name),
            'multicheck', 'list', 'gallery' => [],
            'relation' => [$areaSlug !== '' ? $areaSlug : 'patong'],
            'checkbox' => false,
            'number' => null,
            'media' => null,
            'html' => in_array($name, ['hotel_why_we_like', 'hotel_good_to_know'], true)
                ? '<ul><li>...</li><li>...</li></ul>'
                : '<p>...</p>',
            'textarea' => $name === 'hotel_sources'
                ? ['https://www.booking.com/hotel/th/REPLACE-WITH-BOOKING-SLUG.html', 'https://www.example-hotel.com/']
                : '...',
            'url' => $name === 'hotel_booking_url'
                ? 'https://www.booking.com/hotel/th/REPLACE-WITH-BOOKING-SLUG.html'
                : 'https://www.example-hotel.com/',
            default => $this->exampleText($name),
        };
    }

    private function exampleSelect(string $name): string
    {
        return match ($name) {
            'hotel_star_rating' => '4',
            'hotel_price_band' => 'mid',
            'hotel_property_type' => 'resort',
            'hotel_setting' => 'beachside',
            default => '',
        };
    }

    private function exampleText(string $name): string
    {
        return match ($name) {
            'hotel_tagline' => 'One sentence summarising the hotel and who it suits.',
            'hotel_nearest_beach' => 'Nearest beach name',
            'hotel_beach_distance' => 'e.g. 3 min walk',
            'hotel_airport_distance' => 'e.g. 45-60 min drive',
            'hotel_address' => 'Street address, area, Phuket, Thailand',
            'hotel_checkin_time' => '14:00',
            'hotel_checkout_time' => '12:00',
            'hotel_phone' => '+66 ...',
            'hotel_email' => '...',
            'hotel_opened_year' => '',
            'hotel_renovated_year' => '',
            'hotel_last_verified' => now()->toDateString(),
            'latitude' => '7.89',
            'longitude' => '98.29',
            'location_text' => '<p>...</p>',
            default => '',
        };
    }

    /**
     * Human-readable field reference generated from the hotel form schema.
     *
     * @return array<int, string>
     */
    private function fieldReference(): array
    {
        $hotel = $this->schemaHotel();
        $lines = [
            'Top-level fields:',
            '- title (string, required): official hotel name.',
            '- slug (string): lowercase hyphenated URL slug.',
            '- status: "publish" or "draft" (use "publish").',
            '- excerpt (string): 140-180 character summary.',
            '- content (string): review body HTML (no <h1>).',
            '- published_at (ISO 8601 date-time or null).',
            '- menu_order (integer).',
            '- seo_title (string, max ~60 characters).',
            '- seo_description (string, ~150 characters).',
            '- canonical_url (URL string or null).',
            '- robots_noindex (boolean), robots_nofollow (boolean).',
            '- featured_image_id (null on import; images are attached afterwards).',
            '- meta (object): keys listed below.',
            '- rooms (array): up to 4 objects with name, description, occupancy, size and price.',
            '- faqs (array): objects with question and answer (HTML string).',
            '',
            'meta fields (include every key):',
        ];

        foreach (ContentSchema::sectionsFor($hotel) as $section) {
            foreach ($section['fields'] as $field) {
                $name = (string) $field['name'];

                if (preg_match('/^hotel_room_\d+_/', $name)) {
                    continue;
                }

                $lines[] = '- meta.'.$name.' ('.$field['label'].'): '.$this->fieldHint($field);
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function fieldHint(array $field): string
    {
        $name = (string) $field['name'];
        $type = (string) $field['type'];
        $help = trim((string) ($field['help'] ?? ''));

        $hint = match ($type) {
            'select' => $this->optionsHint($field),
            'multicheck' => 'array of allowed keys: '.$this->keyLabelList($field),
            'relation' => 'array of city slugs from the allowed list',
            'checkbox' => 'true or false',
            'number' => 'integer or null',
            'gallery' => 'array of media IDs - always [] on import',
            'media' => 'media ID or null',
            'html' => 'HTML string',
            'list' => 'array of strings',
            'textarea' => $name === 'hotel_sources' ? 'array of source URLs' : 'string',
            'url' => $name === 'hotel_booking_url'
                ? 'Booking.com property URL, or a Booking.com search URL if the property page is not found - never empty'
                : 'URL string or empty',
            default => 'string or empty',
        };

        if ($name === 'hotel_price_band') {
            $hint = 'one of: "budget", "mid", "upper", "luxury" (or empty)';
        }

        return $hint.($help !== '' ? ' '.$help : '');
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function optionsHint(array $field): string
    {
        $pairs = [];
        $seen = [];

        foreach ((array) ($field['options'] ?? []) as $key => $label) {
            if ((string) $key === '') {
                continue;
            }

            $label = (string) $label;
            $lower = mb_strtolower($label);

            if (isset($seen[$lower])) {
                continue;
            }

            $seen[$lower] = true;
            $pairs[] = '"'.$key.'" ('.$label.')';
        }

        return 'one of: '.implode(', ', $pairs);
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function keyLabelList(array $field): string
    {
        $pairs = [];

        foreach ((array) ($field['options'] ?? []) as $key => $label) {
            if ((string) $key === '') {
                continue;
            }

            $pairs[] = $key.' ('.$label.')';
        }

        return implode(', ', $pairs);
    }

    private function schemaHotel(): Hotel
    {
        $hotel = new Hotel;
        $hotel->type = Hotel::CONTENT_TYPE;

        return $hotel;
    }
}
