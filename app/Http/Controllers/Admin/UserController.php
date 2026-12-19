<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\User;
use App\Services\Admin\AuthorProfileFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * User accounts: administrators (who can sign in to the admin area) and
 * public authors/writers with profile pages. There is no public registration.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly AuthorProfileFields $profileFields,
    ) {}

    public function index(): View
    {
        return view('admin.users.index', [
            'items' => User::query()
                ->with('avatar')
                ->withCount('publishedContents as published_count')
                ->orderByDesc('is_admin')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        $user = new User;
        $user->is_author = true;

        return view('admin.users.form', [
            'user' => $user,
            'action' => route('admin.users.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge($this->accountRules($request), $this->profileFields->rules()));

        $user = new User;
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => $request->has('is_admin') ? $request->boolean('is_admin') : true,
            'is_author' => $request->boolean('is_author'),
            'email_verified_at' => now(),
        ]);

        $user->fill($this->profileFields->attributes($request, $data))->save();

        return redirect()->route('admin.users.index')->with('status', 'User account created.');
    }

    public function edit(int $id): View
    {
        return view('admin.users.form', [
            'user' => $this->findUser($id),
            'action' => route('admin.users.update', $id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $this->findUser($id);

        $data = $request->validate(array_merge(
            $this->accountRules($request, $user),
            $this->profileFields->rules($user)
        ));

        if ($request->exists('is_admin') && ! $request->boolean('is_admin') && $user->isAdmin()) {
            if ($user->id === $request->user()->id) {
                return back()->withInput()->with('error', 'You cannot remove your own administrator access.');
            }

            if (User::query()->where('is_admin', true)->count() <= 1) {
                return back()->withInput()->with('error', 'At least one admin account must remain.');
            }
        }

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        if ($request->exists('is_admin')) {
            $user->is_admin = $request->boolean('is_admin');
        }

        if ($request->exists('is_author')) {
            $user->is_author = $request->boolean('is_author');
        }

        $user->fill($this->profileFields->attributes($request, $data))->save();

        return redirect()->route('admin.users.edit', $user->id)->with('status', 'User account updated.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $this->findUser($id);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && User::query()->where('is_admin', true)->count() <= 1) {
            return back()->with('error', 'At least one admin account must remain.');
        }

        // Keep published content attributed when an account is removed.
        Content::query()->where('author_id', $user->id)->update(['author_id' => $request->user()->id]);

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'User account deleted.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function accountRules(Request $request, ?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id ?? 0)],
            'password' => [$user?->exists ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
            'is_author' => ['nullable', 'boolean'],
        ];
    }

    protected function findUser(int $id): User
    {
        return User::query()->with('avatar')->findOrFail($id);
    }
}
