@extends('layouts.app')

@section('content')
    @php
        $heroStats = array_values(array_filter([
            ['value' => $stats['writers'], 'label' => 'Writers & editors'],
            ['value' => $stats['published'], 'label' => 'Published guides & reviews'],
            ['value' => $stats['places'], 'label' => 'Places reviewed'],
            $stats['experience'] > 0 ? ['value' => $stats['experience'], 'label' => 'Years of experience'] : null,
        ]));
    @endphp

    <article class="bg-white">
        <section class="relative isolate overflow-hidden bg-brand-900 text-white">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

            <x-container class="relative py-10 sm:py-14 lg:py-16">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
                <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Our writers</p>
                <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">The people behind ToPhuket</h1>
                <p class="mt-4 max-w-3xl text-[17px] leading-relaxed text-brand-50/90">Every beach, restaurant, hotel and itinerary on this site is researched, written and checked by our local team. Meet the writers and editors who know Phuket first-hand.</p>

                <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                    @foreach($heroStats as $stat)
                        <x-stat :value="$stat['value']" :label="$stat['label']" />
                    @endforeach
                </div>
            </x-container>
        </section>

        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Meet the team" title="Writers & local experts" intro="Real people, real local knowledge — every author has a profile with their background, experience and specialties." class="mb-8" />

                @if($authors->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <p class="font-card text-lg font-semibold text-brand-900">Writer profiles are coming soon</p>
                        <p class="mt-1 text-slate-500">Our editorial team is putting the finishing touches on their profiles.</p>
                    </div>
                @else
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($authors as $author)
                            @include('partials.cards.author', ['author' => $author])
                        @endforeach
                    </div>
                @endif
            </x-container>
        </section>

        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-center">
                    <div>
                        <x-section-heading eyebrow="Editorial standards" title="How we research and update our guides" intro="Trust matters more than clicks. Here is how we keep our Phuket advice accurate, current and useful." />

                        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                            @foreach([
                                ['icon' => 'fa-solid fa-location-crosshairs', 'title' => 'On-the-ground research', 'text' => 'We visit beaches, venues and hotels in person and cross-check details with local contacts.'],
                                ['icon' => 'fa-solid fa-user-check', 'title' => 'Clear authorship', 'text' => 'Every guide is tied to a named writer with a public profile, so you know who is behind it.'],
                                ['icon' => 'fa-solid fa-rotate', 'title' => 'Kept up to date', 'text' => 'Guides show publish and update dates, and we refresh prices, hours and access details regularly.'],
                            ] as $standard)
                                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="{{ $standard['icon'] }}" aria-hidden="true"></i></span>
                                    <dt class="mt-3 font-card text-[15px] font-semibold text-brand-900">{{ $standard['title'] }}</dt>
                                    <dd class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $standard['text'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-brand-200 bg-white p-6 shadow-card">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Transparency</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">Questions or corrections?</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Read more about who we are and how we work, or get in touch if you spot something that has changed in Phuket.</p>
                        <div class="mt-5 flex flex-col gap-2">
                            <a href="/about/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">About ToPhuket</a>
                            <a href="/contact/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Contact the team</a>
                        </div>
                    </div>
                </div>
            </x-container>
        </section>
    </article>
@endsection
