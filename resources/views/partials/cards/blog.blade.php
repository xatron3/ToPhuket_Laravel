@php
    $cats = $item->relationLoaded('terms') ? $item->categoryList() : ($item->relationLoaded('categories') ? $item->categories : collect());
    $primaryCategory = $item->primaryCategoryName() ?? $cats->first()->name ?? null;
    $excerpt = ($showExcerpt ?? false) ? $item->summary(150) : '';
    $showAuthor = $showAuthor ?? true;
    $author = $showAuthor ? $item->author : null;
    $authorPath = $author?->profilePath();
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex flex-1 flex-col text-inherit no-underline hover:no-underline">
        <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
            @if($item->featuredImage)
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            @endif
            @if($primaryCategory)
                <span class="absolute left-3 top-3 rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-semibold text-white shadow-sm backdrop-blur">{{ $primaryCategory }}</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col p-5 pb-4">
            @if($promoted ?? false)
                <div class="mb-2">@include('partials.cards.sponsored')</div>
            @endif
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 line-clamp-3 font-sans text-sm leading-relaxed text-slate-600">{{ $excerpt }}</p>
            @endif
        </div>
    </a>
    <div class="mt-auto flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 border-t border-slate-100 px-5 py-3.5 font-ui text-xs font-medium text-slate-500">
        @if($author)
            @if($authorPath)
                <a href="{{ $authorPath }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 transition hover:text-accent">
                    @if($author->avatar)
                        <img src="{{ $author->avatar->url('thumbnail') }}" alt="" width="22" height="22" loading="lazy" class="h-[22px] w-[22px] rounded-full object-cover ring-1 ring-slate-200">
                    @else
                        <span class="inline-flex h-[22px] w-[22px] items-center justify-center rounded-full bg-brand-100 font-ui text-[9px] font-bold text-brand-700" aria-hidden="true">{{ $author->initials() }}</span>
                    @endif
                    {{ $author->name }}
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 font-semibold text-brand-800"><i class="fa-solid fa-user text-brand-500" aria-hidden="true"></i>{{ $author->name }}</span>
            @endif
        @endif
        <div class="flex items-center gap-2">
            @if($item->published_at)
                <time datetime="{{ $item->published_at->toIso8601String() }}">{{ $item->published_at->format('M j, Y') }}</time>
            @endif
            @if(method_exists($item, 'readingTime'))
                <span class="text-slate-300" aria-hidden="true">·</span>
                <span>{{ $item->readingTime() }} min read</span>
            @endif
        </div>
    </div>
</article>
