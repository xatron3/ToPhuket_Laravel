@extends('admin.layout')

@section('title', 'Ad orders')

@section('content')
    @php
        $badgeClasses = [
            'pending' => 'bg-amber-50 text-amber-700',
            'paid' => 'bg-sky-50 text-sky-700',
            'active' => 'bg-emerald-50 text-emerald-700',
            'fulfilled' => 'bg-emerald-50 text-emerald-700',
            'completed' => 'bg-slate-100 text-slate-600',
            'cancelled' => 'bg-rose-50 text-rose-700',
        ];
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Ad orders</h2>
                <p class="mt-1 text-sm text-slate-500">Every paid and pending advertising order — fulfil content placements and review banner campaigns here.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.advertise.banners.index') }}" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-rectangle-ad text-xs" aria-hidden="true"></i> Banners</a>
                <a href="{{ route('admin.advertise.products.index') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark"><i class="fa-solid fa-tags text-xs" aria-hidden="true"></i> Products &amp; pricing</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['label' => 'Paid revenue', 'value' => $stats['revenue'], 'icon' => 'fa-sack-dollar'],
                ['label' => 'Needs fulfilment', 'value' => $stats['needs_fulfilment'], 'icon' => 'fa-list-check'],
                ['label' => 'Active placements', 'value' => $stats['active'], 'icon' => 'fa-circle-play'],
                ['label' => 'Pending payment', 'value' => $stats['pending'], 'icon' => 'fa-hourglass-half'],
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
            <form method="GET" action="{{ route('admin.advertise.orders.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label for="order-search" class="{{ $labelClass }}">Search</label>
                    <input id="order-search" type="search" name="q" value="{{ $search }}" placeholder="Reference, name, email or company…" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="order-status" class="{{ $labelClass }}">Status</label>
                    <select id="order-status" name="status" class="{{ $inputClass }}">
                        <option value="">All statuses</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="order-product" class="{{ $labelClass }}">Product</label>
                    <select id="order-product" name="product" class="{{ $inputClass }}">
                        <option value="">All products</option>
                        @foreach($products as $productOption)
                            <option value="{{ $productOption->key }}" @selected($product === $productOption->key)>{{ $productOption->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Filter
                    </button>
                    @if($search !== '' || $status !== '' || $product !== '')
                        <a href="{{ route('admin.advertise.orders.index') }}" class="inline-flex items-center px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Order</th>
                            <th class="px-5 py-3 font-semibold">Advertiser</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Duration</th>
                            <th class="px-5 py-3 font-semibold">Total</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="hidden px-5 py-3 font-semibold lg:table-cell">Created</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $order)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.advertise.orders.show', $order->id) }}" class="font-mono text-xs font-semibold text-brand-800 transition hover:text-accent">{{ $order->reference }}</a>
                                    <p class="text-xs text-slate-500">{{ $order->product_name }}@if($order->variant_label) · {{ $order->variant_label }}@endif</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-brand-900">{{ $order->advertiser_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $order->advertiser_email }}</p>
                                    @if($order->company)<p class="text-xs text-slate-400">{{ $order->company }}</p>@endif
                                </td>
                                <td class="hidden px-5 py-3 text-slate-600 md:table-cell">{{ $order->durationLabel() }}</td>
                                <td class="px-5 py-3 font-semibold text-brand-900">{{ $order->totalLabel() }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $badgeClasses[$order->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->statusLabel() }}</span>
                                </td>
                                <td class="hidden px-5 py-3 text-xs text-slate-500 lg:table-cell">{{ $order->created_at?->format('M j, Y') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.advertise.orders.show', $order->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i> View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No ad orders found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $orders])
    </div>
@endsection
