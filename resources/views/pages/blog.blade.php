@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $isFiltered = $filters['q'] !== '' || $filters['category'] !== '';
        $resetUrl = '/blog/#blog-browse';
        $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $chipActive = 'border-accent bg-accent text-white';
        $chipIdle = 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50';
        $categoryUrl = fn (string $slug): string => '/blog/?'.http_build_query(array_filter(
            ['q' => $filters['q'], 'category' => $slug],
            fn (string $value): bool => $value !== ''
        )).'#blog-browse';
        $navLinkClass = 'inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 font-ui text-xs font-semibold text-white backdrop-blur transition hover:border-white/60 hover:bg-white/20';
        $lead = $featured->first();
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        @if($heroImage)
            <img src="{{ $heroImage->url() }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/92 via-brand-900/88 to-brand-800/85"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        @endif
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">{{ $eyebrow }}</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($intro) !!}</div>

            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                <x-stat :value="$stats['guides']" label="Published guides" />
                <x-stat :value="$stats['topics']" label="Topics to explore" />
                <x-stat :value="$stats['authors']" label="Local writers" />
                <x-stat :value="$stats['updated']" label="Last updated" />
            </div>

            <nav class="mt-7 flex flex-wrap gap-2" aria-label="Blog sections">
                @if($featured->isNotEmpty())
                    <a href="#blog-picks" class="{{ $navLinkClass }}"><i class="fa-solid fa-star text-[10px] text-sand" aria-hidden="true"></i> Editor's picks</a>
                @endif
                @if($categories->isNotEmpty())
                    <a href="#blog-topics" class="{{ $navLinkClass }}"><i class="fa-solid fa-layer-group text-[10px] text-sand" aria-hidden="true"></i> Browse by topic</a>
                @endif
                <a href="#blog-browse" class="{{ $navLinkClass }}"><i class="fa-solid fa-list text-[10px] text-sand" aria-hidden="true"></i> All guides</a>
                <a href="/authors/" class="{{ $navLinkClass }}"><i class="fa-solid fa-pen-nib text-[10px] text-sand" aria-hidden="true"></i> Our writers</a>
                @if($weatherMonths->isNotEmpty())
                    <a href="#blog-weather" class="{{ $navLinkClass }}"><i class="fa-solid fa-cloud-sun text-[10px] text-sand" aria-hidden="true"></i> Weather by month</a>
                @endif
            </nav>
        </x-container>
    </section>

    @if($featured->isNotEmpty() && ! $isFiltered)
        <section id="blog-picks" class="scroll-mt-32 py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Start here" :title="$featuredTitle" intro="The guides our writers recommend reading first — practical, up to date and packed with local detail." />
                    <a href="#blog-browse" class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white">Browse all guides <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>

                <div class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                    <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
                        <a href="{{ $lead->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
                            <div class="relative aspect-[16/9] overflow-hidden bg-brand-50">
                                @if($lead->featuredImage)
                                    <img src="{{ $lead->featuredImage->url('medium_large') }}" alt="{{ $lead->featuredImage->altText() }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                @endif
                                @if($lead->primaryCategoryName())
                                    <span class="absolute left-4 top-4 rounded-full bg-brand-900/85 px-3 py-1 font-ui text-[11px] font-semibold text-white shadow-sm backdrop-blur">{{ $lead->primaryCategoryName() }}</span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-6 sm:p-7">
                                @if(in_array($lead->id, $promotedIds, true))
                                    <div class="mb-2">@include('partials.cards.sponsored')</div>
                                @endif
                                <h3 class="font-display text-2xl font-bold leading-tight text-brand-900 transition-colors group-hover:text-brand-600">{{ $lead->title }}</h3>
                                @if($lead->summary(190) !== '')
                                    <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ $lead->summary(190) }}</p>
                                @endif
                                <div class="mt-auto pt-5">
                                    @include('partials.author-byline', ['author' => $lead->author, 'content' => $lead, 'showReadingTime' => true])
                                </div>
                            </div>
                        </a>
                    </article>

                    @if($featured->count() > 1)
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                            @foreach($featured->slice(1) as $pick)
                                <article class="group flex overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
                                    <a href="{{ $pick->urlPath() }}" class="flex h-full w-full flex-col text-inherit no-underline hover:no-underline sm:flex-row">
                                        <div class="relative aspect-[16/10] w-full shrink-0 overflow-hidden bg-brand-50 sm:aspect-auto sm:w-44 lg:w-48">
                                            @if($pick->featuredImage)
                                                <img src="{{ $pick->featuredImage->url('medium') }}" alt="{{ $pick->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                            @endif
                                        </div>
                                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                                            @if($pick->primaryCategoryName())
                                                <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-accent">{{ $pick->primaryCategoryName() }}</p>
                                            @endif
                                            <h3 class="mt-1 font-card text-base font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $pick->title }}</h3>
                                            @if($pick->summary(110) !== '')
                                                <p class="mt-1.5 line-clamp-2 font-sans text-sm leading-relaxed text-slate-600">{{ $pick->summary(110) }}</p>
                                            @endif
                                            <div class="mt-auto flex flex-wrap items-center gap-2 pt-3 font-ui text-[11px] font-medium text-slate-500">
                                                @if($pick->published_at)
                                                    <time datetime="{{ $pick->published_at->toIso8601String() }}">{{ $pick->published_at->format('M j, Y') }}</time>
                                                @endif
                                                <span class="text-slate-300" aria-hidden="true">&middot;</span>
                                                <span>{{ $pick->readingTime() }} min read</span>
                                            </div>
                                        </div>
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-container>
        </section>
    @endif

    @if($categories->isNotEmpty())
        <section id="blog-topics" class="scroll-mt-32 bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Browse by topic" title="Phuket Guides by Topic" intro="Jump straight to the part of Phuket you are planning around — from beaches and islands to nightlife, food and where to stay." class="mb-8" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($categories as $category)
                        <a href="{{ $categoryUrl($category['slug']) }}" class="group relative flex h-36 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card transition hover:-translate-y-1 hover:shadow-lift {{ $filters['category'] === $category['slug'] ? 'ring-2 ring-accent' : '' }}" aria-label="Browse {{ $category['name'] }} guides">
                            @if($category['image'])
                                <img src="{{ $category['image']->url('medium_large') }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/90 via-brand-900/55 to-brand-900/15"></div>
                            <div class="relative mt-auto flex w-full items-end justify-between gap-3 p-5">
                                <div>
                                    <p class="font-card text-lg font-semibold leading-snug text-white">{{ $category['name'] }}</p>
                                    <p class="mt-0.5 font-ui text-[11px] font-medium uppercase tracking-wider text-brand-100">{{ $category['count'] }} {{ \Illuminate\Support\Str::plural('guide', $category['count']) }}</p>
                                </div>
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition group-hover:bg-accent"><i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section id="blog-browse" class="scroll-mt-32 py-14 sm:py-16">
        <x-container>
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="All guides" title="Browse Every Phuket Guide" intro="Search by keyword or narrow to a topic, then work through the archive a page at a time." />
                <p class="shrink-0 font-ui text-sm text-slate-500">
                    @if($guides->count() > 0)
                        Showing <strong class="text-brand-900">{{ $guides->firstItem() }}–{{ $guides->lastItem() }}</strong> of {{ $guides->total() }} {{ \Illuminate\Support\Str::plural('guide', $guides->total()) }}
                    @else
                        Showing <strong class="text-brand-900">0</strong> of {{ $posts->count() }} guides
                    @endif
                </p>
            </div>

            @if($categories->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ $resetUrl }}" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['category'] === '' ? $chipActive : $chipIdle }}">All topics <span class="opacity-70">({{ $posts->count() }})</span></a>
                    @foreach($categories as $category)
                        <a href="{{ $categoryUrl($category['slug']) }}" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['category'] === $category['slug'] ? $chipActive : $chipIdle }}">{{ $category['name'] }} <span class="opacity-70">({{ $category['count'] }})</span></a>
                    @endforeach
                </div>
            @endif

            <form method="get" action="/blog/#blog-browse" data-auto-submit class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label for="blog-q" class="{{ $labelClass }}">Search guides</label>
                        <input id="blog-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="e.g. beaches, nightlife, airport, food" class="{{ $fieldClass }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="blog-category" class="{{ $labelClass }}">Topic</label>
                        <select id="blog-category" name="category" class="{{ $fieldClass }}">
                            <option value="">All topics</option>
                            @foreach($categories as $category)
                                <option value="{{ $category['slug'] }}" @selected($filters['category'] === $category['slug'])>{{ $category['name'] }} ({{ $category['count'] }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search guides
                    </button>
                    @if($isFiltered)
                        <a href="{{ $resetUrl }}" class="inline-flex items-center gap-1.5 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">
                            <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i> Clear filters
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($guides as $post)
                    @include('partials.cards.blog', ['item' => $post, 'promoted' => in_array($post->id, $promotedIds, true), 'showExcerpt' => true])
                    @if($loop->iteration === 3)
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="font-card text-lg font-semibold text-brand-900">No guides match those filters</p>
                        <p class="mt-1 text-slate-500">Try a different keyword or browse another topic.</p>
                        <a href="{{ $resetUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Reset filters</a>
                    </div>
                @endforelse
            </div>

            @include('partials.pagination', ['paginator' => $guides, 'anchor' => '#blog-browse', 'label' => 'Blog guides pagination'])
        </x-container>
    </section>

    @if($weatherMonths->isNotEmpty())
        <section id="blog-weather" class="scroll-mt-32 bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Plan around the seasons" title="Phuket Weather by Month" intro="Monthly guides covering rainfall, temperatures and what to do in every season." />
                    <a href="/category/weather-guides/" class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white">All weather guides <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach($weatherMonths as $month)
                        <a href="{{ $month['url'] }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-card transition hover:-translate-y-1 hover:shadow-lift">
                            <span class="font-ui text-[10px] font-semibold uppercase tracking-wider text-accent">Weather guide</span>
                            <span class="mt-1 font-card text-base font-semibold text-brand-900 transition group-hover:text-brand-600">{{ $month['label'] }}</span>
                            <span class="mt-3 inline-flex items-center gap-1 font-ui text-[11px] font-medium text-brand-600">Read guide <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i></span>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section class="py-14 sm:py-16">
        <x-container>
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="min-w-0">
                    @if($seoClosing !== '')
                        <div class="entry-content">{!! $html($seoClosing) !!}</div>
                    @else
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">New here?</p>
                            <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">How to Use This Blog</h2>
                            <p class="mt-3 text-[15px] leading-relaxed text-slate-600">Every guide is written for travellers planning a trip to Phuket right now. Start with the editor's picks if you want the highlights, or jump straight to the topic you are researching.</p>
                            <ul class="mt-4 grid gap-2 text-[15px] leading-relaxed text-slate-600 sm:grid-cols-2">
                                <li class="flex gap-2"><i class="fa-solid fa-circle-check mt-1 text-[11px] text-brand-600" aria-hidden="true"></i><span><a href="#blog-picks" class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-2 transition hover:text-accent">Editor's picks</a> — the guides worth reading first.</span></li>
                                <li class="flex gap-2"><i class="fa-solid fa-circle-check mt-1 text-[11px] text-brand-600" aria-hidden="true"></i><span><a href="#blog-topics" class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-2 transition hover:text-accent">Browse by topic</a> — beaches, nightlife, food, stays and more.</span></li>
                                <li class="flex gap-2"><i class="fa-solid fa-circle-check mt-1 text-[11px] text-brand-600" aria-hidden="true"></i><span><a href="#blog-browse" class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-2 transition hover:text-accent">All guides</a> — search, filter and page through the archive.</span></li>
                                <li class="flex gap-2"><i class="fa-solid fa-circle-check mt-1 text-[11px] text-brand-600" aria-hidden="true"></i><span><a href="#blog-weather" class="font-medium text-brand-700 underline decoration-brand-200 underline-offset-2 transition hover:text-accent">Weather by month</a> — pick the best month for your trip.</span></li>
                            </ul>
                        </div>
                    @endif

                    @include('partials.faqs', ['faqs' => $page->faqs])

                    @if($page->author)
                        <div class="mt-8">
                            @include('partials.author-box', ['author' => $page->author])
                        </div>
                    @endif
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    @include('partials.planner-cta', [
                        'headline' => 'Turn a guide into a real trip plan',
                        'text' => 'Tell us your dates and travel style and get a personalised day-by-day Phuket itinerary — free, editable and shareable.',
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
                                ['label' => 'Cities & areas', 'url' => '/cities/'],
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
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </section>
@endsection
