@props([
    'placement',
    'banner' => null,
])

@php
    $adBanner = $banner ?? \App\Support\Advertise::bannerForPlacement($placement);
@endphp

@if($adBanner)
    <aside {{ $attributes->class(['flex flex-col items-center gap-1.5']) }} aria-label="Sponsored" data-banner-wrapper="{{ $placement }}">
        <span class="font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Sponsored</span>
        <a href="{{ route('advertise.banner.click', $adBanner->id) }}" target="_blank" rel="sponsored nofollow noopener" class="block max-w-full overflow-hidden rounded-xl transition hover:opacity-95" data-banner-link="{{ $placement }}">
            <img src="{{ $adBanner->url() }}" alt="{{ $adBanner->altText() }}" class="mx-auto h-auto max-h-[240px] w-auto max-w-full rounded-xl object-contain" loading="lazy">
        </a>
        <img src="{{ route('advertise.banner.impression', $adBanner->id) }}" alt="" width="1" height="1" style="position:absolute;width:1px;height:1px;opacity:0" aria-hidden="true">
    </aside>
@endif
