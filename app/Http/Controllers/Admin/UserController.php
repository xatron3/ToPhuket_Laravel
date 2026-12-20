<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\User;
use App\Services\Admin\AuthorProfileFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * User accounts: administrators (who can sign in to the admin area), public
 * authors with profile pages, and registered members with favorite/review
 * activity. Admin-created accounts and self-registered members live here.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly AuthorProfileFields $profileFields,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'role' => (string) $request->query('role', ''),
        ];

        if (! in_array($filters['role'], ['admin', 'author', 'member'], true)) {
            $filters['role'] = '';
        }

        $items = User::query()
            ->with(['avatar', 'socialAccounts'])
            ->withCount(['publishedContents as published_count', 'favorites', 'reviews'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $like = '%'.$filters['q'].'%';

                $query->where(fn (Builder $inner) => $inner->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($filters['role'] === 'admin', fn (Builder $query) => $query->where('is_admin', true))
            ->when($filters['role'] === 'author', fn (Builder $query) => $query->where('is_author', true)->where('is_admin', false))
            ->when($filters['role'] === 'member', fn (Builder $query) => $query->where('is_admin', false)->where('is_author', false))
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'items' => $items,
            'filters' => $filters,
            'stats' => [
                'total' => User::query()->count(),
                'members' => User::query()->where('is_admin', false)->where('is_author', false)->count(),
                'google' => User::query()->whereHas('socialAccounts', fn (Builder $query) => $query->where('provider', 'google'))->count(),
                'active' => User::query()->where('last_seen_at', '>=', now()->subDays(30))->count(),
            ],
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
            'registration_source' => 'admin',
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
        return User::query()
            ->with(['avatar', 'socialAccounts'])
            ->withCount(['publishedContents as published_count', 'favorites', 'reviews'])
            ->findOrFail($id);
    }
}
