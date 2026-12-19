@extends('admin.layout')

@section('title', 'Banners')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $badgeClasses = [
            'pending' => 'bg-amber-50 text-amber-700',
            'active' => 'bg-emerald-50 text-emerald-700',
            'paused' => 'bg-sky-50 text-sky-700',
            'expired' => 'bg-slate-100 text-slate-600',
            'rejected' => 'bg-rose-50 text-rose-700',
        ];
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Banners</h2>
                <p class="mt-1 text-sm text-slate-500">Uploaded banner creatives, their live dates and click/impression performance.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.advertise.orders.index') }}" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-receipt text-xs" aria-hidden="true"></i> Ad orders</a>
                <a href="{{ route('admin.advertise.products.index') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark"><i class="fa-solid fa-tags text-xs" aria-hidden="true"></i> Products &amp; pricing</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['label' => 'Active banners', 'value' => $stats['active'], 'icon' => 'fa-circle-play'],
                ['label' => 'Pending review', 'value' => $stats['pending'], 'icon' => 'fa-hourglass-half'],
                ['label' => 'Total impressions', 'value' => number_format($stats['impressions']), 'icon' => 'fa-eye'],
                ['label' => 'Total clicks', 'value' => number_format($stats['clicks']), 'icon' => 'fa-arrow-pointer'],
            ] as $card)
                <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-card">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                        <i class="fa-solid {{ $card['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="block font-display text-xl font-bold text-brand-900">{{ $card['value'] }}</span>
                        <span class="block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</span>
                    </span>
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <form method="GET" action="{{ route('admin.advertise.banners.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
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
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Filter
                    </button>
                    @if($search !== '' || $status !== '' || $placement !== '')
                        <a href="{{ route('admin.advertise.banners.index') }}" class="inline-flex items-center px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                                    <span class="inline-flex rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $badgeClasses[$banner->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $banner->statusLabel() }}</span>
                                </td>
                                <td class="hidden px-5 py-3 text-xs text-slate-600 md:table-cell">
                                    <p><strong class="font-semibold text-brand-900">{{ number_format($banner->impressions) }}</strong> views</p>
                                    <p><strong class="font-semibold text-brand-900">{{ number_format($banner->clicks) }}</strong> clicks · {{ $banner->clickThroughRate() }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.advertise.banners.edit', $banner->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.advertise.banners.destroy', $banner->id) }}" data-confirm="Delete this banner and its image?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete banner">
                                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No banners found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $banners])
    </div>
@endsection
