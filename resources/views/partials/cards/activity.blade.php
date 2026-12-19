@php
    $cityNames = collect($item->relatedCities())->pluck('title')->implode(', ');
    $type = $item->locationTypeLabel();
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\Html::plainText((string) $item->excerpt, 0), 125);
    $price = $item->metaString('activity_price');
    $duration = $item->metaString('activity_duration');
    $family = $item->metaString('activity_family_friendly') === '1';
    $indoor = $item->metaString('activity_indoor') === '1';
    $pickup = $item->metaString('activity_hotel_pickup') === '1';
    $booking = \App\Support\Html::relativeUrl($item->metaString('booking_link'));
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                @if($price !== '')
                    <span class="rounded-full bg-white/95 px-2.5 py-1 font-ui text-[11px] font-semibold text-accent shadow-sm">{{ $price }}</span>
                @endif
                @if($duration !== '')
                    <span class="rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-medium text-white backdrop-blur">{{ $duration }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            @if($promoted ?? false)
                <div class="mb-2">@include('partials.cards.sponsored')</div>
            @endif
            <p class="mb-1 flex items-center gap-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $cityNames !== '' ? $cityNames : 'Phuket' }}
            </p>
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ $excerpt }}</p>
            @endif

            <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-4">
                @if($type)
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $type }}</span>
                @endif
                @if($family)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-medium text-emerald-700">Family friendly</span>
                @endif
                @if($indoor)
                    <span class="rounded-full bg-sky-50 px-2.5 py-1 font-ui text-[11px] font-medium text-sky-700">Rainy day</span>
                @endif
                @if($pickup)
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">Hotel pickup</span>
                @endif
            </div>

            @if($booking !== '' && $booking !== '#')
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <span class="inline-flex items-center gap-1 font-ui text-xs font-semibold text-accent">Book online <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></span>
                </div>
            @endif
        </div>
    </a>
</article>
