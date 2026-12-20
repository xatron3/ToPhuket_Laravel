<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Public member accounts: registration, sign-in, profile and password reset.
 */
class MemberAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // The canonical trailing-slash redirect is covered by SiteTest; the
        // test client strips slashes from relative URLs, so disable it here.
        $this->withoutMiddleware(NormalizeTrailingSlash::class);
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'member-test@example.com',
            'registration_source' => 'web',
        ], $attributes));
    }

    public function test_guests_are_redirected_to_the_member_login_from_account_pages(): void
    {
        $this->get('/account')->assertRedirect(route('account.login'));
        $this->get('/account/favorites')->assertRedirect(route('account.login'));
        $this->get('/account/reviews')->assertRedirect(route('account.login'));

        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_new_members_can_register_and_are_signed_in(): void
    {
        $this->post(route('account.register.store'), [
            'name' => 'New Member',
            'email' => 'new-member@example.com',
            'password' => 'member-secret-1',
            'password_confirmation' => 'member-secret-1',
        ])->assertRedirect(route('account.index'));

        $user = User::query()->where('email', 'new-member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('New Member', $user->name);
        $this->assertSame('web', $user->registration_source);
        $this->assertFalse($user->isAdmin());
        $this->assertSame(1, (int) $user->login_count);
        $this->assertNotNull($user->last_login_at);
        $this->assertTrue(Hash::check('member-secret-1', $user->password));

        $this->get(route('account.index'))->assertOk()->assertSee('My account');
    }

    public function test_registration_rejects_a_duplicate_email_and_short_password(): void
    {
        $this->member(['email' => 'taken@example.com']);

        $this->post(route('account.register.store'), [
            'name' => 'Duplicate Member',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertSame(1, User::query()->where('email', 'taken@example.com')->count());
    }

    public function test_members_can_sign_in_and_sign_out(): void
    {
        $user = $this->member();

        $this->post(route('account.login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame(1, (int) $user->login_count);
        $this->assertNotNull($user->last_login_at);

        $this->post(route('account.logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->member();

        $this->post(route('account.login.store'), [
            'email' => $user->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_google_only_accounts_cannot_sign_in_with_a_password(): void
    {
        $user = $this->member(['email' => 'google-only@example.com']);
        $user->forceFill(['password' => null, 'registration_source' => 'google'])->save();

        $this->post(route('account.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_members_can_update_their_profile_and_password(): void
    {
        $user = $this->member();
        $this->actingAs($user);

        $this->put(route('account.profile.update'), [
            'name' => 'Renamed Member',
            'email' => 'renamed-member@example.com',
        ])->assertRedirect(route('account.index'));

        $user->refresh();
        $this->assertSame('Renamed Member', $user->name);
        $this->assertSame('renamed-member@example.com', $user->email);

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'new-member-secret',
            'password_confirmation' => 'new-member-secret',
        ])->assertRedirect(route('account.index'));

        $this->assertTrue(Hash::check('new-member-secret', $user->fresh()->password));
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->member();
        $this->actingAs($user);

        $this->put(route('account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-member-secret',
            'password_confirmation' => 'new-member-secret',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_google_only_members_can_set_a_first_password_without_a_current_password(): void
    {
        $user = $this->member(['email' => 'google-first-password@example.com']);
        $user->forceFill(['password' => null, 'registration_source' => 'google'])->save();
        $this->actingAs($user);

        $this->put(route('account.password.update'), [
            'password' => 'first-password-123',
            'password_confirmation' => 'first-password-123',
        ])->assertRedirect(route('account.index'));

        $user->refresh();
        $this->assertTrue($user->hasPassword());
        $this->assertTrue(Hash::check('first-password-123', $user->password));
    }

    public function test_members_can_request_and_complete_a_password_reset(): void
    {
        Notification::fake();
        $user = $this->member();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'reset-secret-123',
            'password_confirmation' => 'reset-secret-123',
        ])->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('reset-secret-123', $user->fresh()->password));
    }

    public function test_password_reset_rejects_an_invalid_token(): void
    {
        $user = $this->member();

        $this->post(route('password.store'), [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'reset-secret-123',
            'password_confirmation' => 'reset-secret-123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_member_activity_is_tracked_while_browsing(): void
    {
        $user = $this->member();
        $user->forceFill(['last_seen_at' => null])->save();
        $this->actingAs($user);

        $this->get(route('account.index'))->assertOk();

        $this->assertNotNull($user->fresh()->last_seen_at);
    }
}
