@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $isFiltered = $filters['q'] !== '' || $filters['area'] || $filters['band'] !== '' || $filters['for'] !== '' || $filters['type'] !== '' || $filters['setting'] !== '';
        $resetUrl = '/hotels-phuket/#hotels-browse';
        $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $bookingSearchUrl = \App\Support\Affiliate::enabled()
            ? \App\Support\Affiliate::bookingSearchUrl('Phuket', [], 'hotels-overview')
            : null;
    @endphp

    @section('body-class', $bookingSearchUrl ? 'pb-28 lg:pb-0' : '')

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        @if($page->featuredImage)
            <img src="{{ $page->featuredImage->url() }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/90 via-brand-900/85 to-brand-800/80"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        @endif
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">{{ $page->metaString('kho_hero_eyebrow', 'Phuket Hotels & Stays') }}</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            @if($page->metaString('kho_intro'))
                <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($page->metaString('kho_intro')) !!}</div>
            @endif
            @if($bookingSearchUrl)
                <div class="mt-7 flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-4">
                    <a href="{{ $bookingSearchUrl }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($bookingSearchUrl) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 text-center font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                        <i class="fa-solid fa-bed" aria-hidden="true"></i> Compare hotels on Booking.com
                    </a>
                    <span class="text-xs leading-relaxed text-brand-50/70">Live rates &amp; availability · we may earn a commission</span>
                </div>
            @endif
            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                <x-stat :value="$stats['total']" label="Hotels listed" />
                <x-stat :value="$stats['areas']" label="Areas covered" />
                <x-stat :value="$stats['families']" label="Family-friendly" />
                <x-stat :value="$stats['beachfront']" label="Beachfront stays" />
            </div>
        </x-container>
    </section>

    @if($featuredHotels->isNotEmpty() && ! $isFiltered)
        <section class="py-14">
            <x-container>
                <x-section-heading eyebrow="Editor's picks" title="Featured Hotels" intro="A few standout stays to start your shortlist." class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featuredHotels as $hotel)
                        @include('partials.cards.hotel', ['item' => $hotel])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($areas->isNotEmpty())
        <section class="bg-brand-50/60 py-14">
            <x-container>
                <x-section-heading eyebrow="Pick your base" title="Where to Stay in Phuket" intro="Choose an area first — nightlife, family beaches, quiet coves and local food are in different parts of the island." class="mb-8" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($areas->take(8) as $area)
                        <a href="/hotels-phuket/?area={{ $area['city']->id }}#hotels-browse" class="group relative flex h-32 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card transition hover:-translate-y-1 hover:shadow-lift {{ $filters['area'] === $area['city']->id ? 'ring-2 ring-accent' : '' }}">
                            @if($area['city']->featuredImage)
                                <img src="{{ $area['city']->featuredImage->url('medium_large') }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-900/40 to-transparent"></div>
                            <div class="relative mt-auto w-full p-4">
                                <p class="font-card text-base font-semibold text-white">{{ $area['city']->title }}</p>
                                <p class="font-ui text-[11px] font-medium uppercase tracking-wider text-brand-100">{{ $area['count'] }} {{ \Illuminate\Support\Str::plural('hotel', $area['count']) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section id="hotels-browse" class="scroll-mt-32 py-14">
        <x-container>
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="Browse all" title="All Hotels & Resorts" intro="Filter by area, nightly budget, property type and who you are travelling with." />
                <p class="shrink-0 font-ui text-sm text-slate-500">Showing <strong class="text-brand-900">{{ $hotels->count() }}</strong> of {{ $allHotels->count() }} hotels</p>
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                @foreach(['families' => 'Family-friendly', 'couples' => 'For couples', 'adults_only' => 'Adults only', 'beach' => 'Beach lovers', 'honeymoon' => 'Honeymoon'] as $key => $label)
                    @if(isset($bestForOptions[$key]))
                        <a href="/hotels-phuket/?for={{ $key }}#hotels-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['for'] === $key ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">{{ $label }}</a>
                    @endif
                @endforeach
                @if(isset($settingOptions['beachfront']))
                    <a href="/hotels-phuket/?setting=beachfront#hotels-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['setting'] === 'beachfront' ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">Beachfront</a>
                @endif
            </div>

            <form method="get" action="/hotels-phuket/#hotels-browse" data-auto-submit class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="sm:col-span-2">
                        <label for="hotel-q" class="{{ $labelClass }}">Search</label>
                        <input id="hotel-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Hotel name or area" class="{{ $fieldClass }}">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="hotel-area" class="{{ $labelClass }}">Area</label>
                        <select id="hotel-area" name="area" class="{{ $fieldClass }}">
                            <option value="">All areas</option>
                            @foreach($areas as $area)
                                <option value="{{ $area['city']->id }}" @selected($filters['area'] === $area['city']->id)>{{ $area['city']->title }} ({{ $area['count'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hotel-band" class="{{ $labelClass }}">Budget</label>
                        <select id="hotel-band" name="band" class="{{ $fieldClass }}">
                            <option value="">Any budget</option>
                            @foreach($bandOptions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['band'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hotel-for" class="{{ $labelClass }}">Best for</label>
                        <select id="hotel-for" name="for" class="{{ $fieldClass }}">
                            <option value="">Anyone</option>
                            @foreach($bestForOptions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['for'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hotel-type" class="{{ $labelClass }}">Property</label>
                        <select id="hotel-type" name="type" class="{{ $fieldClass }}">
                            <option value="">All types</option>
                            @foreach($typeOptions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i> Apply filters
                    </button>
                    @if($isFiltered)
                        <a href="{{ $resetUrl }}" class="inline-flex items-center gap-1.5 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">
                            <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i> Clear filters
                        </a>
                    @endif
                </div>
            </form>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($hotels as $hotel)
                    @include('partials.cards.hotel', ['item' => $hotel, 'promoted' => in_array($hotel->id, $promotedIds ?? [], true)])
                    @if($loop->iteration === 3)
                        <x-banner placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="font-card text-lg font-semibold text-brand-900">No hotels match those filters</p>
                        <p class="mt-1 text-slate-500">Try widening your search or clearing the filters.</p>
                        <a href="{{ $resetUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Reset filters</a>
                    </div>
                @endforelse
            </div>

            @if($bookingSearchUrl)
                <div class="mt-10 flex flex-col items-start gap-5 rounded-2xl bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 p-6 text-white shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-sand">Compare live rates</p>
                        <h3 class="mt-1 font-display text-xl font-bold text-white sm:text-2xl">Ready to pick your Phuket hotel?</h3>
                        <p class="mt-1.5 max-w-xl text-[15px] leading-relaxed text-brand-50/85">See today's prices, availability and room options for hotels across Phuket.</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-start gap-1.5 sm:items-end">
                        <a href="{{ $bookingSearchUrl }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($bookingSearchUrl) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 text-center font-card text-sm font-semibold text-white transition hover:bg-accent-dark">
                            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Check Phuket hotel prices
                        </a>
                        <span class="text-[11px] text-brand-50/65">We may earn a commission · at no extra cost to you</span>
                    </div>
                </div>
            @endif
        </x-container>
    </section>

    @if($page->metaString('kho_about_stays') || $page->metaString('kho_stay_tips'))
        <section class="bg-brand-50/60 py-14">
            <x-container>
                <div class="grid gap-6 lg:grid-cols-2">
                    @if($page->metaString('kho_about_stays'))
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">About Staying in Phuket</h2>
                            <div class="entry-content mt-4">{!! $html($page->metaString('kho_about_stays')) !!}</div>
                        </article>
                    @endif
                    @if($page->metaString('kho_stay_tips'))
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">Stay Tips</h2>
                            <div class="entry-content mt-4">{!! $html($page->metaString('kho_stay_tips')) !!}</div>
                        </article>
                    @endif
                </div>
            </x-container>
        </section>
    @endif

    @if($featuredPosts->isNotEmpty())
        <section class="py-14">
            <x-container>
                <x-section-heading eyebrow="Area guides" title="Where to Stay Guides" class="mb-8" />
                @if($page->metaString('kho_guides_intro'))
                    <div class="entry-content mb-8 max-w-3xl">{!! $html($page->metaString('kho_guides_intro')) !!}</div>
                @endif
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featuredPosts as $post)
                        @include('partials.cards.blog', ['item' => $post])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section class="bg-brand-50/60 py-14">
        <x-container>
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    @if($page->metaString('kho_seo_closing'))
                        <div class="entry-content">{!! $html($page->metaString('kho_seo_closing')) !!}</div>
                    @endif
                    @include('partials.faqs', ['faqs' => $page->faqs])
                </div>
                <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h3 class="font-display text-lg font-bold text-brand-900">Still planning your stay?</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Compare areas, check the beaches and put the rest of your Phuket trip together.</p>
                        <div class="mt-4 flex flex-col gap-2">
                            @if($bookingSearchUrl)
                                <a href="{{ $bookingSearchUrl }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($bookingSearchUrl) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Search stays on Booking.com</a>
                            @endif
                            <a href="/complete-guide-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full {{ $bookingSearchUrl ? 'border border-brand-200 text-brand-700 transition hover:border-brand-600 hover:bg-brand-50' : 'bg-accent text-white transition hover:bg-accent-dark' }} px-5 py-2.5 font-card text-sm font-medium">Open the complete guide</a>
                            <a href="/beaches/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Phuket beaches guide</a>
                            <a href="/activities/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Things to do</a>
                        </div>
                        @if($bookingSearchUrl)
                            @include('partials.affiliate-disclosure')
                        @endif
                    </div>
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </section>

    @include('partials.mobile-booking-bar', [
        'url' => $bookingSearchUrl,
        'label' => 'Search hotels',
        'eyebrow' => 'Phuket hotels & resorts',
        'headline' => 'Compare Phuket hotel rates',
        'disclosure' => true,
    ])
@endsection
