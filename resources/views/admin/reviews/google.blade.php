@extends('admin.layout')

@section('title', 'Google reviews')
@section('breadcrumb', 'Audience / Reviews / Google')

@section('content')
    @php
        $hasFilters = $search !== '' || $type !== '';
        $selectClass = 'rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    @endphp

    <x-admin.page-header title="Google reviews" description="Link a place to its Google Place ID to import its public Google reviews. Saved reviews are shown alongside member reviews on the place page.">
        <x-admin.button :href="route('admin.reviews.index')" variant="secondary" icon="fa-arrow-left">All reviews</x-admin.button>
    </x-admin.page-header>

    @if(! $googleEnabled)
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-sm text-amber-900 shadow-sm" role="status">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500" aria-hidden="true"></i>
            <p class="leading-relaxed"><span class="font-semibold">Google Places API is not configured.</span> Add <code class="rounded bg-white/70 px-1 py-0.5 font-mono text-xs">GOOGLE_PLACES_API_KEY</code> to <code class="rounded bg-white/70 px-1 py-0.5 font-mono text-xs">.env</code> to import reviews. You can still save Place IDs below and sync them later with <code class="rounded bg-white/70 px-1 py-0.5 font-mono text-xs">php artisan reviews:sync-google</code>.</p>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.reviews.google.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4" data-auto-submit>
            <div class="relative min-w-[220px] flex-1">
                <label for="google-review-search" class="sr-only">Search places</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="google-review-search" type="search" name="q" value="{{ $search }}" placeholder="Search places by name&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <select name="type" aria-label="Place type" class="{{ $selectClass }}">
                <option value="">All place types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($hasFilters)
                <a href="{{ route('admin.reviews.google.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Place</th>
                        <th class="px-5 py-3 font-semibold">Google Place ID</th>
                        <th class="px-5 py-3 font-semibold">Imported</th>
                        <th class="hidden px-5 py-3 font-semibold lg:table-cell">Last synced</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr class="align-middle transition hover:bg-brand-50/40">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    @if($item->featuredImage)
                                        <img src="{{ $item->featuredImage->url('thumbnail') }}" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 shrink-0 rounded-xl object-cover">
                                    @else
                                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid fa-location-dot text-xs" aria-hidden="true"></i></span>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.contents.edit', [$item->type, $item->id]) }}" class="block truncate font-medium text-brand-800 transition hover:text-accent">{{ $item->title }}</a>
                                        <p class="font-ui text-[11px] uppercase tracking-wider text-slate-400">{{ $item->typeLabel() }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.reviews.google.sync', $item->id) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <label for="place-id-{{ $item->id }}" class="sr-only">Google Place ID for {{ $item->title }}</label>
                                    <input id="place-id-{{ $item->id }}" type="text" name="place_id" value="{{ $item->googlePlaceId() }}" placeholder="ChIJ&hellip;" class="w-52 rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                                    <x-admin.button type="submit" variant="secondary" size="sm" icon="fa-cloud-arrow-down">Save &amp; sync</x-admin.button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-admin.badge :tone="(int) $item->google_reviews_count > 0 ? 'sky' : 'slate'">{{ (int) $item->google_reviews_count }} {{ \Illuminate\Support\Str::plural('review', (int) $item->google_reviews_count) }}</x-admin.badge>
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-xs text-slate-500 lg:table-cell">
                                {{ $item->metaString('google_reviews_synced_at') ?: 'Never' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-6">
                                <x-admin.empty icon="fa-brands fa-google" title="No places found" description="Try a different search or place type." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection
