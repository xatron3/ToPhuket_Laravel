@extends('admin.layout')

@section('title', 'Users & members')
@section('breadcrumb', 'Audience / Users & members')

@section('content')
    @php
        $hasFilters = $filters['q'] !== '' || $filters['role'] !== '';
        $selectClass = 'rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    @endphp

    <x-admin.page-header :title="'Users & members'" description="Administrators, public authors and self-registered members. Sign-in method, favorites, reviews and last activity are tracked automatically.">
        <x-admin.button :href="route('admin.users.create')" icon="fa-plus">Add user</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="All accounts" :value="$stats['total']" icon="fa-users" tone="brand" hint="Staff and members" />
        <x-admin.stat label="Members" :value="$stats['members']" icon="fa-user" tone="sky" hint="Public accounts without staff roles" />
        <x-admin.stat label="Google connected" :value="$stats['google']" icon="fa-brands fa-google" tone="amber" hint="Accounts linked to Google" />
        <x-admin.stat label="Active (30 days)" :value="$stats['active']" icon="fa-bolt" tone="emerald" hint="Seen on the site recently" />
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4" data-auto-submit>
            <div class="relative min-w-[220px] flex-1">
                <label for="user-search" class="sr-only">Search accounts</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="user-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by name or email&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <select name="role" aria-label="Account type" class="{{ $selectClass }}">
                <option value="">All account types</option>
                <option value="admin" @selected($filters['role'] === 'admin')>Administrators</option>
                <option value="author" @selected($filters['role'] === 'author')>Authors</option>
                <option value="member" @selected($filters['role'] === 'member')>Members</option>
            </select>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($hasFilters)
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Person</th>
                        <th class="px-5 py-3 font-semibold">Type</th>
                        <th class="px-5 py-3 font-semibold">Sign-in</th>
                        <th class="px-5 py-3 font-semibold">Activity</th>
                        <th class="px-5 py-3 font-semibold">Last login</th>
                        <th class="hidden px-5 py-3 font-semibold xl:table-cell">Joined</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $user)
                        <tr class="align-top transition hover:bg-brand-50/40">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    @if($user->avatar)
                                        <img src="{{ $user->avatar->url('thumbnail') }}" alt="" width="36" height="36" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 font-ui text-xs font-semibold text-brand-700">{{ $user->initials() }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-medium text-brand-800">{{ $user->name }}</span>
                                            @if($user->id === auth()->id())
                                                <x-admin.badge tone="emerald">You</x-admin.badge>
                                            @endif
                                        </div>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                        @if($user->job_title)
                                            <p class="font-ui text-[11px] text-slate-400">{{ $user->job_title }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($user->isAdmin())
                                        <x-admin.badge tone="brand">Administrator</x-admin.badge>
                                    @endif
                                    @if($user->is_author)
                                        @if($user->profileUrl())
                                            <a href="{{ $user->profileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                                Author <i class="fa-solid fa-arrow-up-right-from-square text-[9px]" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <x-admin.badge tone="emerald">Author</x-admin.badge>
                                        @endif
                                    @endif
                                    @if(! $user->isAdmin() && ! $user->is_author)
                                        <x-admin.badge tone="sky">Member</x-admin.badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($user->hasGoogleAccount())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-600">
                                            <i class="fa-brands fa-google text-[10px] text-[#4285F4]" aria-hidden="true"></i> Google
                                        </span>
                                    @endif
                                    @if($user->hasPassword())
                                        <x-admin.badge tone="slate">Password</x-admin.badge>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-400">{{ $user->registrationSourceLabel() }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-rose-600">
                                        <i class="fa-solid fa-heart text-[10px]" aria-hidden="true"></i> {{ (int) $user->favorites_count }} favorites
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-amber-700">
                                        <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i> {{ (int) $user->reviews_count }} reviews
                                    </span>
                                </div>
                                @if($user->is_author)
                                    <p class="mt-1.5 text-[11px] text-slate-400">{{ (int) $user->published_count }} published</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if($user->last_login_at)
                                    <p class="text-xs font-medium text-slate-600">{{ $user->last_login_at->diffForHumans() }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ (int) $user->login_count }} {{ \Illuminate\Support\Str::plural('sign-in', (int) $user->login_count) }}@if($user->last_seen_at) &middot; seen {{ $user->last_seen_at->diffForHumans() }}@endif</p>
                                @else
                                    <span class="text-xs text-slate-400">Never signed in</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-xs text-slate-500 xl:table-cell">{{ $user->created_at?->format('j M Y') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.users.edit', $user->id)" variant="secondary" size="sm" icon="fa-pen">Edit</x-admin.button>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" data-confirm="Delete the account for {{ $user->name }}? Their favorites and reviews will be removed too.">
                                            @csrf
                                            @method('DELETE')
                                            <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete user account" />
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-6">
                                <x-admin.empty icon="fa-user-plus" title="No accounts found" description="Add a staff account or wait for members to sign up.">
                                    <x-admin.button :href="route('admin.users.create')" size="sm" icon="fa-plus">Add user</x-admin.button>
                                </x-admin.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection
