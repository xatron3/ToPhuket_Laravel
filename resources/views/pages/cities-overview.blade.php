@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $plain = fn (?string $value, int $limit = 160) => \App\Support\Html::plainText((string) $value, $limit);
        $isFiltered = $filters['q'] !== '' || $filters['region'] !== '' || $filters['vibe'] !== '' || $filters['for'] !== '';
        $resetUrl = '/cities/#cities-browse';
        $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $intro = $page->metaString('cto_intro');
        $regionsIntro = $page->metaString('cto_regions_intro');
        $compareIntro = $page->metaString('cto_compare_intro');
        $about = $page->metaString('cto_about_areas');
        $tips = $page->metaString('cto_where_to_stay_tips');
        $guidesIntro = $page->metaString('cto_guides_intro');
        $seoClosing = $page->metaString('cto_seo_closing');
        $chipActive = 'border-accent bg-accent text-white';
        $chipIdle = 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50';
        $bestForLabels = [
            'Families' => 'Family-friendly',
            'Nightlife' => 'Nightlife',
            'Beaches' => 'Beaches',
            'Food' => 'Food & dining',
            'Culture' => 'Culture',
            'Relaxation' => 'Relaxation',
            'Adventure' => 'Adventure',
            'Diving' => 'Diving',
            'Shopping' => 'Shopping',
        ];
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        @if($page->featuredImage)
            <img src="{{ $page->featuredImage->url() }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/90 via-brand-900/85 to-brand-800/80"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        @endif
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">{{ $page->metaString('cto_hero_eyebrow', 'Phuket Areas & Neighbourhoods') }}</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            @if($intro !== '')
                <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($intro) !!}</div>
            @else
                <p class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90">Phuket is one island made up of very different towns, beach resorts and neighbourhoods. Compare regions, vibes and transfer times to choose the best base for your trip.</p>
            @endif
            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                <x-stat :value="$stats['total']" label="Areas covered" />
                <x-stat :value="$stats['regions']" label="Regions" />
                <x-stat :value="$stats['families']" label="Family-friendly" />
                <x-stat :value="$stats['nightlife']" label="Nightlife hubs" />
            </div>
        </x-container>
    </section>

    @if($featuredCities->isNotEmpty() && ! $isFiltered)
        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Editor's picks" title="Featured Phuket Areas" intro="Four bases that suit very different trips, from nightlife and shopping to quiet beaches and family days." class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($featuredCities as $city)
                        @include('partials.cards.city', ['item' => $city])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($regions->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Choose a region first" title="Phuket Areas by Region" class="mb-6" />
                @if($regionsIntro !== '')
                    <div class="entry-content mb-8 max-w-3xl">{!! $html($regionsIntro) !!}</div>
                @else
                    <p class="mb-8 max-w-3xl text-[17px] leading-relaxed text-slate-600">Phuket’s areas fall into five practical regions. Each has a different beach style, transfer time and atmosphere, so choose a region first and then narrow down the individual areas.</p>
                @endif
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($regions as $region)
                        <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift {{ $filters['region'] === $region['key'] ? 'ring-2 ring-accent' : '' }}">
                            <a href="/cities/?region={{ $region['key'] }}#cities-browse" class="relative block aspect-[16/9] overflow-hidden bg-brand-50" aria-label="Browse {{ $region['label'] }} areas">
                                @if($region['image'])
                                    <img src="{{ $region['image']->url('medium_large') }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    <span class="block h-full w-full bg-gradient-to-br from-brand-800 via-brand-700 to-brand-600"></span>
                                @endif
                                <span class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-brand-950/80 to-transparent"></span>
                                <span class="absolute left-3 top-3 rounded-full bg-brand-900/85 px-2.5 py-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-white backdrop-blur">{{ $region['count'] }} {{ \Illuminate\Support\Str::plural('area', $region['count']) }}</span>
                            </a>
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="font-card text-lg font-semibold leading-snug text-brand-900">
                                    <a href="/cities/?region={{ $region['key'] }}#cities-browse" class="transition-colors hover:text-brand-600">{{ $region['label'] }}</a>
                                </h3>
                                @if($region['intro'] !== '')
                                    <p class="mt-2 text-[15px] leading-relaxed text-slate-600">{{ $plain($region['intro'], 150) }}</p>
                                @endif
                                @if(! empty($region['members']))
                                    <div class="mt-auto flex flex-wrap gap-1.5 pt-4">
                                        @foreach($region['members'] as $member)
                                            <a href="{{ $member['url'] }}" class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700 transition hover:bg-brand-600 hover:text-white">{{ $member['title'] }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif
    @if($compareRows->isNotEmpty())
        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Side by side" title="Compare Phuket Areas" class="mb-6" />
                @if($compareIntro !== '')
                    <div class="entry-content mb-8 max-w-3xl">{!! $html($compareIntro) !!}</div>
                @endif
                <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card">
                    <table class="w-full min-w-[860px] border-collapse text-left text-[15px]">
                        <caption class="sr-only">Phuket areas compared by region, vibe, best for and airport transfer time</caption>
                        <thead>
                            <tr class="border-b border-slate-200 bg-brand-50">
                                <th scope="col" class="px-4 py-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800">Area</th>
                                <th scope="col" class="px-4 py-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800">Region</th>
                                <th scope="col" class="px-4 py-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800">Vibe</th>
                                <th scope="col" class="px-4 py-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800">Best for</th>
                                <th scope="col" class="px-4 py-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-800">From the airport</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($compareRows as $row)
                                <tr class="align-top transition hover:bg-brand-50/60">
                                    <th scope="row" class="whitespace-nowrap px-4 py-3.5">
                                        <a href="{{ $row['city']->urlPath() }}" class="font-card text-base font-semibold text-brand-900 transition-colors hover:text-brand-600">{{ $row['city']->title }}</a>
                                    </th>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <a href="/cities/?region={{ $row['region_key'] }}#cities-browse" class="font-ui text-xs font-semibold uppercase tracking-wider text-brand-600 transition hover:text-accent">{{ $row['region'] }}</a>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($row['vibe'] !== '')
                                            <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $row['vibe'] }}</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($row['best_for'] !== [])
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach(array_slice($row['best_for'], 0, 3) as $tag)
                                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[11px] font-medium text-slate-600">{{ $bestForLabels[$tag] ?? $tag }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $row['airport'] !== '' ? $row['airport'] : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 font-ui text-xs text-slate-500 md:hidden">Swipe the table sideways to see every column.</p>
            </x-container>
        </section>
    @endif
    <section id="cities-browse" class="scroll-mt-32 bg-brand-50/60 py-14 sm:py-16">
        <x-container>
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="Find your base" title="Browse All Phuket Areas" intro="Search by name or vibe, then narrow to a region or what the area is best for." />
                <p class="shrink-0 font-ui text-sm text-slate-500">Showing <strong class="text-brand-900">{{ $cities->count() }}</strong> of {{ $allCities->count() }} areas</p>
            </div>

            <div class="mt-6 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Vibe</span>
                    @foreach($vibeOptions as $vibe)
                        <a href="/cities/?vibe={{ urlencode($vibe) }}#cities-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['vibe'] === $vibe ? $chipActive : $chipIdle }}">{{ $vibe }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Best for</span>
                    @foreach($bestForOptions as $tag)
                        <a href="/cities/?for={{ urlencode($tag) }}#cities-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['for'] === $tag ? $chipActive : $chipIdle }}">{{ $bestForLabels[$tag] ?? $tag }}</a>
                    @endforeach
                </div>
            </div>

            <form method="get" action="/cities/#cities-browse" data-auto-submit class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="city-q" class="{{ $labelClass }}">Search</label>
                        <input id="city-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Area name or vibe" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label for="city-region" class="{{ $labelClass }}">Region</label>
                        <select id="city-region" name="region" class="{{ $fieldClass }}">
                            <option value="">All regions</option>
                            @foreach($regions as $region)
                                <option value="{{ $region['key'] }}" @selected($filters['region'] === $region['key'])>{{ $region['label'] }} ({{ $region['count'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="city-vibe" class="{{ $labelClass }}">Vibe</label>
                        <select id="city-vibe" name="vibe" class="{{ $fieldClass }}">
                            <option value="">Any vibe</option>
                            @foreach($vibeOptions as $vibe)
                                <option value="{{ $vibe }}" @selected($filters['vibe'] === $vibe)>{{ $vibe }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="city-for" class="{{ $labelClass }}">Best for</label>
                        <select id="city-for" name="for" class="{{ $fieldClass }}">
                            <option value="">Anyone</option>
                            @foreach($bestForOptions as $tag)
                                <option value="{{ $tag }}" @selected($filters['for'] === $tag)>{{ $bestForLabels[$tag] ?? $tag }}</option>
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
                @forelse($cities as $city)
                    @include('partials.cards.city', ['item' => $city])
                    @if($loop->iteration === 3)
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="font-card text-lg font-semibold text-brand-900">No areas match those filters</p>
                        <p class="mt-1 text-slate-500">Try widening your search or clearing the filters.</p>
                        <a href="{{ $resetUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Reset filters</a>
                    </div>
                @endforelse
            </div>
        </x-container>
    </section>

    @if($about !== '' || $tips !== '')
        <section class="py-14 sm:py-16">
            <x-container>
                <div class="grid gap-6 lg:grid-cols-2">
                    @if($about !== '')
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">About Phuket Areas</h2>
                            <div class="entry-content mt-4">{!! $html($about) !!}</div>
                        </article>
                    @endif
                    @if($tips !== '')
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">Where to Stay Tips</h2>
                            <div class="entry-content mt-4">{!! $html($tips) !!}</div>
                        </article>
                    @endif
                </div>
            </x-container>
        </section>
    @elseif($editorialBody !== '')
        <section class="py-14 sm:py-16">
            <x-container>
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                    <h2 class="font-display text-2xl font-bold text-brand-900">Phuket Areas Guide</h2>
                    <div class="entry-content mt-4" data-entry-body>{!! $editorialBody !!}</div>
                </article>
            </x-container>
        </section>
    @endif

    @if($guides->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Curated guides" title="Phuket Area & Where to Stay Guides" class="mb-6" />
                @if($guidesIntro !== '')
                    <div class="entry-content mb-8 max-w-3xl">{!! $html($guidesIntro) !!}</div>
                @endif
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($guides as $guide)
                        @include('partials.cards.blog', ['item' => $guide])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif
    <section class="py-14 sm:py-16">
        <x-container>
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    @if($seoClosing !== '')
                        <div class="entry-content">{!! $html($seoClosing) !!}</div>
                    @endif
                    @include('partials.faqs', ['faqs' => $page->faqs])
                </div>
                <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h3 class="font-display text-lg font-bold text-brand-900">Picked your area?</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Now match it with a hotel, a nearby beach and a few things to do in the same part of the island.</p>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="/hotels-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Hotels by area</a>
                            <a href="/activities/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Things to do in Phuket</a>
                            <a href="/restaurants-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Restaurants by area</a>
                            <a href="/beaches/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Best beaches in Phuket</a>
                        </div>
                    </div>
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </section>
@endsection