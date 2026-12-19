<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin accounts. There is no public registration - accounts are only created
 * here by an existing admin (or from the command line).
 */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'items' => User::query()->where('is_admin', true)->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User,
            'action' => route('admin.users.store'),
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
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('admin.users.index')->with('status', 'Admin account created.');
    }

    public function edit(int $id): View
    {
        return view('admin.users.form', [
            'user' => $this->findAdmin($id),
            'action' => route('admin.users.update', $id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $this->findAdmin($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('admin.users.edit', $user->id)->with('status', 'Admin account updated.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $this->findAdmin($id);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if (User::query()->where('is_admin', true)->count() <= 1) {
            return back()->with('error', 'At least one admin account must remain.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Admin account deleted.');
    }

    protected function findAdmin(int $id): User
    {
        return User::query()->where('is_admin', true)->findOrFail($id);
    }
}
