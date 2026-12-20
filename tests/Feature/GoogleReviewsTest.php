<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * Importing external Google Places reviews.
 */
class GoogleReviewsTest extends TestCase
{
    use DatabaseTransactions;

    private function place(array $attributes = []): Content
    {
        return Content::query()->create(array_merge([
            'type' => 'restaurant',
            'title' => 'Google Review Bistro',
            'slug' => 'google-review-bistro',
            'status' => 'publish',
        ], $attributes));
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email' => 'google-reviews-admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function enableGooglePlaces(): void
    {
        config([
            'members.google_places.key' => 'test-places-key',
            'members.google_places.endpoint' => 'https://places.googleapis.com/v1/places',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function placesResponse(string $placeId, string $author = 'Google Fan'): array
    {
        return [
            'rating' => 4.5,
            'userRatingCount' => 2,
            'reviews' => [
                [
                    'name' => "places/{$placeId}/reviews/valid-one",
                    'rating' => 5,
                    'publishTime' => '2026-11-01T10:00:00Z',
                    'text' => ['text' => 'Amazing food and friendly staff.', 'languageCode' => 'en'],
                    'authorAttribution' => [
                        'displayName' => $author,
                        'uri' => 'https://maps.google.com/contrib/1',
                        'photoUri' => 'https://example.com/photo.jpg',
                    ],
                ],
                [
                    'name' => "places/{$placeId}/reviews/invalid",
                    'rating' => 0,
                    'text' => ['text' => 'Invalid rating should be skipped.'],
                ],
            ],
        ];
    }

    public function test_the_sync_command_fails_without_a_places_api_key(): void
    {
        config(['members.google_places.key' => null]);

        $this->artisan('reviews:sync-google')
            ->expectsOutputToContain('GOOGLE_PLACES_API_KEY')
            ->assertFailed();
    }

    public function test_admin_can_sync_google_reviews_and_store_the_place_id(): void
    {
        $this->enableGooglePlaces();
        Http::preventStrayRequests();
        Http::fake([
            'https://places.googleapis.com/v1/places/ChIJ-import-test' => Http::response($this->placesResponse('ChIJ-import-test')),
        ]);

        $admin = $this->admin();
        $place = $this->place();

        $this->actingAs($admin)
            ->from(route('admin.reviews.google.index'))
            ->post(route('admin.reviews.google.sync', $place->id), ['place_id' => 'ChIJ-import-test'])
            ->assertRedirect(route('admin.reviews.google.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'content_id' => $place->id,
            'source' => Review::SOURCE_GOOGLE,
            'external_id' => 'places/ChIJ-import-test/reviews/valid-one',
            'author_name' => 'Google Fan',
            'rating' => 5,
            'body' => 'Amazing food and friendly staff.',
            'status' => Review::STATUS_APPROVED,
            'user_id' => null,
        ]);
        $this->assertSame(1, Review::query()->where('content_id', $place->id)->where('source', Review::SOURCE_GOOGLE)->count());
        $this->assertDatabaseHas('content_meta', ['content_id' => $place->id, 'name' => 'google_place_id', 'value' => 'ChIJ-import-test']);
        $this->assertDatabaseHas('content_meta', ['content_id' => $place->id, 'name' => 'google_reviews_synced_at']);

        // A second sync updates the existing review instead of duplicating it.
        $this->actingAs($admin)
            ->post(route('admin.reviews.google.sync', $place->id), ['place_id' => 'ChIJ-import-test'])
            ->assertSessionHas('status');

        $this->assertSame(1, Review::query()->where('content_id', $place->id)->where('source', Review::SOURCE_GOOGLE)->count());
    }

    public function test_admin_can_remove_a_stored_place_id(): void
    {
        $this->enableGooglePlaces();
        $admin = $this->admin();
        $place = $this->place();
        $place->meta()->create(['name' => 'google_place_id', 'value' => 'ChIJ-remove-me']);

        $this->actingAs($admin)
            ->post(route('admin.reviews.google.sync', $place->id), ['place_id' => ''])
            ->assertRedirect();

        $this->assertDatabaseMissing('content_meta', ['content_id' => $place->id, 'name' => 'google_place_id']);
    }

    public function test_sync_command_imports_reviews_for_every_linked_place(): void
    {
        $this->enableGooglePlaces();
        Http::preventStrayRequests();
        Http::fake([
            'https://places.googleapis.com/v1/places/ChIJ-command-one' => Http::response($this->placesResponse('ChIJ-command-one', 'First Google Fan')),
            'https://places.googleapis.com/v1/places/ChIJ-command-two' => Http::response($this->placesResponse('ChIJ-command-two', 'Second Google Fan')),
        ]);

        $first = $this->place(['title' => 'Command Place One', 'slug' => 'command-place-one']);
        $second = $this->place(['title' => 'Command Place Two', 'slug' => 'command-place-two']);
        $first->meta()->create(['name' => 'google_place_id', 'value' => 'ChIJ-command-one']);
        $second->meta()->create(['name' => 'google_place_id', 'value' => 'ChIJ-command-two']);

        $this->artisan('reviews:sync-google')->assertSuccessful();

        $this->assertDatabaseHas('reviews', ['content_id' => $first->id, 'source' => Review::SOURCE_GOOGLE, 'author_name' => 'First Google Fan']);
        $this->assertDatabaseHas('reviews', ['content_id' => $second->id, 'source' => Review::SOURCE_GOOGLE, 'author_name' => 'Second Google Fan']);
    }

    public function test_google_places_failure_is_reported_to_the_admin(): void
    {
        $this->enableGooglePlaces();
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://places.googleapis.com/v1/places/ChIJ-broken' => Http::response(['error' => 'boom'], 500),
        ]);

        $admin = $this->admin();
        $place = $this->place();

        $this->actingAs($admin)
            ->post(route('admin.reviews.google.sync', $place->id), ['place_id' => 'ChIJ-broken'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('reviews', ['content_id' => $place->id, 'source' => Review::SOURCE_GOOGLE]);
    }

    public function test_admin_google_reviews_page_renders_and_reports_configuration_state(): void
    {
        $this->enableGooglePlaces();
        $admin = $this->admin();
        $this->place(['title' => 'Page Render Place', 'slug' => 'page-render-place']);

        $this->actingAs($admin)
            ->get(route('admin.reviews.google.index', ['q' => 'Page Render Place']))
            ->assertOk()
            ->assertSee('Google reviews')
            ->assertSee('Page Render Place');

        config(['members.google_places.key' => null]);

        $this->actingAs($admin)
            ->get(route('admin.reviews.google.index', ['q' => 'Page Render Place']))
            ->assertOk()
            ->assertSee('GOOGLE_PLACES_API_KEY');
    }
}
