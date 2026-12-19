@extends('admin.layout')

@section('title', 'Admin accounts')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Admin accounts</h2>
                <p class="mt-1 text-sm text-slate-500">Only these accounts can sign in to the admin area. Self-registration is disabled.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add admin
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Name</th>
                            <th class="px-5 py-3 font-semibold">Email</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Role</th>
                            <th class="hidden px-5 py-3 font-semibold lg:table-cell">Last updated</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $user)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 font-ui text-xs font-semibold text-brand-700">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <span class="font-medium text-brand-800">{{ $user->name }}</span>
                                        @if($user->id === auth()->id())
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-ui text-[10px] font-semibold text-emerald-700">You</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $user->email }}</td>
                                <td class="hidden px-5 py-3 md:table-cell">
                                    <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-brand-700">Administrator</span>
                                </td>
                                <td class="hidden px-5 py-3 text-xs text-slate-500 lg:table-cell">{{ $user->updated_at?->diffForHumans() }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        @if($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" data-confirm="Delete the admin account for {{ $user->name }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete admin account">
                                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No admin accounts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])
    </div>
@endsection
