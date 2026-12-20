<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Members can save places and see them in their account.
 */
class FavoriteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(NormalizeTrailingSlash::class);
    }

    private function place(array $attributes = []): Content
    {
        return Content::query()->create(array_merge([
            'type' => 'restaurant',
            'title' => 'Favorite Test Bistro',
            'slug' => 'favorite-test-bistro',
            'status' => 'publish',
            'excerpt' => 'A test restaurant for favorites.',
        ], $attributes));
    }

    private function member(string $email = 'favorite-member@example.com'): User
    {
        return User::factory()->create(['email' => $email]);
    }

    public function test_guests_cannot_favorite_a_place(): void
    {
        $place = $this->place();

        $this->post(route('favorites.toggle', $place->id))->assertRedirect(route('account.login'));

        $this->assertDatabaseMissing('favorites', ['content_id' => $place->id]);
    }

    public function test_members_can_add_and_remove_a_favorite(): void
    {
        $member = $this->member();
        $place = $this->place();
        $this->actingAs($member);

        $this->post(route('favorites.toggle', $place->id))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('favorites', ['user_id' => $member->id, 'content_id' => $place->id]);
        $this->assertSame(1, Favorite::query()->where('user_id', $member->id)->where('content_id', $place->id)->count());

        $this->post(route('favorites.toggle', $place->id))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('favorites', ['user_id' => $member->id, 'content_id' => $place->id]);
    }

    public function test_non_favoritable_content_returns_404(): void
    {
        $page = $this->place([
            'type' => 'page',
            'title' => 'Favorite Test Page',
            'slug' => 'favorite-test-page',
        ]);

        $this->actingAs($this->member())
            ->post(route('favorites.toggle', $page->id))
            ->assertNotFound();

        $this->assertDatabaseMissing('favorites', ['content_id' => $page->id]);
    }

    public function test_unpublished_places_cannot_be_favorited(): void
    {
        $draft = $this->place([
            'title' => 'Favorite Draft Place',
            'slug' => 'favorite-draft-place',
            'status' => 'draft',
        ]);

        $this->actingAs($this->member())
            ->post(route('favorites.toggle', $draft->id))
            ->assertNotFound();

        $this->assertDatabaseMissing('favorites', ['content_id' => $draft->id]);
    }

    public function test_favorites_page_lists_only_the_signed_in_members_saved_places(): void
    {
        $member = $this->member('favorites-owner@example.com');
        $other = $this->member('favorites-other@example.com');
        $ownPlace = $this->place(['title' => 'Own Favorite Place', 'slug' => 'own-favorite-place']);
        $otherPlace = $this->place(['title' => 'Other Favorite Place', 'slug' => 'other-favorite-place']);

        Favorite::factory()->create(['user_id' => $member->id, 'content_id' => $ownPlace->id]);
        Favorite::factory()->create(['user_id' => $other->id, 'content_id' => $otherPlace->id]);

        $this->actingAs($member)
            ->get(route('account.favorites'))
            ->assertOk()
            ->assertSee('Own Favorite Place')
            ->assertDontSee('Other Favorite Place');
    }

    public function test_place_page_shows_the_favorite_button_state(): void
    {
        $member = $this->member('favorite-button@example.com');
        $place = $this->place(['title' => 'Button State Bistro', 'slug' => 'button-state-bistro']);

        $this->get($place->urlPath())
            ->assertOk()
            ->assertSee('Sign in to save')
            ->assertSee('Been here? Leave a review');

        $this->actingAs($member)->get($place->urlPath())
            ->assertOk()
            ->assertSee('Save to favorites');

        $this->actingAs($member)->post(route('favorites.toggle', $place->id));

        $this->actingAs($member)->get($place->urlPath())
            ->assertOk()
            ->assertSee('Saved to favorites');
    }
}
