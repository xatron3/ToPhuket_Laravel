@extends('admin.layout')

@section('title', '404 log')
@section('breadcrumb', 'Library / 404 log')

@section('content')
    <x-admin.page-header title="404 log" description="URLs visitors requested that do not exist, ordered by traffic. Add a redirect for any path that still gets hits and it disappears from this list.">
        @if($totalEntries > 0)
            <form method="POST" action="{{ route('admin.not-found.clear') }}" data-confirm="Clear the entire 404 log?">
                @csrf
                @method('DELETE')
                <x-admin.button type="submit" variant="danger" size="sm" icon="fa-trash-can">Clear log</x-admin.button>
            </form>
        @endif
    </x-admin.page-header>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.not-found.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            <div class="relative min-w-[220px] flex-1">
                <label for="not-found-search" class="sr-only">Search missing paths</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="not-found-search" type="search" name="q" value="{{ $search }}" placeholder="Missing path&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($search !== '')
                <a href="{{ route('admin.not-found.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
            @if($totalEntries > 0)
                <span class="ml-auto font-ui text-xs font-medium text-slate-500">{{ number_format($totalEntries) }} missing URLs &middot; {{ number_format($totalHits) }} hits</span>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Missing path</th>
                        <th class="px-5 py-3 font-semibold">Hits</th>
                        <th class="hidden px-5 py-3 font-semibold md:table-cell">Last seen</th>
                        <th class="hidden px-5 py-3 font-semibold lg:table-cell">Referrer</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="transition hover:bg-brand-50/40">
                            <td class="px-5 py-3">
                                <a href="{{ url($item->path) }}" target="_blank" rel="noopener" class="font-mono text-xs text-brand-800 underline decoration-brand-200 underline-offset-4 transition hover:text-accent">{{ $item->path }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <x-admin.badge tone="{{ $item->hits >= 10 ? 'brand' : 'slate' }}">{{ number_format($item->hits) }}</x-admin.badge>
                            </td>
                            <td class="hidden px-5 py-3 text-slate-600 md:table-cell">
                                @if($item->last_seen_at)
                                    <span title="{{ $item->last_seen_at->format('M j, Y H:i') }}">{{ $item->last_seen_at->diffForHumans() }}</span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3 lg:table-cell">
                                @if($item->referrer)
                                    <a href="{{ $item->referrer }}" target="_blank" rel="noopener nofollow" class="text-xs text-slate-500 underline decoration-slate-200 underline-offset-4 transition hover:text-brand-700" title="{{ $item->referrer }}">{{ \Illuminate\Support\Str::limit($item->referrer, 42) }}</a>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.redirects.create', ['from_path' => $item->path])" variant="secondary" size="sm" icon="fa-arrows-turn-right">Add redirect</x-admin.button>
                                    <form method="POST" action="{{ route('admin.not-found.destroy', $item->id) }}" data-confirm="Remove this entry from the 404 log?">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Remove 404 log entry" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6">
                                <x-admin.empty icon="fa-link-slash" title="No missing pages logged" description="Every 404 on the public site is recorded here so you can turn it into a redirect." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection
