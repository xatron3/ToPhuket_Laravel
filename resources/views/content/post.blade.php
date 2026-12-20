@extends('layouts.app')

@section('content')
    <article class="single single-post bg-white">
        <header class="border-b border-slate-200 bg-brand-50/70">
            <x-container class="py-9 sm:py-12">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs])
                @if($content->categoryList()->isNotEmpty())
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach($content->categoryList() as $category)
                            <a href="{{ $category->urlPath() }}" class="rounded-full bg-white px-3 py-1 font-ui text-xs font-semibold text-brand-700 shadow-sm transition hover:bg-brand-600 hover:text-white">{{ $category->name }}</a>
                        @endforeach
                    </div>
                @endif
                <h1 class="mt-3 max-w-4xl font-display text-3xl font-bold leading-tight text-brand-900 sm:text-4xl lg:text-[2.75rem]">{{ $content->title }}</h1>
                @if($promoted ?? false)
                    <div class="mt-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-sand px-3 py-1 font-ui text-[11px] font-bold uppercase tracking-wider text-brand-900"><i class="fa-solid fa-star text-[9px]" aria-hidden="true"></i> Sponsored</span></div>
                @endif
                <div class="mt-4">
                    @include('partials.author-byline', ['author' => $content->author, 'content' => $content, 'showReadingTime' => true])
                </div>
            </x-container>
        </header>

        <x-container class="py-10 lg:py-12">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="min-w-0 space-y-10">
                    @if($content->featuredImage)
                        <figure class="overflow-hidden rounded-2xl shadow-card">
                            <img src="{{ $content->featuredImage->url() }}" alt="{{ $content->featuredImage->altText() }}" fetchpriority="high" class="h-auto w-full"
                                @if($content->featuredImage->width) width="{{ $content->featuredImage->width }}" height="{{ $content->featuredImage->height }}" @endif>
                        </figure>
                    @endif

                    <div class="entry-content" data-entry-body>{!! $body !!}</div>

                    <x-ad placement="article_end" />

                    @if($content->hasCoordinates())
                        <x-map
                            :lat="$content->latitude()"
                            :lng="$content->longitude()"
                            :zoom="14"
                            :title="$content->title"
                            type="post"
                            type-label="Guide"
                            :label="'Map for '.$content->title"
                            :markers="$map['markers']"
                            :categories="$map['categories']"
                            :filterable="true"
                            :fit-on-filter="true"
                        />
                    @endif

                    @include('partials.faqs', ['faqs' => $content->faqs])

                    @include('partials.author-box', ['author' => $content->author])

                    @if($content->tagList()->isNotEmpty())
                        <footer class="flex flex-wrap items-center gap-2 border-t border-slate-200 pt-5">
                            <span class="font-ui text-xs font-semibold uppercase tracking-wider text-slate-500">Tags:</span>
                            @foreach($content->tagList() as $tag)
                                <a href="{{ $tag->urlPath() }}" class="rounded-full bg-brand-50 px-3 py-1.5 font-ui text-xs font-medium text-brand-700 transition hover:bg-brand-600 hover:text-white">{{ $tag->name }}</a>
                            @endforeach
                        </footer>
                    @endif
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    @include('partials.planner-cta', [
                        'headline' => 'Turn this guide into a real trip plan',
                        'text' => 'Answer six quick questions and get a personalised day-by-day Phuket trip plan — free, editable and shareable.',
                    ])
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Plan your trip</p>
                        <h2 class="mt-1 font-display text-lg font-bold text-brand-900">Phuket travel guide</h2>
                        <ul class="mt-3 space-y-1">
                            @foreach([
                                ['label' => 'Best beaches', 'url' => '/beaches/'],
                                ['label' => 'Things to do', 'url' => '/activities/'],
                                ['label' => 'Hotels & stays', 'url' => '/hotels-phuket/'],
                                ['label' => 'Restaurants', 'url' => '/restaurants-phuket/'],
                                ['label' => 'Weather guide', 'url' => '/weather-guide/'],
                            ] as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 font-ui text-sm font-medium text-brand-800 transition hover:bg-brand-50 hover:text-brand-600">
                                        {{ $link['label'] }} <i class="fa-solid fa-arrow-right text-[10px] text-accent" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                        <h2 class="font-display text-lg font-bold text-brand-900">Complete Phuket guide</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Trip plans, transport, where to stay and what to pack — all in one place.</p>
                        <a href="/complete-guide-phuket/" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Open the guide</a>
                    </div>
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>

        @if($related->isNotEmpty())
            <section class="border-t border-slate-200 bg-brand-50/60 py-14">
                <x-container>
                    <x-section-heading eyebrow="Read next" title="Related Guides" class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($related as $item)
                            @include('partials.cards.blog', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif
    </article>
@endsection
