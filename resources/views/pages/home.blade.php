@extends('layouts.app')

@section('content')
    @php
        $heroImageId = (int) ($page?->metaString('home_hero_image') ?? 0);
        $heroImage = $heroImageId ? \App\Models\Media::find($heroImageId) : null;
        $heroEyebrow = $page?->metaString('home_hero_eyebrow', 'Discover') ?? 'Discover';
        $heroTitle = $page?->metaString('home_hero_title', 'Phuket, Thailand') ?? 'Phuket, Thailand';
        $heroSubtitle = $page?->metaString('home_hero_subtitle', 'Beaches, culture, adventure. Your complete guide to the best of Phuket.') ?? '';
        $heroPlaceholder = $page?->metaString('home_hero_search_placeholder', 'Search for beaches, activities, food, hotels…') ?? '';
        $heroCtaLabel = $page?->metaString('home_hero_cta_label') ?? '';
        $heroCtaUrl = \App\Support\Html::relativeUrl($page?->metaString('home_hero_cta_url')) ?: '/complete-guide-phuket/';
        $destTitle = $page?->metaString('home_destinations_title', 'Popular Destinations') ?? 'Popular Destinations';
        $destIntro = $page?->metaString('home_destinations_intro') ?? '';
    @endphp

    <section class="home-hero relative bg-brand-800">
        <div class="pointer-events-none absolute inset-0 isolate overflow-hidden">
            @if($heroImage)
                <img src="{{ $heroImage->url() }}" alt="" class="absolute inset-0 h-full w-full object-cover object-center" fetchpriority="high">
                <div class="absolute inset-0 bg-gradient-to-b from-brand-950/80 via-brand-900/70 to-brand-900/85"></div>
            @else
                <div class="absolute inset-0 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            @endif
            <div class="absolute -left-24 bottom-0 h-72 w-72 rounded-full bg-sun/20 blur-3xl"></div>
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-sand/20 blur-3xl"></div>
        </div>

        <x-container class="relative py-16 text-center sm:py-20 lg:py-28">
            <div class="mx-auto max-w-3xl">
                <p class="font-script text-3xl text-sand sm:text-4xl">{{ $heroEyebrow }}</p>
                <h1 class="mt-2 font-display text-4xl font-bold leading-tight text-white drop-shadow-[0_2px_24px_rgba(0,0,0,0.25)] sm:text-5xl lg:text-6xl">{{ $heroTitle }}</h1>
                <p class="mx-auto mt-4 max-w-2xl text-lg leading-relaxed text-white/90 sm:text-xl">{{ $heroSubtitle }}</p>

                @include('partials.search-form', [
                    'variant' => 'hero',
                    'inputId' => 'hero-search-field',
                    'placeholder' => $heroPlaceholder,
                    'value' => (string) request('s', ''),
                ])

                <div class="mt-5 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 font-ui text-xs font-medium text-white/80 sm:text-[13px]">
                    <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-clock-rotate-left text-sand" aria-hidden="true"></i>Updated {{ now()->format('F Y') }}</span>
                    <a href="/authors/" class="inline-flex items-center gap-1.5 transition hover:text-sand"><i class="fa-solid fa-compass text-sand" aria-hidden="true"></i>Curated by our Phuket team</a>
                </div>

                @if($heroCtaLabel !== '')
                    <a class="mt-7 inline-flex items-center justify-center gap-2 rounded-full bg-white px-7 py-3 font-card text-[15px] font-medium text-brand-800 transition hover:-translate-y-0.5 hover:bg-sand hover:text-brand-900" href="{{ $heroCtaUrl }}">
                        {{ $heroCtaLabel }} <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </x-container>
    </section>

    <section class="relative z-30 -mt-8 pb-2">
        <x-container>
            <div class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-lift sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['icon' => 'fa-umbrella-beach', 'title' => 'Beaches', 'text' => 'Swimming, sunsets & quiet coves', 'url' => '/beaches/'],
                    ['icon' => 'fa-compass', 'title' => 'Things to do', 'text' => 'Tours, culture & island trips', 'url' => '/activities/'],
                    ['icon' => 'fa-bed', 'title' => 'Hotels & stays', 'text' => 'Resorts, villas & budget rooms', 'url' => '/hotels-phuket/'],
                    ['icon' => 'fa-utensils', 'title' => 'Where to eat', 'text' => 'Street food to fine dining', 'url' => '/restaurants-phuket/'],
                ] as $quick)
                    <a href="{{ $quick['url'] }}" class="group flex items-center gap-3 rounded-xl p-3 transition hover:bg-brand-50">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                            <i class="fa-solid {{ $quick['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <span>
                            <span class="block font-card text-[15px] font-semibold text-brand-900">{{ $quick['title'] }}</span>
                            <span class="block text-[13px] text-slate-500">{{ $quick['text'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </x-container>
    </section>

    <section id="trip-planner" class="relative overflow-hidden py-14 sm:py-16">
        <div class="pointer-events-none absolute -left-24 top-10 h-72 w-72 rounded-full bg-sun/15 blur-3xl"></div>
        <x-container class="relative">
            <div class="grid items-center gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1 font-ui text-[11px] font-semibold uppercase tracking-[0.16em] text-brand-700">
                        <i class="fa-solid fa-wand-magic-sparkles text-[10px]" aria-hidden="true"></i> New · free trip planner
                    </p>
                    <h2 class="mt-4 font-display text-3xl font-bold leading-tight text-brand-900 sm:text-4xl">Plan your whole Phuket trip in minutes</h2>
                    <p class="mt-3 max-w-xl text-lg leading-relaxed text-slate-600">Stop juggling tabs, notes and screenshots. Tell us who is travelling, how busy you want each day and what you love — we'll build a day-by-day Phuket trip plan from our locally researched beaches, restaurants, activities and stays.</p>

                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach([
                            ['icon' => 'fa-calendar-days', 'text' => 'Day-by-day plan with morning, afternoon, evening and night ideas'],
                            ['icon' => 'fa-sliders', 'text' => 'Tailored to couples, families, friends or solo travellers'],
                            ['icon' => 'fa-bed', 'text' => 'Best-fit base area and hotel suggestions for your budget'],
                            ['icon' => 'fa-share-nodes', 'text' => 'Save, edit, print and share your trip plan for free'],
                        ] as $plannerPoint)
                            <li class="flex items-start gap-2.5 text-[15px] leading-snug text-slate-700">
                                <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><i class="fa-solid {{ $plannerPoint['icon'] }} text-[11px]" aria-hidden="true"></i></span>
                                {{ $plannerPoint['text'] }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ route('planner.index') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-7 py-3 font-card text-[15px] font-medium text-white shadow-card transition hover:-translate-y-0.5 hover:bg-accent-dark">
                            Open the trip planner <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                        </a>
                        <span class="text-xs text-slate-500">Free · preview without signing up</span>
                    </div>
                </div>

                <div class="relative">
                    <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-gradient-to-br from-brand-100 via-brand-50 to-sand/40 blur-2xl" aria-hidden="true"></div>
                    <form method="GET" action="{{ route('planner.index') }}" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-lift sm:p-6">
                        <input type="hidden" name="plan" value="1">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Quick start</p>
                        <h3 class="mt-1 font-display text-xl font-bold text-brand-900">Get a sample trip plan in one click</h3>
                        <p class="mt-1 text-sm text-slate-500">Pick a trip length and who's coming — we'll do the rest.</p>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="home-planner-days" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Trip length</label>
                                <select id="home-planner-days" name="days" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 font-sans text-sm text-slate-800 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                                    @foreach([3, 4, 5, 7, 10] as $presetDays)
                                        <option value="{{ $presetDays }}" @selected($presetDays === 5)>{{ $presetDays }} days</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="home-planner-party" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Who's coming?</label>
                                <select id="home-planner-party" name="party" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 font-sans text-sm text-slate-800 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                                    @foreach(config('trips.party') as $key => $option)
                                        <option value="{{ $key }}" @selected($key === 'couple')>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-brand-700">
                            <i class="fa-solid fa-wand-magic-sparkles text-sm" aria-hidden="true"></i> Plan my Phuket trip
                        </button>
                        <p class="mt-2.5 text-center text-xs text-slate-500">Then fine-tune pace, budget, interests and dates on the planner page.</p>
                    </form>
                </div>
            </div>
        </x-container>
    </section>

    @include('partials.monthly-guide', ['monthlyGuides' => $monthlyGuides])

    @php $inFeedBanner = \App\Support\Advertise::bannerForPlacement('in_feed'); @endphp
    @if($inFeedBanner)
        <section class="py-8" data-banner-region="in_feed">
            <x-container>
                <x-banner placement="in_feed" :banner="$inFeedBanner" />
            </x-container>
        </section>
    @endif

    @if(! empty($map['markers']))
        <section id="explore-map" class="scroll-mt-32 bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading
                    eyebrow="Find your way"
                    title="Explore Phuket on the Map"
                    intro="Browse beaches, hotels, restaurants, activities and nightlife in one interactive map of the island."
                    align="center"
                    class="mb-8"
                />
                <x-map
                    :markers="$map['markers']"
                    :categories="$map['categories']"
                    :fit="true"
                    :filterable="true"
                    height="h-[420px] sm:h-[520px] lg:h-[600px]"
                    label="Interactive map of Phuket places"
                />
            </x-container>
        </section>
    @endif

    @if($cities->isNotEmpty())
        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading :eyebrow="'Explore the island'" :title="$destTitle" :intro="$destIntro !== '' ? $destIntro : null" align="center" class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($cities as $city)
                        <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
                            <a href="{{ $city->urlPath() }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">
                                @if($city->featuredImage)
                                    <div class="relative aspect-[16/10] overflow-hidden bg-brand-50">
                                        <img src="{{ $city->featuredImage->url('medium_large') }}" alt="{{ $city->featuredImage->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                        @if($city->metaString('city_atmosphere'))
                                            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800 shadow-sm backdrop-blur">{{ $city->metaString('city_atmosphere') }}</span>
                                        @endif
                                    </div>
                                @endif
                                <div class="p-5">
                                    <h3 class="font-card text-xl font-semibold text-brand-900 transition-colors group-hover:text-brand-600">{{ $city->title }}</h3>
                                    <p class="mt-2 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ \App\Support\Html::plainText($city->metaString('city_overview'), 140) }}</p>
                                </div>
                            </a>
                        </article>
                        @if($loop->iteration === 3)
                            <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        @endif
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($beaches->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Sun, sand & sea" title="Best Beaches in Phuket" intro="Explore the island's most beautiful beaches and hidden coves." />
                    <a class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white" href="/beaches/">View all beaches <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($beaches as $beach)
                        @include('partials.cards.beach', ['item' => $beach])
                        @if($loop->iteration === 3)
                            <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        @endif
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($activities->isNotEmpty())
        <section class="py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Experiences" title="Top Things to Do in Phuket" intro="Island trips, viewpoints, culture and family days out." />
                    <a class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white" href="/activities/">All things to do <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="flex flex-wrap gap-3">
                    @foreach($activities as $activity)
                        @include('partials.cards.chip', ['item' => $activity, 'promoted' => in_array($activity->id, $promotedIds ?? [], true)])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($restaurants->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Eat & drink" title="Where to Eat in Phuket" intro="From street food to fine dining and beachfront seafood." />
                    <a class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white" href="/restaurants-phuket/">All restaurants <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($restaurants as $restaurant)
                        @include('partials.cards.restaurant', ['item' => $restaurant, 'promoted' => in_array($restaurant->id, $promotedIds ?? [], true)])
                        @if($loop->iteration === 3)
                            <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        @endif
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($hotels->isNotEmpty())
        <section class="py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Sleep well" title="Hotels & Stays" intro="Compare places to stay by area, budget and traveller type." />
                    <a class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white" href="/hotels-phuket/">All hotels <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach($hotels as $hotel)
                        @include('partials.cards.hotel', ['item' => $hotel, 'promoted' => in_array($hotel->id, $promotedIds ?? [], true)])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($guides->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Travel smarter" title="Latest Phuket Guides" intro="Practical, up-to-date travel advice for your trip." />
                    <a class="inline-flex shrink-0 items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white" href="/blog/">Visit the blog <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($guides as $guide)
                        @include('partials.cards.blog', ['item' => $guide, 'promoted' => in_array($guide->id, $promotedIds ?? [], true)])
                        @if($loop->iteration === 3)
                            <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        @endif
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section class="py-12 sm:py-14">
        <x-container>
            @include('partials.advertise-cta', ['variant' => 'banner'])
        </x-container>
    </section>

    @php
        $ctaTitle = $page?->metaString('home_cta_title', 'Plan Your Phuket Adventure') ?? '';
        $ctaText = $page?->metaString('home_cta_text') ?? '';
        $ctaButton = $page?->metaString('home_cta_button_label', 'Start Exploring') ?? '';
        $ctaUrl = \App\Support\Html::relativeUrl($page?->metaString('home_cta_button_url')) ?: '/complete-guide-phuket/';
    @endphp

    <section class="relative overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 py-14 sm:py-16">
        <div class="pointer-events-none absolute -left-20 bottom-0 h-64 w-64 rounded-full bg-sun/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-72 w-72 rounded-full bg-cyan-400/20 blur-3xl"></div>
        <x-container class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <h2 class="font-display text-3xl font-bold text-white sm:text-4xl">{{ $ctaTitle }}</h2>
                @if($ctaText !== '')
                    <p class="mt-3 text-lg leading-relaxed text-brand-50/90">{{ $ctaText }}</p>
                @endif
            </div>
            @if($ctaButton !== '')
                <a class="inline-flex shrink-0 items-center gap-2 rounded-full bg-accent px-8 py-3.5 font-card text-base font-medium text-white shadow-lift transition hover:-translate-y-0.5 hover:bg-accent-dark" href="{{ $ctaUrl }}">
                    {{ $ctaButton }} <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            @endif
        </x-container>
    </section>
@endsection
