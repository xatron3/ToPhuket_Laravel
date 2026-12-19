@php
    $coast = $item->coastLabel();
    $summary = $item->excerpt ?: $item->metaString('location_text') ?: (string) $item->content;
    $excerpt = \Illuminate\Support\Str::limit(\App\Support\Html::plainText($summary, 0), 105);
    $activityCount = count($item->metaIds('activities'));
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/11] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            @if($coast)
                <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800 shadow-sm backdrop-blur">{{ $coast }} coast</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col p-5">
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-2">{{ $excerpt }}</p>
            @endif
            @if($activityCount > 0)
                <p class="mt-auto flex items-center gap-1.5 pt-3 font-ui text-xs font-medium text-slate-500">
                    <i class="fa-solid fa-compass text-brand-500" aria-hidden="true"></i>{{ $activityCount }} {{ \Illuminate\Support\Str::plural('activity', $activityCount) }} nearby
                </p>
            @endif
        </div>
    </a>
</article>
