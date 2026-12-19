<article class="overflow-hidden rounded-full border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-card">
    <a class="inline-flex items-center gap-2.5 px-4 py-2 font-card text-sm font-medium text-brand-900 no-underline hover:text-brand-600 hover:no-underline" href="{{ $item->urlPath() }}">
        @if($item->featuredImage)
            <img class="h-7 w-7 rounded-full object-cover" src="{{ $item->featuredImage->url('thumbnail') }}" alt="{{ $item->featuredImage->altText() }}" loading="lazy">
        @else
            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                <i class="fa-solid fa-compass text-[11px]" aria-hidden="true"></i>
            </span>
        @endif
        <span>{{ $item->title }}</span>
        @if($promoted ?? false)
            <span class="rounded-full bg-sand px-1.5 py-0.5 font-ui text-[9px] font-bold uppercase tracking-wider text-brand-900">Ad</span>
        @endif
    </a>
</article>
