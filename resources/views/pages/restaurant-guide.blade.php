@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $cityName = $city?->title ?? 'Phuket';
        $avgBudget = (int) $page->metaString('rg_avg_budget');
        $budgetLabel = $avgBudget > 0 ? (config('site.budget_levels.'.$avgBudget) ?? null) : null;
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        @if($city?->featuredImage)
            <img src="{{ $city->featuredImage->url() }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/90 via-brand-900/85 to-brand-800/80"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        @endif
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Restaurant Guide</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            @if($page->metaString('rg_intro'))
                <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($page->metaString('rg_intro')) !!}</div>
            @endif
            @if($city)
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ $city->urlPath() }}" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-2 font-ui text-xs font-semibold text-white backdrop-blur transition hover:border-sand hover:text-sand">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i> Discover {{ $cityName }}
                    </a>
                    <a href="/restaurants-phuket/" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-2 font-ui text-xs font-semibold text-white backdrop-blur transition hover:border-sand hover:text-sand">
                        <i class="fa-solid fa-utensils" aria-hidden="true"></i> All Phuket restaurants
                    </a>
                </div>
            @endif
        </x-container>
    </section>

    <x-container class="py-12">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="min-w-0 space-y-12">
                @if($page->metaString('rg_about_dining'))
                    <section>
                        <h2 class="font-display text-2xl font-bold text-brand-900">About Dining in {{ $cityName }}</h2>
                        <div class="entry-content mt-4">{!! $html($page->metaString('rg_about_dining')) !!}</div>
                    </section>
                @endif

                @if($featured->isNotEmpty())
                    <section>
                        <h2 class="font-display text-2xl font-bold text-brand-900">Top Restaurants in {{ $cityName }}</h2>
                        @if($page->metaString('rg_top_picks_intro'))
                            <div class="entry-content mt-4">{!! $html($page->metaString('rg_top_picks_intro')) !!}</div>
                        @endif
                        <div class="mt-6 grid gap-6 sm:grid-cols-2">
                            @foreach($featured as $restaurant)
                                @include('partials.cards.restaurant', ['item' => $restaurant])
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($page->metaString('rg_what_to_eat'))
                    <section>
                        <h2 class="font-display text-2xl font-bold text-brand-900">What to Eat in {{ $cityName }}</h2>
                        <div class="entry-content mt-4">{!! $html($page->metaString('rg_what_to_eat')) !!}</div>
                    </section>
                @endif

                @if($page->metaString('rg_dining_tips'))
                    <section>
                        <h2 class="font-display text-2xl font-bold text-brand-900">Dining Tips for {{ $cityName }}</h2>
                        <div class="entry-content mt-4">{!! $html($page->metaString('rg_dining_tips')) !!}</div>
                    </section>
                @endif

                @if($restaurants->isNotEmpty())
                    <section>
                        <h2 class="font-display text-2xl font-bold text-brand-900">More Restaurants in {{ $cityName }}</h2>
                        <div class="mt-6 grid gap-6 sm:grid-cols-2">
                            @foreach($restaurants->take(6) as $restaurant)
                                @include('partials.cards.restaurant', ['item' => $restaurant])
                                @if($loop->iteration === 2)
                                    <x-ad placement="in_feed" class="my-2 sm:col-span-2" />
                                @endif
                            @endforeach
                        </div>
                        <p class="mt-6">
                            <a href="/restaurants-phuket/" class="inline-flex items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white">
                                Browse all Phuket restaurants <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        </p>
                    </section>
                @endif

                @if($page->metaString('rg_seo_closing'))
                    <section>
                        <div class="entry-content">{!! $html($page->metaString('rg_seo_closing')) !!}</div>
                    </section>
                @endif

                @include('partials.faqs', ['faqs' => $page->faqs])
            </div>

            <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                @if($cuisines !== [])
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h2 class="font-display text-lg font-bold text-brand-900">Cuisines &amp; Dining Styles</h2>
                        <ul class="mt-4 flex flex-wrap gap-2">
                            @foreach($cuisines as $cuisine)
                                <li class="rounded-full bg-brand-50 px-3 py-1.5 font-ui text-xs font-medium text-brand-700">{{ $cuisine }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($page->metaString('rg_best_time') || $budgetLabel)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h2 class="font-display text-lg font-bold text-brand-900">When to Go &amp; What to Budget</h2>
                        <div class="mt-4 space-y-4">
                            @if($page->metaString('rg_best_time'))
                                <div>
                                    <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Best time to visit</p>
                                    <p class="mt-1 text-[15px] leading-relaxed text-slate-700">{{ $page->metaString('rg_best_time') }}</p>
                                </div>
                            @endif
                            @if($budgetLabel)
                                <div>
                                    <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Typical budget</p>
                                    <p class="mt-1 text-[15px] font-semibold text-brand-900">{{ str_repeat('฿', $avgBudget) }} {{ $budgetLabel }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if($city)
                    <div class="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                        <h2 class="font-display text-lg font-bold text-brand-900">Staying in {{ $cityName }}?</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">See the area guide for hotels, nightlife, things to do and practical tips.</p>
                        <a href="{{ $city->urlPath() }}" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                            Open the {{ $cityName }} guide <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                @endif
                <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
            </aside>
        </div>
    </x-container>
@endsection
