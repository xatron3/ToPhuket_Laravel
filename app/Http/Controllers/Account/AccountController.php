<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The signed-in member area: overview, profile, password and connected
 * sign-in providers.
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['socialAccounts', 'avatar']);

        $recentFavorites = $user->favoriteContents()
            ->with(['featuredImage'])
            ->orderByDesc('favorites.created_at')
            ->limit(4)
            ->get();

        $recentTrips = $user->trips()->withCount('items')->latest()->limit(3)->get();

        return view('account.index', [
            'user' => $user,
            'googleAccount' => $user->socialAccount(SocialAccount::PROVIDER_GOOGLE),
            'favoritesCount' => $user->favorites()->count(),
            'reviewsCount' => $user->reviews()->count(),
            'publishedReviewsCount' => $user->reviews()->approved()->count(),
            'tripsCount' => $user->trips()->count(),
            'recentTrips' => $recentTrips,
            'recentFavorites' => $recentFavorites,
            'seo' => SeoBuilder::simple('My account', 'Your ToPhuket favorites, reviews and account settings.', '/account/'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
        ]);

        $user->forceFill([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
        ])->save();

        return redirect()->route('account.index')->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $hadPassword = $user->hasPassword();

        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($hadPassword) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $data = $request->validate($rules);

        $user->forceFill(['password' => $data['password']])->save();

        return redirect()->route('account.index')->with(
            'status',
            $hadPassword
                ? 'Your password has been changed.'
                : 'Password set. You can now sign in with your email as well as Google.'
        );
    }

    public function disconnectGoogle(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $account = $user->socialAccount(SocialAccount::PROVIDER_GOOGLE);

        if (! $account) {
            return redirect()->route('account.index')->with('error', 'No Google account is connected.');
        }

        if (! $user->hasPassword()) {
            return redirect()->route('account.index')
                ->with('error', 'Set a password before disconnecting Google so you do not lose access to your account.');
        }

        $account->delete();

        return redirect()->route('account.index')->with('status', 'Your Google account has been disconnected.');
    }
}
