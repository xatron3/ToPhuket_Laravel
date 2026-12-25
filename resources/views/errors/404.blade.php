@php
    $seo = $seo ?? \App\Services\SeoBuilder::notFound();
    $notFound = $notFound ?? ['hubs' => [], 'guides' => collect(), 'cities' => collect()];
@endphp

@extends('layouts.app')

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-20 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl" aria-hidden="true"></div>
        <x-container class="relative py-16 text-center sm:py-24">
            <div class="mx-auto max-w-2xl">
                <p class="font-script text-4xl text-sand">Oops</p>
                <p class="mt-2 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Error 404</p>
                <h1 class="mt-2 font-display text-4xl font-bold text-white sm:text-5xl">Page not found</h1>
                <p class="mt-4 text-lg leading-relaxed text-brand-50/90">The page you were looking for has moved or no longer exists. Search for what you need, or jump into one of our most popular sections below.</p>
                @include('partials.search-form', ['variant' => 'hero', 'inputId' => 'not-found-search'])
                <p class="mt-5 text-sm text-brand-50/80">
                    Planning a trip? Build a day-by-day plan with the
                    <a href="/trip-planner/" class="font-semibold text-sand underline decoration-sand/50 underline-offset-4 transition hover:text-white">Phuket trip planner</a>.
                </p>
            </div>
        </x-container>
    </section>

    @if(! empty($notFound['hubs']))
        <section id="not-found-hubs" class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Start exploring" title="Where would you like to go?" />
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($notFound['hubs'] as $hub)
                        <a href="{{ $hub['url'] }}" class="group flex h-full flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card transition duration-200 hover:-translate-y-1 hover:border-brand-200 hover:shadow-lift">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white" aria-hidden="true">
                                <i class="fa-solid {{ $hub['icon'] }} text-base"></i>
                            </span>
                            <h2 class="mt-4 font-card text-lg font-semibold text-brand-900 transition-colors group-hover:text-brand-600">{{ $hub['label'] }}</h2>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $hub['description'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-700 transition group-hover:text-accent">
                                Browse <i class="fa-solid fa-arrow-right text-[10px] transition group-hover:translate-x-0.5" aria-hidden="true"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($notFound['guides']->isNotEmpty())
        <section id="not-found-guides" class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Most read" title="Popular Phuket guides" />
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($notFound['guides'] as $item)
                        @include('partials.cards.blog', ['item' => $item, 'showExcerpt' => true])
                    @endforeach
                </div>
                <div class="mt-8 text-center">
                    <a class="inline-flex items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-3 font-card text-sm font-medium text-brand-700 transition duration-200 hover:bg-brand-600 hover:text-white" href="/blog/">
                        Read all travel guides <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>
            </x-container>
        </section>
    @endif

    <section id="not-found-areas" class="py-14 sm:py-16">
        <x-container>
            @if($notFound['cities']->isNotEmpty())
                <x-section-heading eyebrow="Find your base" title="Explore Phuket by area" />
                <div class="mt-6 flex flex-wrap gap-2.5">
                    @foreach($notFound['cities'] as $city)
                        <a href="{{ $city->urlPath() }}" class="rounded-full bg-brand-50 px-4 py-2 font-ui text-[13px] font-medium text-brand-700 transition hover:bg-brand-600 hover:text-white">{{ $city->title }}</a>
                    @endforeach
                    <a href="/cities/" class="rounded-full border border-brand-200 px-4 py-2 font-ui text-[13px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">All areas <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                </div>
            @endif

            <div class="mt-12 flex flex-col items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 text-center shadow-card sm:flex-row sm:text-left">
                <div>
                    <h2 class="font-display text-xl font-bold text-brand-900">Still can&rsquo;t find what you need?</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">Search the whole site, or tell us what you were looking for and we&rsquo;ll point you in the right direction.</p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    <a class="inline-flex items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-3 font-card text-sm font-medium text-brand-700 transition duration-200 hover:bg-brand-600 hover:text-white" href="/search">
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
                    </a>
                    <a class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-medium text-white transition duration-200 hover:bg-accent-dark" href="/contact/">
                        <i class="fa-solid fa-envelope text-xs" aria-hidden="true"></i> Contact us
                    </a>
                </div>
            </div>
        </x-container>
    </section>
@endsection
