@extends('admin.layout')

@section('title', 'Banners')
@section('breadcrumb', 'Advertising / Banners')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $toneMap = [
            'pending' => 'amber',
            'active' => 'emerald',
            'paused' => 'sky',
            'expired' => 'slate',
            'rejected' => 'rose',
        ];
    @endphp

    <x-admin.page-header title="Banners" eyebrow="Advertising" description="Uploaded banner creatives, their live dates and click/impression performance.">
        <x-admin.button :href="route('admin.advertise.orders.index')" variant="secondary" icon="fa-receipt">Ad orders</x-admin.button>
        <x-admin.button :href="route('admin.advertise.products.index')" icon="fa-tags">Products &amp; pricing</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Active banners" :value="$stats['active']" icon="fa-circle-play" tone="emerald" />
        <x-admin.stat label="Pending review" :value="$stats['pending']" icon="fa-hourglass-half" tone="amber" />
        <x-admin.stat label="Total impressions" :value="number_format($stats['impressions'])" icon="fa-eye" tone="brand" />
        <x-admin.stat label="Total clicks" :value="number_format($stats['clicks'])" icon="fa-arrow-pointer" tone="sky" />
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.advertise.banners.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" data-auto-submit>
            <div class="lg:col-span-2">
                <label for="banner-search" class="{{ $labelClass }}">Search</label>
                <input id="banner-search" type="search" name="q" value="{{ $search }}" placeholder="Advertiser or link URL…" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="banner-placement" class="{{ $labelClass }}">Placement</label>
                <select id="banner-placement" name="placement" class="{{ $inputClass }}">
                    <option value="">All placements</option>
                    @foreach($placements as $key => $meta)
                        <option value="{{ $key }}" @selected($placement === $key)>{{ $meta['label'] ?? ucfirst($key) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="banner-status" class="{{ $labelClass }}">Status</label>
                <select id="banner-status" name="status" class="{{ $inputClass }}">
                    <option value="">All statuses</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Filter
                </button>
                @if($search !== '' || $status !== '' || $placement !== '')
                    <a href="{{ route('admin.advertise.banners.index') }}" class="inline-flex items-center px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Creative</th>
                        <th class="px-5 py-3 font-semibold">Placement</th>
                        <th class="hidden px-5 py-3 font-semibold lg:table-cell">Dates</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="hidden px-5 py-3 font-semibold md:table-cell">Performance</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($banners as $banner)
                        <tr class="transition hover:bg-brand-50/40">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <a href="{{ $banner->url() }}" target="_blank" rel="noopener" class="block h-12 w-24 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                        <img src="{{ $banner->url() }}" alt="{{ $banner->altText() }}" class="h-full w-full object-contain">
                                    </a>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-brand-900">{{ $banner->advertiser_name ?: 'Advertiser' }}</p>
                                        @if($banner->order)
                                            <a href="{{ route('admin.advertise.orders.show', $banner->order->id) }}" class="font-mono text-[11px] font-semibold text-brand-600 transition hover:text-accent">{{ $banner->order->reference }}</a>
                                        @endif
                                        <p class="max-w-[220px] truncate text-xs text-slate-500">{{ $banner->link_url }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-brand-900">{{ $banner->placementLabel() }}</p>
                                @if($banner->width && $banner->height)<p class="text-xs text-slate-500">{{ $banner->width }} × {{ $banner->height }} px</p>@endif
                            </td>
                            <td class="hidden px-5 py-3 text-xs text-slate-600 lg:table-cell">
                                <p>Start: {{ $banner->starts_at?->format('M j, Y') ?? '—' }}</p>
                                <p>End: {{ $banner->ends_at?->format('M j, Y') ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <x-admin.badge :tone="$toneMap[$banner->status] ?? 'slate'">{{ $banner->statusLabel() }}</x-admin.badge>
                            </td>
                            <td class="hidden px-5 py-3 text-xs text-slate-600 md:table-cell">
                                <p><strong class="font-semibold text-brand-900">{{ number_format($banner->impressions) }}</strong> views</p>
                                <p><strong class="font-semibold text-brand-900">{{ number_format($banner->clicks) }}</strong> clicks · {{ $banner->clickThroughRate() }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.advertise.banners.edit', $banner->id)" variant="secondary" size="sm" icon="fa-pen">Edit</x-admin.button>
                                    <form method="POST" action="{{ route('admin.advertise.banners.destroy', $banner->id) }}" data-confirm="Delete this banner and its image?">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete banner" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-6">
                                <x-admin.empty icon="fa-rectangle-ad" title="No banners found" description="Banners uploaded with ad orders will appear here." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $banners])
@endsection

