<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SeoBuilder;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Session sign-in for public member accounts.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('account.auth.login', [
            'seo' => SeoBuilder::simple('Sign in', 'Sign in to your ToPhuket account to save places and write reviews.'),
            'redirect' => (string) request()->query('redirect', ''),
            'googleEnabled' => trim((string) config('services.google.client_id')) !== ''
                && trim((string) config('services.google.client_secret')) !== '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user && ! $user->hasPassword()) {
            throw ValidationException::withMessages([
                'email' => 'This account signs in with Google. Use "Continue with Google", or set a password from your account settings.',
            ]);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();
        $user->recordLogin($request);

        $default = $user->isAdmin() ? route('admin.dashboard') : route('account.index');
        $redirect = SafeRedirect::localPath($request->input('redirect'), $default);

        return redirect()->intended($redirect)->with('status', 'Welcome back, '.$user->firstName().'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'You have been signed out.');
    }
}
