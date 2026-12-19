@extends('admin.layout')

@section('title', 'Redirects')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Redirects</h2>
                <p class="mt-1 text-sm text-slate-500">Permanent redirects served for old or renamed URLs.</p>
            </div>
            <a href="{{ route('admin.redirects.create') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add redirect
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <form method="GET" action="{{ route('admin.redirects.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
                <div class="min-w-[200px] flex-1">
                    <label for="redirect-search" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Search</label>
                    <input id="redirect-search" type="search" name="q" value="{{ $search }}" placeholder="From or to path..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
                </button>
                @if($search !== '')
                    <a href="{{ route('admin.redirects.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">From</th>
                            <th class="px-5 py-3 font-semibold">To</th>
                            <th class="px-5 py-3 font-semibold">Code</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Hits</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $redirect)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3 font-mono text-xs text-brand-800">{{ $redirect->from_path }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $redirect->to_path }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-brand-700">{{ $redirect->status_code }}</span>
                                </td>
                                <td class="hidden px-5 py-3 text-slate-600 md:table-cell">{{ (int) $redirect->hits }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.redirects.edit', $redirect->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.redirects.destroy', $redirect->id) }}" data-confirm="Delete this redirect?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete redirect">
                                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No redirects found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])
    </div>
@endsection
