@php
    $cats = $item->relationLoaded('terms') ? $item->categoryList() : ($item->relationLoaded('categories') ? $item->categories : collect());
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            @if($cats->isNotEmpty())
                <span class="absolute left-3 top-3 rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-semibold text-white shadow-sm backdrop-blur">{{ $cats->first()->name }}</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col p-5">
            @if($promoted ?? false)
                <div class="mb-2">@include('partials.cards.sponsored')</div>
            @endif
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            <div class="mt-auto flex items-center gap-2 pt-4 font-ui text-xs font-medium text-slate-500">
                @if($item->published_at)
                    <time datetime="{{ $item->published_at->toIso8601String() }}">{{ $item->published_at->format('F j, Y') }}</time>
                @endif
                @if(method_exists($item, 'readingTime'))
                    <span class="text-slate-300">·</span>
                    <span>{{ $item->readingTime() }} min read</span>
                @endif
            </div>
        </div>
    </a>
</article>
