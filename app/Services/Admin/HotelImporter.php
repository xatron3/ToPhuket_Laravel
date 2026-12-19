<?php

namespace App\Services\Admin;

use App\Models\City;
use App\Models\Hotel;
use App\Models\Media;
use App\Models\User;
use App\Support\Affiliate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Imports the JSON produced by the hotel prompt into a hotel entry through
 * ContentWriter, normalising values to the admin form format.
 */
class HotelImporter
{
    public function __construct(private readonly ContentWriter $writer) {}

    /**
     * @return array{hotel: Hotel, created: bool, booking_fallback: bool}
     */
    public function import(string $payload, ?User $author = null, bool $updateExisting = false): array
    {
        $data = $this->decode($payload);
        $existing = $this->findExisting($data, $updateExisting);
        $title = is_scalar($data['title'] ?? null) ? trim((string) $data['title']) : '';

        if ($title === '') {
            if ($existing === null) {
                throw ValidationException::withMessages(['payload' => 'The JSON must include a non-empty "title" for the hotel.']);
            }

            $title = (string) $existing->title;
        }

        $slug = $this->nullableString($data['slug'] ?? null);
        $slug = $slug !== null ? (Str::slug($slug) ?: null) : null;
        $this->assertSlugAvailable($slug, $existing);

        [$metaInput, $bookingFallback] = $this->metaInput($data, $existing, $title);
        $attributes = $this->attributes($data, $existing, $author, $title, $slug);
        $faqs = $this->faqs($data, $existing);

        $hotel = $existing ?? $this->newHotel();
        $saved = $this->writer->save($hotel, $attributes, $metaInput, $faqs, []);

        return [
            'hotel' => $saved,
            'created' => $existing === null,
            'booking_fallback' => $bookingFallback,
        ];
    }

    /**
     * Decode the pasted JSON, tolerating markdown code fences and surrounding text.
     *
     * @return array<string, mixed>
     */
    private function decode(string $payload): array
    {
        $text = trim($payload);
        $text = (string) preg_replace('/^\xEF\xBB\xBF/', '', $text);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $text, $matches)) {
            $text = trim($matches[1]);
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            $start = strpos($text, '{');
            $end = strrpos($text, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw ValidationException::withMessages([
                'payload' => 'Could not read the pasted text as a JSON object. Paste only the JSON returned by ChatGPT.',
            ]);
        }

        if (isset($decoded['hotel']) && is_array($decoded['hotel']) && ! isset($decoded['title'])) {
            return $decoded['hotel'];
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findExisting(array $data, bool $updateExisting): ?Hotel
    {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);

        if (is_int($id) && $id > 0) {
            $hotel = Hotel::query()->find($id);

            if ($hotel) {
                return $hotel;
            }
        }

        if (! $updateExisting) {
            return null;
        }

        $slug = Str::slug(is_scalar($data['slug'] ?? null) ? (string) $data['slug'] : '');

        if ($slug !== '') {
            return Hotel::query()->where('slug', $slug)->first();
        }

        $title = is_scalar($data['title'] ?? null) ? trim((string) $data['title']) : '';

        return $title !== '' ? Hotel::query()->where('title', $title)->first() : null;
    }

    private function assertSlugAvailable(?string $slug, ?Hotel $existing): void
    {
        if ($slug === null) {
            return;
        }

        $conflict = Hotel::query()
            ->where('slug', $slug)
            ->when($existing !== null, fn ($query) => $query->where('id', '!=', $existing->id))
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'payload' => 'A hotel with the slug "'.$slug.'" already exists ('.$conflict->title.'). Open it to edit, tick "Update existing hotel", or change the slug in the JSON.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Hotel $existing, ?User $author, string $title, ?string $slug): array
    {
        $featuredImageId = $existing?->featured_image_id;

        if (array_key_exists('featured_image_id', $data)) {
            $mediaId = filter_var($data['featured_image_id'], FILTER_VALIDATE_INT);

            if (is_int($mediaId) && $mediaId > 0 && Media::query()->whereKey($mediaId)->exists()) {
                $featuredImageId = $mediaId;
            }
        }

        $publishedAt = $existing?->published_at;

        if (array_key_exists('published_at', $data)) {
            $parsed = $this->dateOrNull($data['published_at']);

            if ($parsed !== null) {
                $publishedAt = $parsed;
            } elseif ($existing === null) {
                $publishedAt = null;
            }
        }

        $status = $data['status'] ?? '';

        return [
            'title' => $title,
            'slug' => $slug ?? $existing?->slug,
            'status' => in_array($status, ['publish', 'draft'], true) ? $status : ($existing?->status ?? 'publish'),
            'excerpt' => array_key_exists('excerpt', $data) ? $this->nullableString($data['excerpt']) : $existing?->excerpt,
            'content' => array_key_exists('content', $data) ? $this->nullableString($data['content']) : $existing?->content,
            'author_id' => $existing?->author_id ?? $author?->id,
            'featured_image_id' => $featuredImageId,
            'menu_order' => array_key_exists('menu_order', $data) ? max(0, (int) $data['menu_order']) : (int) ($existing?->menu_order ?? 0),
            'published_at' => $publishedAt,
            'modified_at' => now(),
            'seo_title' => array_key_exists('seo_title', $data) ? $this->nullableString($data['seo_title']) : $existing?->seo_title,
            'seo_description' => array_key_exists('seo_description', $data) ? $this->nullableString($data['seo_description']) : $existing?->seo_description,
            'canonical_url' => array_key_exists('canonical_url', $data) ? $this->urlOrNull($data['canonical_url']) : $existing?->canonical_url,
            'robots_noindex' => array_key_exists('robots_noindex', $data) ? filter_var($data['robots_noindex'], FILTER_VALIDATE_BOOLEAN) : (bool) $existing?->robots_noindex,
            'robots_nofollow' => array_key_exists('robots_nofollow', $data) ? filter_var($data['robots_nofollow'], FILTER_VALIDATE_BOOLEAN) : (bool) $existing?->robots_nofollow,
        ];
    }

    /**
     * Build the ContentWriter meta input and enforce a Booking.com link.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: bool}
     */
    private function metaInput(array $data, ?Hotel $existing, string $title): array
    {
        $hotel = $existing ?? $this->newHotel();
        $fields = ContentSchema::fieldsFor($hotel);
        $rawMeta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $rooms = is_array($data['rooms'] ?? null) ? $data['rooms'] : null;

        $normalized = $this->normalizeMeta($fields, $rawMeta, $rooms, $existing);
        $meta = $existing ? array_merge($this->existingMeta($existing, $fields), $normalized) : $normalized;

        $areaTitles = $this->areaTitles($meta, $existing);

        return $this->enforceBookingUrl($meta, $title, $areaTitles);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $rawMeta
     * @param  array<int, mixed>|null  $rooms
     * @return array<string, mixed>
     */
    private function normalizeMeta(array $fields, array $rawMeta, ?array $rooms, ?Hotel $existing): array
    {
        $meta = $rawMeta;
        unset($meta['rooms']);

        if ($rooms !== null) {
            $rooms = array_values(array_filter($rooms, 'is_array'));

            for ($i = 1; $i <= 4; $i++) {
                $room = $rooms[$i - 1] ?? [];

                foreach (['name', 'description', 'occupancy', 'size', 'price'] as $part) {
                    $meta["hotel_room_{$i}_{$part}"] = $this->nullableString($room[$part] ?? null);
                }
            }
        }

        $normalized = [];

        foreach ($meta as $name => $value) {
            $name = (string) $name;

            if (! isset($fields[$name])) {
                continue;
            }

            $normalized[$name] = $this->normalizeField($name, $fields[$name], $value);
        }

        if ($existing && array_key_exists('hotel_gallery', $normalized) && $normalized['hotel_gallery'] === null) {
            unset($normalized['hotel_gallery']);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function normalizeField(string $name, array $field, mixed $value): mixed
    {
        $type = (string) ($field['type'] ?? 'text');

        return match ($type) {
            'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'tristate' => in_array((string) $value, ['0', '1'], true) ? (string) $value : null,
            'multicheck' => $this->normalizeMulti($field, $value),
            'list' => $this->stringList($value),
            'relation' => $this->normalizeRelation($name, $value),
            'gallery' => $this->normalizeGallery($value),
            'media' => $this->normalizeMedia($value),
            'select' => $this->normalizeSelect($name, $field, $value),
            'number' => $this->normalizeNumber($name, $value),
            'url' => $this->normalizeUrl($value),
            'textarea' => $this->normalizeTextarea($name, $value),
            'html' => $this->nullableString($value),
            default => $this->normalizeText($name, $value),
        };
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>
     */
    private function normalizeMulti(array $field, mixed $value): array
    {
        $options = (array) ($field['options'] ?? []);
        $lookup = [];

        foreach ($options as $key => $label) {
            $key = (string) $key;

            if ($key === '') {
                continue;
            }

            $lookup[$key] = $key;
            $lookup[mb_strtolower($key)] = $key;
            $lookup[mb_strtolower((string) $label)] = $key;
            $lookup[Str::slug((string) $label, '_')] = $key;
        }

        $aliases = $this->optionAliases();
        $keys = [];

        foreach ($this->stringList($value) as $item) {
            $key = $lookup[$item]
                ?? $lookup[mb_strtolower($item)]
                ?? $lookup[Str::slug($item, '_')]
                ?? $aliases[Str::slug($item, '_')]
                ?? $aliases[mb_strtolower($item)]
                ?? null;

            if ($key !== null && isset($options[$key])) {
                $keys[] = (string) $key;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function normalizeSelect(string $name, array $field, mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        if ($value === '') {
            return null;
        }

        if ($name === 'hotel_star_rating') {
            return preg_match('/[1-5]/', $value, $matches) ? $matches[0] : null;
        }

        if ($name === 'hotel_price_band') {
            $raw = mb_strtolower($value);

            if (in_array($raw, ['budget', 'mid', 'upper', 'luxury'], true)) {
                return $raw;
            }

            $map = [
                'mid-range' => 'mid',
                'mid range' => 'mid',
                'midrange' => 'mid',
                'mid_range' => 'mid',
                'upper mid-range' => 'upper',
                'upper mid range' => 'upper',
                'upscale' => 'upper',
            ];

            return $map[$raw] ?? null;
        }

        $options = (array) ($field['options'] ?? []);

        if (array_key_exists($value, $options)) {
            return $value;
        }

        foreach ($options as $key => $label) {
            if ((string) $key === '') {
                continue;
            }

            if (mb_strtolower((string) $label) === mb_strtolower($value)) {
                return (string) $key;
            }
        }

        $slug = Str::slug($value, '_');

        return array_key_exists($slug, $options) ? $slug : null;
    }

    /**
     * @return array<int, int>
     */
    private function normalizeRelation(string $name, mixed $value): array
    {
        if ($name !== 'city') {
            return [];
        }

        $items = $this->stringList($value);

        if ($items === []) {
            return [];
        }

        $cities = City::query()->get(['id', 'slug', 'title']);
        $lookup = [];

        foreach ($cities as $city) {
            $lookup[(string) $city->id] = (int) $city->id;
            $lookup[mb_strtolower((string) $city->slug)] = (int) $city->id;
            $lookup[mb_strtolower((string) $city->title)] = (int) $city->id;
        }

        $ids = [];
        $unknown = [];

        foreach ($items as $item) {
            $id = $lookup[mb_strtolower($item)]
                ?? $lookup[Str::slug($item)]
                ?? $lookup[Str::slug($item, '_')]
                ?? null;

            if ($id === null) {
                $unknown[] = $item;

                continue;
            }

            $ids[] = $id;
        }

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'payload' => 'Unknown city/area value(s): '.implode(', ', $unknown).'. Use city slugs such as: '.$cities->pluck('slug')->implode(', ').'.',
            ]);
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        $items = is_array($value) ? $value : (preg_split('/[,\r\n]+/', (string) $value) ?: []);
        $items = array_map(static fn ($item) => is_scalar($item) ? trim((string) $item) : '', $items);

        return array_values(array_filter($items, static fn (string $item) => $item !== ''));
    }

    /**
     * @return array<int, int>|null
     */
    private function normalizeGallery(mixed $value): ?array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($item) => is_numeric($item) ? (int) $item : 0,
            is_array($value) ? $value : []
        ))));

        return $ids === [] ? null : $ids;
    }

    private function normalizeMedia(mixed $value): ?int
    {
        $id = is_numeric($value) ? (int) $value : 0;

        return ($id > 0 && Media::query()->whereKey($id)->exists()) ? $id : null;
    }

    private function normalizeNumber(string $name, mixed $value): ?string
    {
        if ($name === 'hotel_price_from' || $name === 'hotel_rooms_count') {
            $digits = preg_replace('/[^\d]/', '', is_scalar($value) ? (string) $value : '');

            return ($digits === null || $digits === '') ? null : (string) (int) $digits;
        }

        return is_numeric($value) ? (string) (int) $value : null;
    }

    private function normalizeUrl(mixed $value): ?string
    {
        $url = $this->nullableString($value);

        if ($url === null) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        if (! preg_match('#^https?://#i', $url)) {
            if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}/i', $url)) {
                $url = 'https://'.$url;
            } else {
                return null;
            }
        }

        return $url;
    }

    private function normalizeTextarea(string $name, mixed $value): ?string
    {
        if ($name === 'hotel_sources') {
            $items = is_array($value) ? $value : (preg_split('/\r\n|\r|\n/', (string) $value) ?: []);
            $items = array_values(array_filter(array_map(
                static fn ($item) => is_scalar($item) ? trim((string) $item) : '',
                $items
            )));

            return $items === [] ? null : implode("\n", $items);
        }

        return $this->nullableString($value);
    }

    private function normalizeText(string $name, mixed $value): ?string
    {
        if ($name === 'hotel_last_verified') {
            return $this->normalizeDate($value);
        }

        return $this->nullableString($value);
    }

    /**
     * Common label variants the model may return for amenity keys.
     *
     * @return array<string, string>
     */
    private function optionAliases(): array
    {
        return [
            'wi_fi' => 'wifi',
            'wifi' => 'wifi',
            'free_wifi' => 'wifi',
            'wireless_internet' => 'wifi',
            'air_con' => 'aircon',
            'air_conditioning' => 'aircon',
            'aircon' => 'aircon',
            'swimming_pool' => 'pool',
            'outdoor_pool' => 'pool',
            'fitness_center' => 'gym',
            'fitness_centre' => 'gym',
            'fitness_room' => 'gym',
            'childrens_club' => 'kids_club',
            'children_s_club' => 'kids_club',
            'pets_allowed' => 'pet_friendly',
            'pet_friendly' => 'pet_friendly',
            'disabled_access' => 'wheelchair',
            'wheelchair_accessible' => 'wheelchair',
            'airport_shuttle' => 'airport_transfer',
            'laundry_service' => 'laundry',
            'poolside_bar' => 'pool_bar',
            'private_pool_villa' => 'pool_villa',
            'water_sports' => 'watersports',
            'business_center' => 'business_centre',
            'meeting_facilities' => 'meeting_rooms',
            'wedding_facilities' => 'wedding',
            'childrens_pool' => 'kids_pool',
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function existingMeta(Hotel $hotel, array $fields): array
    {
        $meta = [];

        foreach ($fields as $name => $field) {
            $meta[$name] = ContentSchema::formValue($hotel, $field);
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<int, string>
     */
    private function areaTitles(array $meta, ?Hotel $existing): array
    {
        $cityIds = array_map('intval', array_filter((array) ($meta['city'] ?? [])));

        if ($cityIds !== []) {
            return City::query()
                ->whereIn('id', $cityIds)
                ->pluck('title')
                ->map(static fn ($title) => (string) $title)
                ->all();
        }

        return $existing
            ? array_map(static fn (City $city) => (string) $city->title, $existing->relatedCities())
            : [];
    }

    /**
     * Guarantee that a Booking.com URL is stored in hotel_booking_url.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<int, string>  $areaTitles
     * @return array{0: array<string, mixed>, 1: bool}
     */
    private function enforceBookingUrl(array $meta, string $title, array $areaTitles): array
    {
        $booking = $this->affiliateDestination($this->nullableString($meta['hotel_booking_url'] ?? null));
        $website = $this->affiliateDestination($this->nullableString($meta['hotel_website_url'] ?? null));

        if ($booking !== null && Affiliate::isBookingUrl($booking)) {
            $meta['hotel_booking_url'] = $booking;

            return [$meta, false];
        }

        if ($booking !== null && $website === null) {
            $meta['hotel_website_url'] = $booking;
            $website = $booking;
        }

        if ($website !== null && Affiliate::isBookingUrl($website)) {
            $meta['hotel_booking_url'] = $website;
            $meta['hotel_website_url'] = null;

            return [$meta, false];
        }

        $meta['hotel_booking_url'] = $this->bookingSearchUrl($title, $areaTitles);

        return [$meta, true];
    }

    private function affiliateDestination(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        if (Affiliate::isAffiliateUrl($url) || preg_match('#/(?:click-\d+-\d+|links/\d+/type/dlg)#', $url)) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $destination = isset($query['url']) && is_string($query['url']) ? trim($query['url']) : '';

            if ($destination !== '' && Affiliate::isBookingUrl($destination)) {
                return $destination;
            }

            if (preg_match('#/links/\d+/type/dlg/(?:sid/[^/]+/)?(https?://.+)$#', $url, $matches)) {
                $destination = rawurldecode($matches[1]);

                if (Affiliate::isBookingUrl($destination)) {
                    return $destination;
                }
            }

            return null;
        }

        return $url;
    }

    /**
     * @param  array<int, string>  $areaTitles
     */
    private function bookingSearchUrl(string $title, array $areaTitles): string
    {
        $query = trim(implode(' ', array_filter([$title, ...$areaTitles])));

        return 'https://www.booking.com/searchresults.html?'.http_build_query(['ss' => $query]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{question: string, answer: string}>
     */
    private function faqs(array $data, ?Hotel $existing): array
    {
        if (array_key_exists('faqs', $data) && is_array($data['faqs'])) {
            $rows = [];

            foreach ($data['faqs'] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $question = $this->nullableString($row['question'] ?? null);

                if ($question === null) {
                    continue;
                }

                $rows[] = [
                    'question' => $question,
                    'answer' => (string) ($this->nullableString($row['answer'] ?? null) ?? ''),
                ];
            }

            return $rows;
        }

        if ($existing) {
            return $existing->faqs()->get()->map(static fn ($faq) => [
                'question' => (string) $faq->question,
                'answer' => (string) ($faq->answer ?? ''),
            ])->all();
        }

        return [];
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function dateOrNull(mixed $value): ?Carbon
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeDate(mixed $value): ?string
    {
        $date = $this->nullableString($value);

        if ($date === null) {
            return null;
        }

        if (preg_match('/^\d{8}$/', $date)) {
            $date = substr($date, 0, 4).'-'.substr($date, 4, 2).'-'.substr($date, 6, 2);
        }

        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable) {
            return $date;
        }
    }

    private function urlOrNull(mixed $value): ?string
    {
        $url = $this->nullableString($value);

        return $url !== null && filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }

    private function newHotel(): Hotel
    {
        $hotel = new Hotel;
        $hotel->type = Hotel::CONTENT_TYPE;

        return $hotel;
    }
}
