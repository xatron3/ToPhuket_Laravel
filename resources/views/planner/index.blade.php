@extends('layouts.app')

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14 lg:py-16">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])

            <div class="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:items-center">
                <div>
                    <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Phuket trip planner</p>
                    <h1 class="mt-2 max-w-2xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">Build your perfect Phuket trip plan in minutes</h1>
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-50/90">Tell us when you're coming, who's with you and what you love. We turn our {{ number_format($libraryStats['places']) }} locally researched places and {{ number_format($libraryStats['guides']) }} guides into a day-by-day plan you can save, tweak and share — completely free.</p>

                    <ul class="mt-6 grid gap-2.5 text-sm text-brand-50/90 sm:grid-cols-2">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Tailored to your party, pace &amp; budget</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Built from real local guides, not random lists</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Save, edit &amp; share a private link</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Works with or without travel dates</li>
                    </ul>

                    <div class="mt-7 flex flex-wrap items-center gap-2.5">
                        <a href="#planner-form" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white shadow-card transition hover:-translate-y-0.5 hover:bg-accent-dark">
                            Start planning <i class="fa-solid fa-arrow-down text-xs" aria-hidden="true"></i>
                        </a>
                        <a href="#planner-faq" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-white/20">
                            How it works
                        </a>
                    </div>
                </div>

                <aside class="rounded-3xl border border-white/15 bg-white/10 p-5 backdrop-blur sm:p-6" aria-hidden="true">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-sand">Your plan at a glance</p>
                        <span class="rounded-full bg-white/15 px-2.5 py-1 font-ui text-[10px] font-semibold uppercase tracking-wider text-white/80">Sample</span>
                    </div>
                    <div class="mt-4 space-y-3">
                        @foreach([
                            ['day' => 'Day 1', 'items' => [['fa-umbrella-beach', 'Morning', 'Beach morning on the west coast'], ['fa-landmark', 'Afternoon', 'Old Town culture &amp; local market'], ['fa-utensils', 'Evening', 'Thai dinner nearby'], ['fa-bed', 'Stay', 'Hotel idea matched to your budget']]],
                            ['day' => 'Day 2', 'items' => [['fa-compass', 'Morning', 'Island hop or adventure tour'], ['fa-utensils', 'Afternoon', 'Seafood lunch by the bay'], ['fa-moon', 'Evening', 'Sunset drinks &amp; dinner']]],
                        ] as $sampleDay)
                            <div class="rounded-2xl bg-white/10 p-4">
                                <p class="font-display text-sm font-bold text-white">{{ $sampleDay['day'] }}</p>
                                <ul class="mt-2 space-y-2">
                                    @foreach($sampleDay['items'] as [$icon, $slot, $text])
                                        <li class="flex items-center gap-2.5 text-[13px] text-brand-50/90">
                                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sand"><i class="fa-solid {{ $icon }} text-[10px]"></i></span>
                                            <span class="font-ui text-[10px] font-semibold uppercase tracking-wider text-sand">{{ $slot }}</span>
                                            <span class="min-w-0 truncate">{!! $text !!}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs leading-relaxed text-brand-50/70">Your real plan is built live from our beaches, restaurants, activities, nightlife and hotels — with a reason for every pick.</p>
                </aside>
            </div>
        </x-container>
    </section>

    <section id="planner-form" class="relative z-20 -mt-8 scroll-mt-24 pb-4">
        <x-container>
            @include('planner.partials.form', ['preferences' => $preferences, 'cities' => $cities, 'plan' => $plan])
        </x-container>
    </section>

    @if($plan)
        <div class="pb-6 pt-8">
            <x-container>
                @include('planner.partials.results', ['plan' => $plan])
            </x-container>
        </div>
    @else
        <section id="how-it-works" class="scroll-mt-24 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="How it works" title="From blank page to a real plan in three steps" intro="No spreadsheets or forty open tabs. Answer seven quick questions and get a trip plan you can actually use." align="center" class="mb-8" />
                <div class="grid gap-5 md:grid-cols-3">
                    @foreach([
                        ['number' => '1', 'icon' => 'fa-comments', 'title' => 'Tell us about your trip', 'text' => 'Trip length, who is travelling, how busy you want each day and what you love doing. Pick a base area or let us choose the best one for you.'],
                        ['number' => '2', 'icon' => 'fa-wand-magic-sparkles', 'title' => 'We build your day-by-day plan', 'text' => 'Every morning, afternoon, evening and night is filled with a locally researched pick — plus a hotel idea for each day if you haven\'t booked yet — with the reason it suits your trip.'],
                        ['number' => '3', 'icon' => 'fa-share-nodes', 'title' => 'Save, tweak and share', 'text' => 'Create a free account to save your trip plan, swap stops, add places from your favourites and send a private link to your travel crew.'],
                    ] as $step)
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><i class="fa-solid {{ $step['icon'] }} text-base" aria-hidden="true"></i></span>
                                <span class="font-display text-3xl font-bold text-slate-200">{{ $step['number'] }}</span>
                            </div>
                            <h3 class="mt-4 font-card text-lg font-semibold text-brand-900">{{ $step['title'] }}</h3>
                            <p class="mt-1.5 text-[15px] leading-relaxed text-slate-600">{{ $step['text'] }}</p>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach([
                        ['icon' => 'fa-sliders', 'title' => 'Tailored to you', 'text' => 'Family beach days and friends’ big nights out get very different plans.'],
                        ['icon' => 'fa-location-dot', 'title' => 'Local expertise', 'text' => 'Sourced from our own guides, reviews and on-the-ground research in Phuket.'],
                        ['icon' => 'fa-route', 'title' => 'Smart routing', 'text' => 'Days mix beaches, activities and dining near your base — not random picks.'],
                        ['icon' => 'fa-bookmark', 'title' => 'Yours to keep', 'text' => 'Save, edit, print or share every plan. Totally free with a member account.'],
                    ] as $benefit)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                            <i class="fa-solid {{ $benefit['icon'] }} text-brand-600" aria-hidden="true"></i>
                            <h3 class="mt-3 font-card text-[15px] font-semibold text-brand-900">{{ $benefit['title'] }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $benefit['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section id="planner-faq" class="scroll-mt-24 bg-brand-50/60 py-14 sm:py-16">
        <x-container class="max-w-3xl">
            <x-section-heading eyebrow="Good to know" title="Trip planner FAQ" align="center" class="mb-8" />
            <div class="space-y-3">
                @foreach($faqs as $faq)
                    <details class="faq-item group rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-card text-base font-semibold text-brand-900">
                            {{ $faq['question'] }}
                            <i class="fa-solid fa-plus text-xs text-brand-500 transition group-open:rotate-45" aria-hidden="true"></i>
                        </summary>
                        <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <a href="#planner-form" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-7 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">
                    Plan my trip <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </x-container>
    </section>
@endsection
