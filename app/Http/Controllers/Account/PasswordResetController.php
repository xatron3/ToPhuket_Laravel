<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SeoBuilder;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Password reset for member accounts using Laravel's password broker. The
 * default ResetPassword notification links to the `password.reset` route.
 */
class PasswordResetController extends Controller
{
    public function showRequest(): View
    {
        return view('account.auth.forgot-password', [
            'seo' => SeoBuilder::simple('Reset your password', 'Request a password reset link for your ToPhuket account.'),
        ]);
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::sendResetLink($data);

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Please wait a moment before requesting another reset link.']);
        }

        // Same response for known and unknown emails so accounts cannot be enumerated.
        return back()->with('status', 'If an account exists for that email address, a password reset link is on its way.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('account.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'seo' => SeoBuilder::simple('Choose a new password', 'Set a new password for your ToPhuket account.'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($data, function (User $user, string $password) use ($request): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));

            Auth::login($user);
            $request->session()->regenerate();
            $user->recordLogin($request);
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('account.index')->with('status', 'Your password has been reset and you are signed in.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'That password reset link is invalid or has expired.']);
    }
}
