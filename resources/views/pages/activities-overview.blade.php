@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $isFiltered = $filters['q'] !== '' || $filters['area'] || $filters['family'] || $filters['booking'];
        $resetUrl = '/activities/#activities-browse';
        $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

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
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">{{ $page->metaString('ao_hero_eyebrow', 'Phuket Activities & Experiences') }}</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            @if($page->metaString('ao_intro'))
                <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($page->metaString('ao_intro')) !!}</div>
            @endif
            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                <x-stat :value="$stats['total']" label="Things to do" />
                <x-stat :value="$stats['areas']" label="Areas covered" />
                <x-stat :value="$stats['bookable']" label="Bookable online" />
                <x-stat :value="$stats['family']" label="Family-friendly" />
            </div>
        </x-container>
    </section>

    @if($featuredActivities->isNotEmpty() && ! $isFiltered)
        <section class="py-14">
            <x-container>
                <x-section-heading eyebrow="Don't miss" title="Featured Activities" intro="Island trips, viewpoints and experiences worth planning around." class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featuredActivities as $activity)
                        @include('partials.cards.activity', ['item' => $activity])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($areas->isNotEmpty())
        <section class="bg-brand-50/60 py-14">
            <x-container>
                <x-section-heading eyebrow="Explore by area" title="Things to Do Around Phuket" intro="Pick the part of the island you are staying in — boat trips, viewpoints, markets and rainy-day ideas are spread all over." class="mb-8" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($areas->take(8) as $area)
                        <a href="/activities/?area={{ $area['city']->id }}#activities-browse" class="group relative flex h-32 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card transition hover:-translate-y-1 hover:shadow-lift {{ $filters['area'] === $area['city']->id ? 'ring-2 ring-accent' : '' }}">
                            @if($area['city']->featuredImage)
                                <img src="{{ $area['city']->featuredImage->url('medium_large') }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-900/40 to-transparent"></div>
                            <div class="relative mt-auto w-full p-4">
                                <p class="font-card text-base font-semibold text-white">{{ $area['city']->title }}</p>
                                <p class="font-ui text-[11px] font-medium uppercase tracking-wider text-brand-100">{{ $area['count'] }} {{ \Illuminate\Support\Str::plural('activity', $area['count']) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section id="activities-browse" class="scroll-mt-32 py-14">
        <x-container>
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="Find something to do" title="All Things to Do in Phuket" intro="Search by name or area, then narrow to family-friendly or bookable experiences." />
                <p class="shrink-0 font-ui text-sm text-slate-500">Showing <strong class="text-brand-900">{{ $activities->count() }}</strong> of {{ $allActivities->count() }} activities</p>
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                <a href="/activities/?booking=1#activities-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['booking'] ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">Bookable online</a>
                <a href="/activities/?family=1#activities-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['family'] ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">Family-friendly</a>
            </div>

            <form method="get" action="/activities/#activities-browse" data-auto-submit class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="activity-q" class="{{ $labelClass }}">Search</label>
                        <input id="activity-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Activity name or area" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label for="activity-area" class="{{ $labelClass }}">Area</label>
                        <select id="activity-area" name="area" class="{{ $fieldClass }}">
                            <option value="">All areas</option>
                            @foreach($areas as $area)
                                <option value="{{ $area['city']->id }}" @selected($filters['area'] === $area['city']->id)>{{ $area['city']->title }} ({{ $area['count'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="activity-booking" class="{{ $labelClass }}">Booking</label>
                        <select id="activity-booking" name="booking" class="{{ $fieldClass }}">
                            <option value="">Any activity</option>
                            <option value="1" @selected($filters['booking'])>Bookable online</option>
                        </select>
                    </div>
                    <div>
                        <label for="activity-family" class="{{ $labelClass }}">Who's coming</label>
                        <select id="activity-family" name="family" class="{{ $fieldClass }}">
                            <option value="">Anyone</option>
                            <option value="1" @selected($filters['family'])>Family-friendly</option>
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
                @forelse($activities as $activity)
                    @include('partials.cards.activity', ['item' => $activity, 'promoted' => in_array($activity->id, $promotedIds ?? [], true)])
                    @if($loop->iteration === 3)
                        <x-banner placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="font-card text-lg font-semibold text-brand-900">No activities match those filters</p>
                        <p class="mt-1 text-slate-500">Try widening your search or clearing the filters.</p>
                        <a href="{{ $resetUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Reset filters</a>
                    </div>
                @endforelse
            </div>
        </x-container>
    </section>

    @if($page->metaString('ao_about_activities') || $page->metaString('ao_practical_tips'))
        <section class="bg-brand-50/60 py-14">
            <x-container>
                <div class="grid gap-6 lg:grid-cols-2">
                    @if($page->metaString('ao_about_activities'))
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">About Phuket Activities</h2>
                            <div class="entry-content mt-4">{!! $html($page->metaString('ao_about_activities')) !!}</div>
                        </article>
                    @endif
                    @if($page->metaString('ao_practical_tips'))
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">Practical Tips</h2>
                            <div class="entry-content mt-4">{!! $html($page->metaString('ao_practical_tips')) !!}</div>
                        </article>
                    @endif
                </div>
            </x-container>
        </section>
    @endif

    @if($featuredPosts->isNotEmpty())
        <section class="py-14">
            <x-container>
                <x-section-heading eyebrow="Read next" title="Related Phuket Guides" class="mb-8" />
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
                    @if($page->metaString('ao_seo_closing'))
                        <div class="entry-content">{!! $html($page->metaString('ao_seo_closing')) !!}</div>
                    @endif
                    @include('partials.faqs', ['faqs' => $page->faqs])
                </div>
                <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h3 class="font-display text-lg font-bold text-brand-900">Plan the rest of the trip</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Check the weather, choose a base and pair your activities with a great beach day.</p>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="/weather-guide/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Phuket weather guide</a>
                            <a href="/beaches/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Best beaches in Phuket</a>
                            <a href="/hotels-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Where to stay</a>
                            <a href="/complete-guide-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Complete Phuket guide</a>
                        </div>
                    </div>
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </section>
@endsection
