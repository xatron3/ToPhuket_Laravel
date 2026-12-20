<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SeoBuilder;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Self-registration for public member accounts.
 */
class RegisterController extends Controller
{
    public function show(): View
    {
        return view('account.auth.register', [
            'seo' => SeoBuilder::simple('Create an account', 'Create a free ToPhuket account to save your favourite places and review them.'),
            'redirect' => (string) request()->query('redirect', ''),
            'googleEnabled' => trim((string) config('services.google.client_id')) !== ''
                && trim((string) config('services.google.client_secret')) !== '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'registration_source' => 'web',
            'is_admin' => false,
            'is_author' => false,
        ])->save();

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->recordLogin($request);

        $redirect = SafeRedirect::localPath($request->input('redirect'), route('account.index'));

        return redirect()->to($redirect)->with('status', 'Welcome to ToPhuket! Your account is ready.');
    }
}
