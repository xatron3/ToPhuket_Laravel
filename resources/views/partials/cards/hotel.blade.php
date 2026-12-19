@php
    $stars = $item->starRating();
    $band = $item->priceBand();
    $cities = collect($item->relatedCities())->pluck('title');
    $bestFor = collect($item->bestForLabels())->take(2);
    $tagline = $item->metaString('hotel_tagline');
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\Html::plainText($tagline !== '' ? $tagline : (string) $item->excerpt, 0), 125);
    $priceFromLabel = $item->priceFromLabel();
    $setting = $item->settingLabel();
    $nearestBeach = $item->metaString('hotel_nearest_beach');
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            <div class="absolute inset-x-3 top-3 flex items-start justify-between gap-2">
                <div class="flex flex-wrap gap-1.5">
                    @if($stars > 0)
                        <span class="inline-flex items-center gap-0.5 rounded-full bg-white/95 px-2.5 py-1 font-ui text-[11px] font-bold tracking-wide text-amber-600 shadow-sm">
                            {{ str_repeat('★', $stars) }}
                        </span>
                    @endif
                    @if($setting)
                        <span class="rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-medium text-white backdrop-blur">{{ $setting }}</span>
                    @endif
                </div>
                @if($band)
                    <span class="shrink-0 rounded-full bg-accent px-2.5 py-1 font-ui text-[11px] font-semibold text-white shadow-sm">{{ $band }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            @if($promoted ?? false)
                <div class="mb-2">@include('partials.cards.sponsored')</div>
            @endif
            <p class="mb-1 flex items-center gap-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                {{ $cities->isNotEmpty() ? $cities->implode(' · ') : 'Phuket' }}
            </p>
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ $excerpt }}</p>
            @endif
            @if($nearestBeach !== '')
                <p class="mt-3 flex items-center gap-1.5 text-[13px] text-slate-500">
                    <i class="fa-solid fa-umbrella-beach text-brand-500" aria-hidden="true"></i>{{ $nearestBeach }}
                </p>
            @endif

            @if($bestFor->isNotEmpty())
                <div class="mt-auto flex flex-wrap gap-1.5 pt-4">
                    @foreach($bestFor as $tag)
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $tag }}</span>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <span class="text-sm text-slate-500">
                    @if($priceFromLabel !== '')
                        From <strong class="font-semibold text-brand-900">{{ $priceFromLabel }}</strong> / night
                    @elseif($band)
                        {{ $band }}
                    @else
                        View details
                    @endif
                </span>
                <span class="inline-flex items-center gap-1 font-ui text-xs font-semibold text-accent">View hotel <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></span>
            </div>
        </div>
    </a>
</article>
