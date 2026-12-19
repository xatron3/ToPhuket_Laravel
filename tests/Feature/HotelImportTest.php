<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Hotel;
use App\Models\Media;
use App\Models\User;
use App\Services\Admin\ContentSchema;
use App\Services\Admin\HotelPromptBuilder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Hotel prompt export / JSON import admin tool and the pending hotel ideas
 * list. Tests run inside a database transaction so the seeded content
 * database is left untouched.
 */
class HotelImportTest extends TestCase
{
    use DatabaseTransactions;

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'hotel-import-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Amari Phuket Test',
            'slug' => 'amari-phuket-test',
            'status' => 'publish',
            'excerpt' => 'A test hotel in Patong.',
            'content' => '<p>Body copy.</p><h2>Location</h2><p>In Patong.</p>',
            'published_at' => '2026-12-19T10:00:00+07:00',
            'menu_order' => 2,
            'seo_title' => 'Amari Phuket Test Review',
            'seo_description' => 'Test description.',
            'canonical_url' => 'https://tophuket.com/hotels-phuket/amari-phuket-test/',
            'robots_noindex' => false,
            'robots_nofollow' => true,
            'featured_image_id' => null,
            'meta' => [
                'hotel_tagline' => 'Test tagline',
                'hotel_star_rating' => '4 stars',
                'hotel_price_band' => 'Mid-range',
                'hotel_property_type' => 'Resort',
                'hotel_setting' => 'Beachside',
                'hotel_price_from' => '฿4,200',
                'hotel_nearest_beach' => 'Patong Beach',
                'hotel_beach_distance' => '3 min walk',
                'hotel_airport_distance' => '45 min drive',
                'hotel_address' => '1 Test Road, Patong, Phuket, Thailand',
                'hotel_checkin_time' => '14:00',
                'hotel_checkout_time' => '12:00',
                'hotel_phone' => '+66 76 000 000',
                'hotel_email' => 'stay@example.com',
                'hotel_rooms_count' => '258 rooms',
                'hotel_opened_year' => '2001',
                'hotel_renovated_year' => '2020',
                'hotel_last_verified' => '2026-12-19',
                'hotel_website_url' => 'https://www.amari.com/phuket/',
                'hotel_booking_url' => 'https://www.booking.com/hotel/th/amari-phuket.html',
                'hotel_featured' => true,
                'hotel_why_we_like' => '<ul><li>Sea views</li></ul>',
                'hotel_good_to_know' => '<ul><li>Busy road</li></ul>',
                'hotel_amenities' => ['Free WiFi', 'Wi-Fi', 'Swimming pool', 'Air conditioning', 'Fitness centre', 'Mystery facility'],
                'hotel_best_for' => ['Couples', 'Beach lovers'],
                'hotel_sources' => [
                    'https://www.booking.com/hotel/th/amari-phuket.html',
                    'https://www.amari.com/phuket/',
                ],
                'city' => ['Patong'],
                'latitude' => '7.896',
                'longitude' => '98.296',
                'location_text' => '<p>Near the beach.</p>',
                'hotel_gallery' => [],
            ],
            'rooms' => [
                [
                    'name' => 'Deluxe Room',
                    'description' => 'Sea view.',
                    'occupancy' => '2 adults',
                    'size' => '40 sqm',
                    'price' => '฿4,200 / night',
                ],
                [
                    'name' => 'Suite',
                    'description' => 'Larger.',
                    'occupancy' => '3 adults',
                    'size' => '80 sqm',
                    'price' => '',
                ],
            ],
            'faqs' => [
                ['question' => 'Is it on the beach?', 'answer' => '<p>Yes.</p>'],
                ['question' => 'Is breakfast included?', 'answer' => '<p>It depends on the rate.</p>'],
            ],
        ], $overrides);
    }

    /**
     * @return array<int, string>
     */
    protected function hotelMetaNames(): array
    {
        $hotel = new Hotel;
        $hotel->type = Hotel::CONTENT_TYPE;

        return array_values(array_filter(
            array_keys(ContentSchema::fieldsFor($hotel)),
            static fn (string $name) => ! preg_match('/^hotel_room_\d+_/', $name)
        ));
    }

    public function test_guests_are_redirected_to_the_admin_login_from_the_hotel_import_tool(): void
    {
        $this->get(route('admin.hotels.import'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.hotels.import.store'), ['payload' => '{}'])->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_non_admin_users_are_forbidden_from_the_hotel_import_tool(): void
    {
        $user = User::factory()->create(['email' => 'hotel-import-author@example.com']);

        $this->actingAs($user)->get(route('admin.hotels.import'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.hotels.import.store'), ['payload' => '{}'])->assertForbidden();
    }

    public function test_hotel_idea_list_has_over_100_unique_hotels_saved_in_known_city_areas(): void
    {
        $ideas = collect(config('hotel_ideas', []));
        $citySlugs = City::query()->pluck('slug')->all();
        $hotelSlugs = Hotel::query()->pluck('slug')->all();
        $ideaSlugs = $ideas->map(fn (array $idea) => Str::slug((string) $idea['name']));

        $this->assertGreaterThanOrEqual(100, $ideas->count());
        $this->assertSame($ideaSlugs->count(), $ideaSlugs->unique()->count());
        $this->assertSame([], $ideaSlugs->intersect($hotelSlugs)->values()->all());

        foreach ($ideas as $idea) {
            $this->assertContains($idea['area'], $citySlugs);
            $this->assertContains($idea['type'], ['resort', 'hotel', 'boutique', 'apartment']);
            $this->assertGreaterThanOrEqual(2, $idea['stars']);
            $this->assertLessThanOrEqual(5, $idea['stars']);
        }
    }

    public function test_admin_prompt_page_renders_the_idea_list_and_a_generated_prompt(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.hotels.import'))
            ->assertOk()
            ->assertSee('Hotel prompt export &amp; import', false)
            ->assertSee('Pending hotel ideas')
            ->assertSee('Avista Hideaway Phuket Patong')
            ->assertSee('Create prompt');

        $this->get(route('admin.hotels.import', ['hotel' => 'Avista Hideaway Phuket Patong', 'area' => 'patong']))
            ->assertOk()
            ->assertSee('ChatGPT prompt for Avista Hideaway Phuket Patong')
            ->assertSee('ALWAYS include meta.hotel_booking_url', false)
            ->assertSee('https://www.booking.com/hotel/th/', false)
            ->assertSee('JSON SCHEMA', false);
    }

    public function test_prompt_and_schema_include_every_hotel_field_and_the_booking_com_rule(): void
    {
        $builder = app(HotelPromptBuilder::class);
        $prompt = $builder->build('Amari Phuket', 'patong');
        $example = $builder->exampleJson('Amari Phuket', 'patong');
        $metaNames = $this->hotelMetaNames();

        $this->assertSame([
            'title', 'slug', 'status', 'excerpt', 'content', 'published_at', 'menu_order',
            'seo_title', 'seo_description', 'canonical_url', 'robots_noindex', 'robots_nofollow',
            'featured_image_id', 'meta', 'rooms', 'faqs',
        ], array_keys($example));
        $this->assertSame($metaNames, array_keys($example['meta']));
        $this->assertSame(['name', 'description', 'occupancy', 'size', 'price'], array_keys($example['rooms'][0]));
        $this->assertSame(['question', 'answer'], array_keys($example['faqs'][0]));

        foreach ($metaNames as $name) {
            $this->assertStringContainsString('meta.'.$name, $prompt);
            $this->assertStringContainsString('"'.$name.'"', $prompt);
        }

        $this->assertStringContainsString('- patong = Patong', $prompt);
        $this->assertStringContainsString('"city": [', $prompt);
        $this->assertStringContainsString('"rooms": [', $prompt);
        $this->assertStringContainsString('"faqs": [', $prompt);
        $this->assertStringContainsString('ALWAYS include meta.hotel_booking_url', $prompt);
        $this->assertStringContainsString('https://www.booking.com/searchresults.html?ss=', $prompt);
        $this->assertStringContainsString('"hotel_booking_url": "https://www.booking.com/hotel/th/REPLACE-WITH-BOOKING-SLUG.html"', $prompt);
        $this->assertStringContainsString('"hotel_gallery": []', $prompt);
    }

    public function test_exporting_an_existing_hotel_includes_all_fields_rooms_and_faqs(): void
    {
        $builder = app(HotelPromptBuilder::class);
        $hotel = Hotel::query()->where('slug', 'the-nai-harn-phuket')->with(['meta', 'faqs'])->firstOrFail();
        $export = $builder->exportHotel($hotel);

        $this->assertSame([
            'id', 'title', 'slug', 'status', 'excerpt', 'content', 'published_at', 'menu_order',
            'seo_title', 'seo_description', 'canonical_url', 'robots_noindex', 'robots_nofollow',
            'featured_image_id', 'meta', 'rooms', 'faqs',
        ], array_keys($export));
        $this->assertSame($this->hotelMetaNames(), array_keys($export['meta']));
        $this->assertSame($hotel->id, $export['id']);
        $this->assertSame('The Nai Harn, Phuket', $export['title']);
        $this->assertContains('nai-harn', $export['meta']['city']);
        $this->assertSame($hotel->rooms(), $export['rooms']);
        $this->assertCount($hotel->faqs()->count(), $export['faqs']);
        $this->assertSame('https://www.thenaiharn.com/', $export['meta']['hotel_website_url']);

        $prompt = $builder->build('', '', '', $hotel);

        $this->assertStringContainsString('EXISTING HOTEL JSON', $prompt);
        $this->assertStringContainsString('"id": '.$hotel->id, $prompt);
        $this->assertStringContainsString('"hotel_tagline": "A romantic beachfront retreat', $prompt);
    }

    public function test_prompt_page_can_export_an_existing_hotel_for_editing(): void
    {
        $this->actingAs($this->admin());
        $hotel = Hotel::query()->where('slug', 'ibis-phuket-patong')->firstOrFail();

        $this->get(route('admin.hotels.import', ['existing' => $hotel->id]))
            ->assertOk()
            ->assertSee('Updating existing hotel: ibis Phuket Patong')
            ->assertSee('EXISTING HOTEL JSON', false)
            ->assertSee('"id": '.$hotel->id);

        $this->get(route('admin.contents.edit', ['hotel', $hotel->id]))
            ->assertOk()
            ->assertSee('Open prompt builder');
    }

    public function test_admin_can_import_fenced_chatgpt_json_and_create_a_hotel_with_all_fields(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $fenced = "```json\n".json_encode($this->payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n```";

        $response = $this->post(route('admin.hotels.import.store'), ['payload' => $fenced]);

        $response->assertSessionHasNoErrors();
        $hotel = Hotel::query()->where('slug', 'amari-phuket-test')->firstOrFail();
        $response->assertRedirect(route('admin.contents.edit', ['hotel', $hotel->id]));
        $response->assertSessionHas('status', 'Created "Amari Phuket Test" from the pasted JSON. Attach the featured image and gallery below.');

        $this->assertSame($admin->id, $hotel->author_id);
        $this->assertSame('publish', $hotel->status);
        $this->assertSame('A test hotel in Patong.', $hotel->excerpt);
        $this->assertSame('<p>Body copy.</p><h2>Location</h2><p>In Patong.</p>', $hotel->content);
        $this->assertSame('Amari Phuket Test Review', $hotel->seo_title);
        $this->assertSame('Test description.', $hotel->seo_description);
        $this->assertSame('https://tophuket.com/hotels-phuket/amari-phuket-test/', $hotel->canonical_url);
        $this->assertFalse($hotel->robots_noindex);
        $this->assertTrue($hotel->robots_nofollow);
        $this->assertSame(2, $hotel->menu_order);
        $this->assertSame('2026-12-19', $hotel->published_at?->format('Y-m-d'));
        $this->assertNull($hotel->featured_image_id);

        $this->assertSame('Test tagline', $hotel->metaString('hotel_tagline'));
        $this->assertSame('4', $hotel->metaString('hotel_star_rating'));
        $this->assertSame('mid', $hotel->metaString('hotel_price_band'));
        $this->assertSame('resort', $hotel->metaString('hotel_property_type'));
        $this->assertSame('beachside', $hotel->metaString('hotel_setting'));
        $this->assertSame('4200', $hotel->metaString('hotel_price_from'));
        $this->assertSame('258', $hotel->metaString('hotel_rooms_count'));
        $this->assertSame('2026-12-19', $hotel->metaString('hotel_last_verified'));
        $this->assertSame('https://www.booking.com/hotel/th/amari-phuket.html', $hotel->metaString('hotel_booking_url'));
        $this->assertSame('https://www.amari.com/phuket/', $hotel->metaString('hotel_website_url'));
        $this->assertTrue($hotel->metaBool('hotel_featured'));
        $this->assertSame([913], $hotel->metaIds('city'));
        $this->assertSame(['wifi', 'pool', 'aircon', 'gym'], $hotel->metaList('hotel_amenities'));
        $this->assertSame(['couples', 'beach'], $hotel->metaList('hotel_best_for'));
        $this->assertSame("https://www.booking.com/hotel/th/amari-phuket.html\nhttps://www.amari.com/phuket/", $hotel->metaString('hotel_sources'));
        $this->assertSame('7.896', $hotel->metaString('latitude'));
        $this->assertSame('98.296', $hotel->metaString('longitude'));
        $this->assertSame('<p>Near the beach.</p>', $hotel->metaString('location_text'));
        $this->assertSame([], $hotel->galleryIds());

        $rooms = $hotel->rooms();
        $this->assertCount(2, $rooms);
        $this->assertSame('Deluxe Room', $rooms[0]['name']);
        $this->assertSame('40 sqm', $rooms[0]['size']);
        $this->assertSame('฿4,200 / night', $rooms[0]['price']);
        $this->assertSame('Suite', $rooms[1]['name']);
        $this->assertSame('', $rooms[1]['price']);

        $this->assertSame(2, $hotel->faqs()->count());
        $this->assertSame('Is breakfast included?', $hotel->faqs()->get()[1]->question);

        $this->get(route('admin.contents.edit', ['hotel', $hotel->id]))
            ->assertOk()
            ->assertSee('Amari Phuket Test')
            ->assertSee('Deluxe Room');
    }

    public function test_import_stores_a_booking_com_search_link_when_the_booking_url_is_missing(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->payload(['title' => 'Fallback Test Hotel', 'slug' => 'fallback-test-hotel']);
        $payload['meta']['hotel_booking_url'] = '';
        $payload['meta']['hotel_website_url'] = 'https://www.fallback-test-hotel.com/';
        $payload['meta']['city'] = ['kata'];

        $response = $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)]);

        $response->assertSessionHasNoErrors();
        $hotel = Hotel::query()->where('slug', 'fallback-test-hotel')->firstOrFail();
        $response->assertRedirect(route('admin.contents.edit', ['hotel', $hotel->id]));

        $this->assertSame('https://www.booking.com/searchresults.html?ss=Fallback+Test+Hotel+Kata', $hotel->metaString('hotel_booking_url'));
        $this->assertSame('https://www.fallback-test-hotel.com/', $hotel->metaString('hotel_website_url'));
        $this->assertSame([2622], $hotel->metaIds('city'));
        $this->assertSame(
            'Created "Fallback Test Hotel" from the pasted JSON. Attach the featured image and gallery below. A Booking.com search link was stored because no Booking.com property page was supplied - replace it if you find the exact page.',
            session('status')
        );
    }

    public function test_import_moves_a_non_booking_booking_url_to_the_website_and_stores_a_booking_search_link(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->payload(['title' => 'Official Site Hotel', 'slug' => 'official-site-hotel']);
        $payload['meta']['hotel_booking_url'] = 'https://www.official-site-hotel.com/';
        $payload['meta']['hotel_website_url'] = '';
        $payload['meta']['city'] = ['kata'];

        $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $hotel = Hotel::query()->where('slug', 'official-site-hotel')->firstOrFail();

        $this->assertSame('https://www.booking.com/searchresults.html?ss=Official+Site+Hotel+Kata', $hotel->metaString('hotel_booking_url'));
        $this->assertSame('https://www.official-site-hotel.com/', $hotel->metaString('hotel_website_url'));
    }

    public function test_import_unwraps_a_cj_tracking_link_into_its_booking_com_destination(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->payload(['title' => 'CJ Link Hotel', 'slug' => 'cj-link-hotel']);
        $payload['meta']['hotel_booking_url'] = 'https://www.anrdoezrs.net/click-101899632-11891539?url='.rawurlencode('https://www.booking.com/hotel/th/cj-link-hotel.html');
        $payload['meta']['hotel_website_url'] = 'https://www.cj-link-hotel.com/';
        $payload['meta']['city'] = ['kata'];

        $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $hotel = Hotel::query()->where('slug', 'cj-link-hotel')->firstOrFail();

        $this->assertSame('https://www.booking.com/hotel/th/cj-link-hotel.html', $hotel->metaString('hotel_booking_url'));
        $this->assertStringNotContainsString('Booking.com search link was stored', (string) session('status'));
    }

    public function test_import_rejects_text_that_is_not_a_json_object(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.hotels.import.store'), ['payload' => 'Here is your review: not valid JSON'])
            ->assertSessionHasErrors([
                'payload' => 'Could not read the pasted text as a JSON object. Paste only the JSON returned by ChatGPT.',
            ]);
    }

    public function test_import_rejects_a_json_object_without_a_title(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.hotels.import.store'), ['payload' => json_encode(['slug' => 'no-title-hotel'])])
            ->assertSessionHasErrors([
                'payload' => 'The JSON must include a non-empty "title" for the hotel.',
            ]);

        $this->assertDatabaseMissing('contents', ['slug' => 'no-title-hotel']);
    }

    public function test_import_rejects_unknown_city_slugs_without_creating_a_hotel(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->payload(['title' => 'Unknown City Hotel', 'slug' => 'unknown-city-hotel']);
        $payload['meta']['city'] = ['atlantis'];

        $response = $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)]);

        $response->assertSessionHasErrors('payload');
        $this->assertStringContainsString('Unknown city/area value(s): atlantis', (string) session('errors')->first('payload'));
        $this->assertDatabaseMissing('contents', ['title' => 'Unknown City Hotel']);
    }

    public function test_import_requires_a_payload(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.hotels.import.store'), ['payload' => ''])
            ->assertSessionHasErrors('payload');
    }

    public function test_import_rejects_a_duplicate_slug_and_updates_the_existing_hotel_when_the_update_flag_is_set(): void
    {
        $this->actingAs($this->admin());
        $existing = Hotel::query()->create([
            'title' => 'Existing Test Hotel',
            'slug' => 'existing-test-hotel',
            'status' => 'publish',
            'excerpt' => 'Old excerpt.',
        ]);
        $payload = $this->payload(['title' => 'Duplicate Attempt', 'slug' => 'existing-test-hotel']);
        $payload['meta']['hotel_tagline'] = 'Updated tagline';

        $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)])
            ->assertSessionHasErrors([
                'payload' => 'A hotel with the slug "existing-test-hotel" already exists (Existing Test Hotel). Open it to edit, tick "Update existing hotel", or change the slug in the JSON.',
            ]);

        $this->assertDatabaseMissing('contents', ['title' => 'Duplicate Attempt']);
        $this->assertSame('Existing Test Hotel', $existing->fresh()->title);

        $response = $this->post(route('admin.hotels.import.store'), [
            'payload' => json_encode($payload),
            'update_existing' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.contents.edit', ['hotel', $existing->id]));
        $this->assertSame('Updated "Duplicate Attempt" from the pasted JSON. Attach the featured image and gallery below.', session('status'));

        $updated = $existing->fresh();
        $this->assertSame('Duplicate Attempt', $updated->title);
        $this->assertSame('existing-test-hotel', $updated->slug);
        $this->assertSame('A test hotel in Patong.', $updated->excerpt);
        $this->assertSame('Updated tagline', $updated->metaString('hotel_tagline'));
        $this->assertSame([913], $updated->metaIds('city'));
        $this->assertSame('https://www.booking.com/hotel/th/amari-phuket.html', $updated->metaString('hotel_booking_url'));
    }

    public function test_import_updates_an_existing_hotel_by_id_and_preserves_images_rooms_faqs_and_omitted_fields(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $media = Media::query()->create(['title' => 'Hotel Photo', 'file_path' => '2026/12/hotel-photo.jpg']);
        $existing = Hotel::query()->create([
            'title' => 'Existing Test Hotel',
            'slug' => 'existing-test-hotel',
            'status' => 'publish',
            'excerpt' => 'Old excerpt.',
            'seo_title' => 'Old SEO title',
            'featured_image_id' => $media->id,
            'author_id' => $admin->id,
        ]);
        $existing->meta()->createMany([
            ['name' => 'hotel_tagline', 'value' => 'Old tagline'],
            ['name' => 'hotel_phone', 'value' => '+66 123'],
            ['name' => 'hotel_room_1_name', 'value' => 'Old Room'],
            ['name' => 'hotel_gallery', 'value' => json_encode([(string) $media->id])],
            ['name' => 'city', 'value' => json_encode(['913'])],
        ]);
        $existing->faqs()->create(['position' => 1, 'question' => 'Old question?', 'answer' => '<p>Old answer.</p>']);

        $payload = [
            'id' => $existing->id,
            'title' => 'Existing Test Hotel Updated',
            'slug' => 'existing-test-hotel',
            'featured_image_id' => null,
            'meta' => [
                'hotel_tagline' => 'New tagline',
                'hotel_booking_url' => 'https://www.booking.com/hotel/th/existing-test-hotel.html',
                'hotel_gallery' => [],
            ],
        ];

        $response = $this->post(route('admin.hotels.import.store'), ['payload' => json_encode($payload)]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.contents.edit', ['hotel', $existing->id]));
        $this->assertSame('Updated "Existing Test Hotel Updated" from the pasted JSON. Attach the featured image and gallery below.', session('status'));

        $updated = $existing->fresh();
        $this->assertSame('Existing Test Hotel Updated', $updated->title);
        $this->assertSame('existing-test-hotel', $updated->slug);
        $this->assertSame('Old excerpt.', $updated->excerpt);
        $this->assertSame('Old SEO title', $updated->seo_title);
        $this->assertSame($media->id, $updated->featured_image_id);
        $this->assertSame([$media->id], $updated->galleryIds());
        $this->assertSame('New tagline', $updated->metaString('hotel_tagline'));
        $this->assertSame('+66 123', $updated->metaString('hotel_phone'));
        $this->assertSame('Old Room', $updated->metaString('hotel_room_1_name'));
        $this->assertSame([913], $updated->metaIds('city'));
        $this->assertSame('https://www.booking.com/hotel/th/existing-test-hotel.html', $updated->metaString('hotel_booking_url'));
        $this->assertSame('Old question?', $updated->faqs()->first()->question);
        $this->assertSame(1, $updated->faqs()->count());
    }
}
