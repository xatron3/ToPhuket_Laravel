<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

/**
 * "Continue with Google": sign-up, sign-in, account linking and unlinking.
 */
class GoogleAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Member pages are tested without the canonical trailing-slash redirect
        // (covered by SiteTest), because the test client strips trailing slashes.
        $this->withoutMiddleware(NormalizeTrailingSlash::class);
    }

    private function enableGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function fakeGoogleUser(string $id, string $email, string $name, array $raw = []): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn($id);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getName')->andReturn($name);
        $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/google-avatar.jpg');
        $googleUser->shouldReceive('getRaw')->andReturn(array_merge(['email_verified' => true], $raw));

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_callback_creates_a_member_account_and_links_google(): void
    {
        $this->enableGoogle();
        $this->fakeGoogleUser('google-id-123', 'google-member@example.com', 'Google Member');

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.index'));

        $user = User::query()->where('email', 'google-member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Google Member', $user->name);
        $this->assertSame('google', $user->registration_source);
        $this->assertNull($user->password);
        $this->assertFalse($user->isAdmin());
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, (int) $user->login_count);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-id-123',
            'email' => 'google-member@example.com',
        ]);
    }

    public function test_google_callback_signs_in_a_returning_google_member(): void
    {
        $this->enableGoogle();
        $this->fakeGoogleUser('google-id-returning', 'returning@example.com', 'Returning Member');

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.index'));
        $user = User::query()->where('email', 'returning@example.com')->firstOrFail();
        $this->post(route('account.logout'));

        $this->fakeGoogleUser('google-id-returning', 'returning@example.com', 'Returning Member');

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::query()->where('email', 'returning@example.com')->count());
        $this->assertSame(2, (int) $user->fresh()->login_count);
    }

    public function test_google_callback_links_google_to_an_existing_email_account(): void
    {
        $this->enableGoogle();
        $member = User::factory()->create([
            'email' => 'existing@example.com',
            'registration_source' => 'web',
        ]);
        $this->fakeGoogleUser('google-id-linked', 'existing@example.com', 'Existing Member');

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.index'));

        $this->assertAuthenticatedAs($member);
        $this->assertSame(1, User::query()->where('email', 'existing@example.com')->count());
        $this->assertTrue($member->fresh()->hasGoogleAccount());
        $this->assertTrue($member->fresh()->hasPassword());
    }

    public function test_google_identity_already_linked_to_another_account_cannot_be_connected(): void
    {
        $this->enableGoogle();
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        SocialAccount::factory()->create([
            'user_id' => $owner->id,
            'provider' => 'google',
            'provider_id' => 'google-id-taken',
        ]);
        $member = User::factory()->create(['email' => 'second-member@example.com']);
        $this->fakeGoogleUser('google-id-taken', 'someone-else@example.com', 'Someone Else');

        $this->actingAs($member)
            ->withSession([
                'google_oauth_intent' => 'connect',
                'google_oauth_user_id' => $member->id,
            ])
            ->get(route('auth.google.callback'))
            ->assertRedirect(route('account.login'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('social_accounts', [
            'user_id' => $member->id,
            'provider' => 'google',
            'provider_id' => 'google-id-taken',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'someone-else@example.com']);
    }

    public function test_google_callback_rejects_an_unverified_email(): void
    {
        $this->enableGoogle();
        $this->fakeGoogleUser('google-id-unverified', 'unverified@example.com', 'Unverified Member', ['email_verified' => false]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('account.login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_redirect_is_unavailable_when_credentials_are_missing(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('account.login'))
            ->assertSessionHas('error');
    }

    public function test_member_can_connect_google_from_the_account_page(): void
    {
        $this->enableGoogle();
        $member = User::factory()->create(['email' => 'connector@example.com']);
        $this->fakeGoogleUser('google-id-connect', 'connector@example.com', 'Connector');

        $this->actingAs($member)
            ->withSession([
                'google_oauth_intent' => 'connect',
                'google_oauth_user_id' => $member->id,
            ])
            ->get(route('auth.google.callback'))
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('status', 'Your Google account is connected.');

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $member->id,
            'provider' => 'google',
            'provider_id' => 'google-id-connect',
        ]);
    }

    public function test_member_with_a_password_can_disconnect_google(): void
    {
        $member = User::factory()->create(['email' => 'disconnector@example.com']);
        SocialAccount::factory()->create([
            'user_id' => $member->id,
            'provider' => 'google',
            'provider_id' => 'google-id-disconnect',
        ]);

        $this->actingAs($member)
            ->delete(route('account.google.disconnect'))
            ->assertRedirect(route('account.index'));

        $this->assertDatabaseMissing('social_accounts', ['user_id' => $member->id, 'provider' => 'google']);
    }

    public function test_google_only_member_cannot_disconnect_google_without_a_password(): void
    {
        $member = User::factory()->create(['email' => 'google-only-member@example.com']);
        $member->forceFill(['password' => null, 'registration_source' => 'google'])->save();
        SocialAccount::factory()->create([
            'user_id' => $member->id,
            'provider' => 'google',
            'provider_id' => 'google-id-locked',
        ]);

        $this->actingAs($member)
            ->delete(route('account.google.disconnect'))
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('social_accounts', ['user_id' => $member->id, 'provider' => 'google']);
    }
}
