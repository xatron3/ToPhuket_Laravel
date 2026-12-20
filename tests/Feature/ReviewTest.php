<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Member reviews on place pages and admin moderation.
 */
class ReviewTest extends TestCase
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
            'title' => 'Review Test Kitchen',
            'slug' => 'review-test-kitchen',
            'status' => 'publish',
            'excerpt' => 'A test restaurant for reviews.',
        ], $attributes));
    }

    private function member(string $email = 'review-member@example.com'): User
    {
        return User::factory()->create(['email' => $email]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email' => 'review-admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function reviewPayload(array $overrides = []): array
    {
        return array_merge([
            'rating' => 5,
            'title' => 'Excellent dinner',
            'body' => 'We had a wonderful evening and would happily come back.',
        ], $overrides);
    }

    public function test_guests_cannot_submit_reviews(): void
    {
        $place = $this->place();

        $this->post(route('reviews.store', $place->id), $this->reviewPayload())
            ->assertRedirect(route('account.login'));

        $this->assertDatabaseMissing('reviews', ['content_id' => $place->id]);
    }

    public function test_review_form_starts_empty_and_is_not_prefilled_with_page_html(): void
    {
        $place = $this->place([
            'content' => '<p>PAGE_BODY_MARKER</p><p>Editorial restaurant copy.</p>',
        ]);

        $member = $this->member();
        $response = $this->actingAs($member)->get($place->urlPath())->assertOk();
        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression('/<textarea[^>]*id="review-body"[^>]*>(.*?)<\/textarea>/s', $html);
        preg_match('/<textarea[^>]*id="review-body"[^>]*>(.*?)<\/textarea>/s', $html, $matches);
        $this->assertSame('', $matches[1], 'The review textarea must start empty, not contain page HTML.');
        $this->assertMatchesRegularExpression('/<input[^>]*id="review-title"[^>]*value=""[^>]*>/', $html);
        $this->assertSame(0, substr_count($html, 'review-star peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15 is-active'));
    }

    public function test_editing_a_review_prefills_its_text_and_highlights_all_selected_stars(): void
    {
        $member = $this->member();
        $place = $this->place();
        Review::factory()->forContent($place)->create([
            'user_id' => $member->id,
            'rating' => 3,
            'title' => 'Three star visit',
            'body' => 'A pleasant lunch with quick service.',
        ]);

        $response = $this->actingAs($member)->get($place->urlPath())->assertOk();
        $html = (string) $response->getContent();

        $this->assertSame(3, substr_count($html, 'review-star peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15 is-active'));
        $this->assertStringContainsString('value="Three star visit"', $html);
        $this->assertStringContainsString('>A pleasant lunch with quick service.</textarea>', $html);
    }

    public function test_members_can_submit_a_review_that_publishes_automatically(): void
    {
        $member = $this->member();
        $place = $this->place();

        $this->actingAs($member)
            ->from($place->urlPath())
            ->post(route('reviews.store', $place->id), $this->reviewPayload())
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'content_id' => $place->id,
            'user_id' => $member->id,
            'source' => Review::SOURCE_SITE,
            'status' => Review::STATUS_APPROVED,
            'rating' => 5,
            'title' => 'Excellent dinner',
        ]);

        $this->get($place->urlPath())
            ->assertOk()
            ->assertSee('Excellent dinner')
            ->assertSee('We had a wonderful evening')
            ->assertSee('5.0');
    }

    public function test_review_validation_rejects_invalid_values(): void
    {
        $member = $this->member();
        $place = $this->place();

        $this->actingAs($member)
            ->post(route('reviews.store', $place->id), [
                'rating' => 6,
                'title' => str_repeat('a', 200),
                'body' => 'short',
            ])->assertSessionHasErrors(['rating', 'title', 'body']);

        $this->assertDatabaseMissing('reviews', ['content_id' => $place->id]);
    }

    public function test_members_cannot_submit_a_second_review_for_the_same_place(): void
    {
        $member = $this->member();
        $place = $this->place();

        Review::factory()->forContent($place)->create([
            'user_id' => $member->id,
            'rating' => 4,
            'title' => 'First review',
        ]);

        $this->actingAs($member)
            ->post(route('reviews.store', $place->id), $this->reviewPayload())
            ->assertSessionHas('error');

        $this->assertSame(1, Review::query()->where('user_id', $member->id)->where('content_id', $place->id)->count());
    }

    public function test_reviews_wait_for_moderation_when_auto_approve_is_disabled(): void
    {
        config(['members.reviews.auto_approve' => false]);
        $member = $this->member();
        $place = $this->place();

        $this->actingAs($member)
            ->post(route('reviews.store', $place->id), $this->reviewPayload())
            ->assertSessionHas('status');

        $review = Review::query()->where('content_id', $place->id)->firstOrFail();
        $this->assertSame(Review::STATUS_PENDING, $review->status);

        $this->actingAs($member)->get($place->urlPath())
            ->assertOk()
            ->assertSee('Pending')
            ->assertSee('Only you can see this while it waits for moderation.');

        $this->post(route('account.logout'));

        $this->get($place->urlPath())
            ->assertOk()
            ->assertSee('No reviews yet')
            ->assertDontSee('We had a wonderful evening');
    }

    public function test_members_can_update_their_own_review(): void
    {
        $member = $this->member();
        $place = $this->place();
        $review = Review::factory()->forContent($place)->create([
            'user_id' => $member->id,
            'rating' => 3,
            'title' => 'Old title',
        ]);

        $this->actingAs($member)
            ->from($place->urlPath())
            ->put(route('reviews.update', $review), $this->reviewPayload([
                'rating' => 4,
                'title' => 'Updated title',
                'body' => 'Updated review body with more detail.',
            ]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $review->refresh();
        $this->assertSame(4, $review->rating);
        $this->assertSame('Updated title', $review->title);
        $this->assertSame('Updated review body with more detail.', $review->body);
        $this->assertSame(Review::STATUS_APPROVED, $review->status);
    }

    public function test_members_cannot_update_or_delete_another_members_review(): void
    {
        $owner = $this->member('review-owner@example.com');
        $other = $this->member('review-other@example.com');
        $place = $this->place();
        $review = Review::factory()->forContent($place)->create([
            'user_id' => $owner->id,
            'rating' => 5,
            'title' => 'Owner review',
        ]);

        $this->actingAs($other)
            ->put(route('reviews.update', $review), $this->reviewPayload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        $review->refresh();
        $this->assertSame('Owner review', $review->title);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_members_can_delete_their_own_review(): void
    {
        $member = $this->member();
        $place = $this->place();
        $review = Review::factory()->forContent($place)->create([
            'user_id' => $member->id,
        ]);

        $this->actingAs($member)
            ->delete(route('reviews.destroy', $review))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_approved_external_reviews_are_shown_with_their_source(): void
    {
        $place = $this->place();

        Review::factory()->forContent($place)->create([
            'user_id' => null,
            'source' => Review::SOURCE_GOOGLE,
            'external_id' => 'places/review-visible',
            'author_name' => 'Google Traveller',
            'rating' => 4,
            'title' => null,
            'body' => 'Imported Google review text.',
            'status' => Review::STATUS_APPROVED,
        ]);

        Review::factory()->forContent($place)->create([
            'user_id' => null,
            'source' => Review::SOURCE_GOOGLE,
            'external_id' => 'places/review-rejected',
            'author_name' => 'Hidden Google Traveller',
            'body' => 'This external review is rejected.',
            'status' => Review::STATUS_REJECTED,
        ]);

        $this->get($place->urlPath())
            ->assertOk()
            ->assertSee('Google Traveller')
            ->assertSee('Imported Google review text.')
            ->assertSee('Google')
            ->assertDontSee('Hidden Google Traveller')
            ->assertDontSee('This external review is rejected.');
    }

    public function test_admin_can_approve_reject_and_delete_reviews(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $place = $this->place();
        $review = Review::factory()->forContent($place)->pending()->create([
            'user_id' => $member->id,
            'title' => 'Moderation Queue Review',
        ]);

        $this->actingAs($admin)->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Moderation Queue Review');

        $this->actingAs($admin)
            ->put(route('admin.reviews.status', $review->id), ['status' => Review::STATUS_APPROVED])
            ->assertRedirect();
        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.reviews.status', $review->id), ['status' => Review::STATUS_REJECTED])
            ->assertRedirect();
        $this->assertSame(Review::STATUS_REJECTED, $review->fresh()->status);

        $this->actingAs($admin)
            ->delete(route('admin.reviews.destroy', $review->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_reviews_index_filters_by_status(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $place = $this->place();

        Review::factory()->forContent($place)->create(['user_id' => $member->id, 'title' => 'Approved Seed Review']);
        Review::factory()->forContent($place)->pending()->create(['user_id' => null, 'source' => Review::SOURCE_GOOGLE, 'external_id' => 'places/pending-filter', 'title' => 'Pending Seed Review', 'author_name' => 'Filter Tester']);

        $this->actingAs($admin)->get(route('admin.reviews.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending Seed Review')
            ->assertDontSee('Approved Seed Review');
    }

    public function test_members_cannot_access_review_moderation(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.reviews.google.index'))->assertForbidden();
    }
}
