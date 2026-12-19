@php
    $excerpt = $excerpt ?? \Illuminate\Support\Str::limit(\App\Support\Html::plainText($item->excerpt ?? '', 0), 120);
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    <a href="{{ $item->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
        @if($item->featuredImage)
            <div class="aspect-[16/10] overflow-hidden bg-brand-50">
                <img src="{{ $item->featuredImage->url('medium_large') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
            </div>
        @endif
        <div class="flex flex-1 flex-col p-5">
            @if($showType ?? false)
                <p class="mb-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">{{ $item->typeLabel() }}</p>
            @endif
            <h3 class="font-card text-lg font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $item->title }}</h3>
            @if($excerpt !== '')
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ $excerpt }}</p>
            @endif
        </div>
    </a>
</article>
