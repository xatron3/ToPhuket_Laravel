@extends('admin.layout')

@section('title', 'Ad orders')
@section('breadcrumb', 'Advertising / Ad orders')

@section('content')
    @php
        $toneMap = [
            'pending' => 'amber',
            'paid' => 'sky',
            'active' => 'emerald',
            'fulfilled' => 'emerald',
            'completed' => 'slate',
            'cancelled' => 'rose',
        ];
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header title="Ad orders" eyebrow="Advertising" description="Every paid and pending advertising order — fulfil content placements and review banner campaigns here.">
        <x-admin.button :href="route('admin.advertise.banners.index')" variant="secondary" icon="fa-rectangle-ad">Banners</x-admin.button>
        <x-admin.button :href="route('admin.advertise.products.index')" icon="fa-tags">Products &amp; pricing</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Paid revenue" :value="$stats['revenue']" icon="fa-sack-dollar" tone="emerald" />
        <x-admin.stat label="Needs fulfilment" :value="$stats['needs_fulfilment']" icon="fa-list-check" tone="amber" />
        <x-admin.stat label="Active placements" :value="$stats['active']" icon="fa-circle-play" tone="brand" />
        <x-admin.stat label="Pending payment" :value="$stats['pending']" icon="fa-hourglass-half" tone="sky" />
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.advertise.orders.index') }}" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" data-auto-submit>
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
            <div class="flex items-center gap-2">
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Filter
                </button>
                @if($search !== '' || $status !== '' || $product !== '')
                    <a href="{{ route('admin.advertise.orders.index') }}" class="inline-flex items-center px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                                <x-admin.badge :tone="$toneMap[$order->status] ?? 'slate'">{{ $order->statusLabel() }}</x-admin.badge>
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-xs text-slate-500 lg:table-cell">{{ $order->created_at?->format('M j, Y') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end">
                                    <x-admin.button :href="route('admin.advertise.orders.show', $order->id)" variant="secondary" size="sm" icon="fa-eye">View</x-admin.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-6">
                                <x-admin.empty icon="fa-receipt" title="No ad orders found" description="Try clearing the filters, or wait for the first order to come in." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $orders])
@endsection

