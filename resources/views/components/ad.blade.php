@props([
    'placement',
    'format' => 'auto',
])

@php
    // Direct-sold banner campaigns take priority over AdSense in the same slot.
    $directSold = in_array($placement, ['header', 'sidebar', 'in_feed', 'footer'], true)
        && \App\Support\Advertise::bannerForPlacement($placement) !== null;
    $hasAd = ! $directSold && \App\Support\Ads::has($placement);
    $reserve = in_array($placement, ['in_article', 'article_end', 'in_feed', 'footer'], true)
        ? 'min-h-[90px] sm:min-h-[120px]'
        : '';
@endphp

@if($hasAd)
    <aside {{ $attributes->class([
        'flex flex-col items-center justify-center gap-1 rounded-2xl border border-slate-200/70 bg-slate-50/70 px-3 py-2',
        $reserve,
    ]) }} aria-label="Advertisement" data-ad-wrapper="{{ $placement }}">
        <span class="font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Advertisement</span>
        <ins
            class="adsbygoogle block w-full"
            data-ad-client="{{ \App\Support\Ads::client() }}"
            data-ad-slot="{{ \App\Support\Ads::slot($placement) }}"
            data-ad-format="{{ $format }}"
            data-full-width-responsive="true"
        ></ins>
    </aside>
@endif
