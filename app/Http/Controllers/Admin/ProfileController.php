<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AuthorProfileFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuthorProfileFields $profileFields,
    ) {}

    public function edit(Request $request): View
    {
        return view('admin.profile', [
            'user' => $request->user()->load('avatar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_author' => ['nullable', 'boolean'],
        ], $this->profileFields->rules($user)));

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        if ($request->exists('is_author')) {
            $user->is_author = $request->boolean('is_author');
        }

        $user->fill($this->profileFields->attributes($request, $data))->save();

        return redirect()->route('admin.profile.edit')->with('status', 'Your profile has been updated.');
    }
}
