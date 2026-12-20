@extends('admin.layout')

@section('title', 'Redirects')
@section('breadcrumb', 'Library / Redirects')

@section('content')
    <x-admin.page-header title="Redirects" description="Permanent redirects served for old or renamed URLs.">
        <x-admin.button :href="route('admin.redirects.create')" icon="fa-plus">Add redirect</x-admin.button>
    </x-admin.page-header>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.redirects.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            <div class="relative min-w-[220px] flex-1">
                <label for="redirect-search" class="sr-only">Search redirects</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="redirect-search" type="search" name="q" value="{{ $search }}" placeholder="From or to path&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($search !== '')
                <a href="{{ route('admin.redirects.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center gap-2 font-mono text-xs text-slate-600">
                                    <i class="fa-solid fa-arrow-right text-[9px] text-slate-300" aria-hidden="true"></i> {{ $redirect->to_path }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <x-admin.badge tone="brand">{{ $redirect->status_code }}</x-admin.badge>
                            </td>
                            <td class="hidden px-5 py-3 text-slate-600 md:table-cell">{{ number_format((int) $redirect->hits) }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.redirects.edit', $redirect->id)" variant="secondary" size="sm" icon="fa-pen">Edit</x-admin.button>
                                    <form method="POST" action="{{ route('admin.redirects.destroy', $redirect->id) }}" data-confirm="Delete this redirect?">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete redirect" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6">
                                <x-admin.empty icon="fa-arrows-turn-right" title="No redirects found" description="Add a redirect to send old URLs to a new destination.">
                                    <x-admin.button :href="route('admin.redirects.create')" size="sm" icon="fa-plus">Add redirect</x-admin.button>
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
