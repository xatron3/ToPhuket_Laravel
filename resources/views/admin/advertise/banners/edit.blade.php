@extends('admin.layout')

@section('title', 'Edit banner')
@section('breadcrumb', 'Advertising / Banners / Edit')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header title="Edit banner" :eyebrow="'Advertiser · '.($banner->advertiser_name ?: 'Unknown')" :description="number_format($banner->impressions).' views · '.number_format($banner->clicks).' clicks ('.$banner->clickThroughRate().')'">
        @if($banner->order)
            <x-admin.button :href="route('admin.advertise.orders.show', $banner->order->id)" variant="secondary" size="sm" icon="fa-receipt">Order {{ $banner->order->reference }}</x-admin.button>
        @endif
        <x-admin.button :href="route('admin.advertise.banners.index')" variant="secondary" size="sm" icon="fa-arrow-left">All banners</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <form method="POST" action="{{ route('admin.advertise.banners.update', $banner->id) }}" class="min-w-0 space-y-5" data-dirty-guard>
            @csrf
            @method('PUT')

            <x-admin.card title="Banner settings" icon="fa-rectangle-ad">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="banner-placement" class="{{ $labelClass }}">Placement</label>
                        <select id="banner-placement" name="placement" class="{{ $inputClass }}">
                            @foreach($placements as $key => $meta)
                                <option value="{{ $key }}" @selected(old('placement', $banner->placement) === $key)>{{ $meta['label'] ?? ucfirst($key) }} — {{ $meta['size'] ?? '' }}</option>
                            @endforeach
                        </select>
                        @error('placement')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="banner-status" class="{{ $labelClass }}">Status</label>
                        <select id="banner-status" name="status" class="{{ $inputClass }}">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $banner->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="banner-link-url" class="{{ $labelClass }}">Click-through URL</label>
                        <input id="banner-link-url" name="link_url" type="url" required value="{{ old('link_url', $banner->link_url) }}" class="{{ $inputClass }}">
                        @error('link_url')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="banner-alt-text" class="{{ $labelClass }}">Alt text</label>
                        <input id="banner-alt-text" name="alt_text" type="text" value="{{ old('alt_text', $banner->alt_text) }}" maxlength="255" class="{{ $inputClass }}">
                        @error('alt_text')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="banner-starts-at" class="{{ $labelClass }}">Starts at</label>
                        <input id="banner-starts-at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                        @error('starts_at')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="banner-ends-at" class="{{ $labelClass }}">Ends at</label>
                        <input id="banner-ends-at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                        @error('ends_at')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">Setting a banner to <strong>Active</strong> when its order is still pending or paid activates the campaign; setting it to <strong>Expired</strong> or <strong>Rejected</strong> updates the matching order. The scheduled <code class="font-mono">advertise:expire</code> command expires banners automatically when the end date passes.</p>
            </x-admin.card>

            @include('admin.partials.save-bar', [
                'saveLabel' => 'Save banner',
                'cancelUrl' => route('admin.advertise.banners.index'),
                'cancelLabel' => 'Back to banners',
            ])
        </form>

        <aside class="space-y-5">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card">
                <h3 class="font-display text-lg font-bold text-brand-900">Creative preview</h3>
                <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <img src="{{ $banner->url() }}" alt="{{ $banner->altText() }}" class="mx-auto h-auto max-h-72 w-auto max-w-full rounded-lg object-contain">
                </div>
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Uploaded</dt><dd class="font-medium text-brand-900">{{ $banner->created_at?->format('M j, Y') }}</dd></div>
                    @if($banner->width && $banner->height)
                        <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Dimensions</dt><dd class="font-medium text-brand-900">{{ $banner->width }} × {{ $banner->height }} px</dd></div>
                    @endif
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Views</dt><dd class="font-medium text-brand-900">{{ number_format($banner->impressions) }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">Clicks</dt><dd class="font-medium text-brand-900">{{ number_format($banner->clicks) }}</dd></div>
                    <div class="flex justify-between gap-3 py-2"><dt class="text-slate-500">CTR</dt><dd class="font-medium text-brand-900">{{ $banner->clickThroughRate() }}</dd></div>
                </dl>
            </div>

            <form method="POST" action="{{ route('admin.advertise.banners.destroy', $banner->id) }}" data-confirm="Delete this banner and its image?" class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5">
                @csrf
                @method('DELETE')
                <p class="text-sm font-semibold text-rose-800">Delete banner</p>
                <p class="mt-1 text-xs leading-relaxed text-rose-700">This removes the creative and can't be undone.</p>
                <button type="submit" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-full border border-rose-300 bg-white px-5 py-2.5 font-card text-sm font-medium text-rose-700 transition hover:bg-rose-100">
                    <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i> Delete banner
                </button>
            </form>
        </aside>
    </div>
@endsection

