@php
    $budget = max(0, min(5, $item->budgetLevel()));
    $budgetLabel = $item->budgetLabel();
    $type = $item->locationTypeLabel();
    $cityNames = collect($item->relatedCities())->pluck('title')->implode(', ');
    $veg = $item->metaString('vegetarian') === '1';
    $halal = $item->metaString('halal') === '1';
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\Html::plainText((string) $item->excerpt, 0), 125);
    $address = \App\Support\Html::plainText($item->metaString('address'), 0);
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                @if($budget > 0)
                    <span class="rounded-full bg-white/95 px-2.5 py-1 font-ui text-xs font-bold tracking-wide text-accent shadow-sm">{{ str_repeat('฿', $budget) }}</span>
                @endif
                @if($type)
                    <span class="rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-medium text-white backdrop-blur">{{ $type }}</span>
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
            @if($address !== '')
                <p class="mt-3 flex items-start gap-1.5 font-sans text-[13px] leading-snug text-slate-500">
                    <i class="fa-solid fa-map-pin mt-0.5 text-brand-500" aria-hidden="true"></i><span class="line-clamp-1">{{ $address }}</span>
                </p>
            @endif

            <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-4">
                @if($budgetLabel)
                    <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $budgetLabel }}</span>
                @endif
                @if($veg)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-medium text-emerald-700">Vegetarian</span>
                @endif
                @if($halal)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-medium text-emerald-700">Halal</span>
                @endif
            </div>
        </div>
    </a>
</article>
