@php
    $cities = collect($item->relatedCities())->pluck('title');
    $types = $item->barTypeLabels();
    $locationType = $item->locationTypeLabel();
    $priceLevel = (int) $item->metaString('club_price_level');
    $summary = $item->metaString('location_text') ?: (string) $item->content;
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\Html::plainText($summary, 0), 125);
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
                @if($priceLevel > 0)
                    <span class="rounded-full bg-white/95 px-2.5 py-1 font-ui text-xs font-bold tracking-wide text-accent shadow-sm">{{ str_repeat('฿', max(1, min(4, $priceLevel))) }}</span>
                @endif
                @if($locationType)
                    <span class="rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-medium text-white backdrop-blur">{{ $locationType }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            <p class="mb-1 flex items-center gap-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $cities->isNotEmpty() ? $cities->implode(', ') : 'Phuket' }}
            </p>
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ $excerpt }}</p>
            @endif

            @if($types !== [])
                <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-4">
                    @foreach($types as $type)
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $type }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </a>
</article>
