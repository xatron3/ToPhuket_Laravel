@extends('admin.layout')

@section('title', 'Users & authors')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Users &amp; authors</h2>
                <p class="mt-1 text-sm text-slate-500">Administrators can sign in here. Authors have public profiles on the site. Self-registration is disabled.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add user
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Person</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Email</th>
                            <th class="px-5 py-3 font-semibold">Roles</th>
                            <th class="hidden px-5 py-3 font-semibold lg:table-cell">Published</th>
                            <th class="hidden px-5 py-3 font-semibold lg:table-cell">Last updated</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $user)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if($user->avatar)
                                            <img src="{{ $user->avatar->url('thumbnail') }}" alt="" width="36" height="36" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 font-ui text-xs font-semibold text-brand-700">{{ $user->initials() }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-medium text-brand-800">{{ $user->name }}</span>
                                                @if($user->id === auth()->id())
                                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-ui text-[10px] font-semibold text-emerald-700">You</span>
                                                @endif
                                            </div>
                                            @if($user->job_title)
                                                <p class="font-ui text-[11px] text-slate-500">{{ $user->job_title }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden px-5 py-3 text-slate-600 md:table-cell">{{ $user->email }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($user->isAdmin())
                                            <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-brand-700">Administrator</span>
                                        @endif
                                        @if($user->is_author)
                                            @if($user->profileUrl())
                                                <a href="{{ $user->profileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                                    Author <i class="fa-solid fa-arrow-up-right-from-square text-[9px]" aria-hidden="true"></i>
                                                </a>
                                            @else
                                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700">Author</span>
                                            @endif
                                        @endif
                                        @if(! $user->isAdmin() && ! $user->is_author)
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-500">No public profile</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="hidden px-5 py-3 font-ui text-xs text-slate-600 lg:table-cell">{{ (int) $user->published_count }}</td>
                                <td class="hidden px-5 py-3 text-xs text-slate-500 lg:table-cell">{{ $user->updated_at?->diffForHumans() }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        @if($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" data-confirm="Delete the account for {{ $user->name }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete user account">
                                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No user accounts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])
    </div>
@endsection
