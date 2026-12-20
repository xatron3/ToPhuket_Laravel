<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\GoogleAccountService;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Throwable;

/**
 * "Continue with Google" sign-in and account linking via Laravel Socialite.
 */
class GoogleController extends Controller
{
    public function __construct(
        private readonly GoogleAccountService $accounts,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->accounts->configured()) {
            return redirect()->route('account.login')
                ->with('error', 'Google sign-in is not configured yet. Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env.');
        }

        $connect = $request->boolean('connect') && $request->user() !== null;
        $request->session()->put('google_oauth_intent', $connect ? 'connect' : 'login');

        if ($connect) {
            $request->session()->put('google_oauth_user_id', $request->user()->getKey());
        } else {
            $request->session()->forget('google_oauth_user_id');
            $request->session()->put('google_oauth_redirect', SafeRedirect::localPath($request->query('redirect'), ''));
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->accounts->configured()) {
            return redirect()->route('account.login')->with('error', 'Google sign-in is not configured yet.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('account.login')
                ->with('error', 'We could not sign you in with Google. Please try again.');
        }

        $intent = $request->session()->pull('google_oauth_intent', 'login');
        $connectUserId = (int) $request->session()->pull('google_oauth_user_id');
        $oauthRedirect = (string) $request->session()->pull('google_oauth_redirect', '');
        $currentUser = $request->user();

        try {
            if ($intent === 'connect' && $currentUser !== null && $connectUserId === (int) $currentUser->getKey()) {
                $this->accounts->connect($currentUser, $googleUser);

                return redirect()->route('account.index')
                    ->with('status', 'Your Google account is connected.');
            }

            $user = $this->accounts->resolveUser($googleUser);

            Auth::login($user, true);
            $request->session()->regenerate();
            $user->recordLogin($request);

            $default = $user->isAdmin() ? route('admin.dashboard') : route('account.index');
            $redirect = SafeRedirect::localPath($oauthRedirect, $default);

            return redirect()->intended($redirect)->with('status', 'Signed in with Google.');
        } catch (RuntimeException $exception) {
            return redirect()->route('account.login')->with('error', $exception->getMessage());
        }
    }
}
