<?php

namespace App\Services\Account;

use App\Models\SocialAccount;
use App\Models\User;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

/**
 * Resolves a Google sign-in to a ToPhuket member account and links Google
 * identities to existing email/password accounts.
 */
class GoogleAccountService
{
    public function configured(): bool
    {
        return trim((string) config('services.google.client_id')) !== ''
            && trim((string) config('services.google.client_secret')) !== '';
    }

    /**
     * Find or create the member for a Google identity.
     */
    public function resolveUser(SocialiteUser $googleUser): User
    {
        $providerId = trim((string) $googleUser->getId());

        if ($providerId === '') {
            throw new RuntimeException('Google did not return an account identifier.');
        }

        $account = SocialAccount::query()
            ->where('provider', SocialAccount::PROVIDER_GOOGLE)
            ->where('provider_id', $providerId)
            ->with('user')
            ->first();

        if ($account?->user) {
            $user = $account->user;
            $this->refreshAccount($account, $googleUser);
            $this->syncEmail($user, $googleUser);

            return $user;
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $raw = is_array($googleUser->getRaw()) ? $googleUser->getRaw() : [];
        $verified = ($raw['email_verified'] ?? true) !== false;

        if ($email === '' || ! $verified) {
            throw new RuntimeException('Google did not return a verified email address.');
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $user = new User;
            $user->forceFill([
                'name' => trim((string) $googleUser->getName()) ?: (string) strstr($email, '@', true),
                'email' => $email,
                'password' => null,
                'email_verified_at' => now(),
                'registration_source' => 'google',
                'is_admin' => false,
                'is_author' => false,
            ])->save();
        }

        $this->connect($user, $googleUser);

        return $user;
    }

    /**
     * Link a Google identity to an existing member account.
     */
    public function connect(User $user, SocialiteUser $googleUser): SocialAccount
    {
        $providerId = trim((string) $googleUser->getId());

        if ($providerId === '') {
            throw new RuntimeException('Google did not return an account identifier.');
        }

        $existing = SocialAccount::query()
            ->where('provider', SocialAccount::PROVIDER_GOOGLE)
            ->where('provider_id', $providerId)
            ->first();

        if ($existing && (int) $existing->user_id !== (int) $user->getKey()) {
            throw new RuntimeException('This Google account is already linked to another ToPhuket account.');
        }

        $account = SocialAccount::query()->firstOrNew([
            'user_id' => $user->getKey(),
            'provider' => SocialAccount::PROVIDER_GOOGLE,
        ]);

        $account->fill([
            'provider_id' => $providerId,
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'avatar_url' => $googleUser->getAvatar(),
        ])->save();

        return $account;
    }

    private function refreshAccount(SocialAccount $account, SocialiteUser $googleUser): void
    {
        $account->fill([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'avatar_url' => $googleUser->getAvatar(),
        ])->save();
    }

    private function syncEmail(User $user, SocialiteUser $googleUser): void
    {
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '' || strtolower((string) $user->email) === $email) {
            return;
        }

        $taken = User::query()->where('email', $email)->where('id', '!=', $user->getKey())->exists();

        if (! $taken) {
            $user->email = $email;
            $user->save();
        }
    }
}
