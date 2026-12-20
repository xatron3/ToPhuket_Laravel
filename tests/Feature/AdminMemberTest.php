<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Admin panel visibility into registered members and their activity.
 */
class AdminMemberTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(string $email = 'staff-admin@example.com'): User
    {
        $admin = User::factory()->create(['email' => $email]);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function place(): Content
    {
        return Content::query()->create([
            'type' => 'restaurant',
            'title' => 'Member Tracking Kitchen',
            'slug' => 'member-tracking-kitchen',
            'status' => 'publish',
        ]);
    }

    public function test_admin_users_index_shows_member_tracking_and_filters_by_role(): void
    {
        $admin = $this->admin();
        $otherStaff = $this->admin('other-staff@example.com');
        $otherStaff->forceFill(['name' => 'Other Staff Person', 'is_author' => true])->save();

        $member = User::factory()->create([
            'name' => 'Tracked Member',
            'email' => 'tracked-member@example.com',
            'registration_source' => 'google',
        ]);
        $member->forceFill([
            'login_count' => 2,
            'last_login_at' => now()->subHour(),
            'last_seen_at' => now()->subMinutes(5),
        ])->save();
        SocialAccount::factory()->create(['user_id' => $member->id, 'provider' => 'google', 'provider_id' => 'tracked-google-id']);
        $place = $this->place();
        $secondPlace = Content::query()->create([
            'type' => 'beach',
            'title' => 'Member Tracking Beach',
            'slug' => 'member-tracking-beach',
            'status' => 'publish',
        ]);
        Favorite::factory()->create(['user_id' => $member->id, 'content_id' => $place->id]);
        Favorite::factory()->create(['user_id' => $member->id, 'content_id' => $secondPlace->id]);
        Review::factory()->forContent($place)->create(['user_id' => $member->id, 'title' => 'Member Activity Review']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Tracked Member')
            ->assertSee('tracked-member@example.com')
            ->assertSee('Google sign-up')
            ->assertSee('Google')
            ->assertSee('2 favorites')
            ->assertSee('1 reviews')
            ->assertSee('2 sign-ins');

        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'member']))
            ->assertOk()
            ->assertSee('Tracked Member')
            ->assertDontSee('Other Staff Person');

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'other-staff']))
            ->assertOk()
            ->assertSee('Other Staff Person')
            ->assertDontSee('tracked-member@example.com');
    }

    public function test_admin_user_edit_page_shows_member_activity(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create([
            'name' => 'Activity Member',
            'email' => 'activity-member@example.com',
            'registration_source' => 'web',
        ]);
        $member->forceFill([
            'login_count' => 2,
            'last_login_at' => now()->subDay(),
            'last_login_ip' => '203.0.113.10',
        ])->save();
        SocialAccount::factory()->create(['user_id' => $member->id, 'provider' => 'google', 'provider_id' => 'activity-google-id']);

        $this->actingAs($admin)->get(route('admin.users.edit', $member->id))
            ->assertOk()
            ->assertSee('Member activity')
            ->assertSee('Website sign-up')
            ->assertSee('2 sign-ins')
            ->assertSee('203.0.113.10')
            ->assertSee('Google');
    }

    public function test_admin_sign_in_records_login_details(): void
    {
        $admin = $this->admin('tracking-admin@example.com');

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $admin->refresh();
        $this->assertSame(1, (int) $admin->login_count);
        $this->assertNotNull($admin->last_login_at);
        $this->assertNotNull($admin->last_seen_at);
    }

    public function test_deleting_a_member_removes_their_favorites_and_reviews(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create(['email' => 'delete-me-member@example.com']);
        $place = $this->place();
        Favorite::factory()->create(['user_id' => $member->id, 'content_id' => $place->id]);
        $review = Review::factory()->forContent($place)->create(['user_id' => $member->id]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member->id))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('favorites', ['user_id' => $member->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_dashboard_shows_member_and_review_stats(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Members')
            ->assertSee('Pending reviews')
            ->assertSee('Registered public accounts');
    }
}
