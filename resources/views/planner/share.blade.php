@extends('layouts.app')

@section('content')
    @php
        $start = $trip->start_date;
        $end = $trip->end_date;
        $dateLabel = $start ? $start->format('j M Y').($end ? ' – '.$end->format('j M Y') : '') : 'Flexible dates';
        $party = config('trips.party.'.$trip->party, []);
        $pace = config('trips.pace.'.$trip->pace, []);
        $budgetStyle = config('trips.budget.'.$trip->budget, []);
        $baseCity = $trip->base_city_slug ? \App\Models\City::query()->published()->where('slug', $trip->base_city_slug)->value('title') : null;
        $ownPlanUrl = route('planner.index', array_filter([
            'plan' => 1,
            'days' => $trip->dayCount(),
            'party' => $trip->party,
            'pace' => $trip->pace,
            'budget' => $trip->budget,
            'base_city' => $trip->base_city_slug,
            'hotel' => $trip->hotel_slug,
            'interests' => $trip->interestKeys(),
        ]));
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Shared Phuket trip plan</p>
            <h1 class="mt-2 max-w-3xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl">{{ $trip->title }}</h1>
            <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-brand-50/90">A {{ $trip->dayCount() }}-day Phuket plan shared by {{ $trip->user?->firstName() ?? 'a traveller' }} — built with the ToPhuket trip planner.</p>

            <div class="mt-5 flex flex-wrap gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white"><i class="fa-solid fa-calendar-days text-[11px] text-sand" aria-hidden="true"></i> {{ $dateLabel }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white"><i class="fa-solid {{ $party['icon'] ?? 'fa-user' }} text-[11px] text-sand" aria-hidden="true"></i> {{ $party['label'] ?? $trip->partyLabel() }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white"><i class="fa-solid fa-shoe-prints text-[11px] text-sand" aria-hidden="true"></i> {{ $pace['label'] ?? $trip->paceLabel() }} pace</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white"><i class="fa-solid {{ $budgetStyle['icon'] ?? 'fa-wallet' }} text-[11px] text-sand" aria-hidden="true"></i> {{ $budgetStyle['label'] ?? $trip->budgetLabel() }}</span>
                @if($baseCity)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white"><i class="fa-solid fa-location-dot text-[11px] text-sand" aria-hidden="true"></i> Based in {{ $baseCity }}</span>
                @endif
            </div>

            <div class="no-print mt-6 flex flex-wrap items-center gap-2.5">
                <button type="button" data-print class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-800 transition hover:bg-sand">
                    <i class="fa-solid fa-print text-xs" aria-hidden="true"></i> Print trip plan
                </button>
                <a href="{{ $ownPlanUrl }}" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-white/20">
                    Build your own plan <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            </div>
        </x-container>
    </section>

    <x-container class="py-10 lg:py-12">
        @include('planner.partials.days', ['days' => $days])

        <section class="no-print relative mt-10 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 p-6 text-white shadow-lift sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-sun/20 blur-3xl"></div>
            <div class="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-sand">Free Phuket trip planner</p>
                    <h2 class="mt-1.5 font-display text-2xl font-bold text-white sm:text-3xl">Want a trip plan built around your dates?</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-brand-50/90">Tell us your dates, who is travelling and what you love — we'll build a day-by-day Phuket plan in under a minute. Save it, edit it and share it with your crew.</p>
                </div>
                <a href="{{ route('planner.index') }}" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-accent px-7 py-3.5 font-card text-base font-medium text-white shadow-card transition hover:-translate-y-0.5 hover:bg-accent-dark">
                    Open the trip planner <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </section>
    </x-container>
@endsection
