@extends('layouts.app')

@section('content')
    @php
        $discountPercent = \App\Support\Advertise::globalDiscountPercent();
        $steps = [
            ['icon' => 'fa-hand-pointer', 'title' => 'Choose a placement', 'text' => 'Pick the product that fits your goal — a promoted listing, a sponsored guide, an editorial backlink or a self-serve banner campaign.'],
            ['icon' => 'fa-credit-card', 'title' => 'Pay securely in USD', 'text' => 'Checkout is handled by Stripe. Prices are shown in US dollars with automatic savings on longer campaigns.'],
            ['icon' => 'fa-rocket', 'title' => 'We launch it', 'text' => 'Banner ads go live automatically the moment payment clears. Our editors prepare promoted listings and sponsored content.'],
            ['icon' => 'fa-chart-line', 'title' => 'See the results', 'text' => 'Every order gets a private status page, and banner campaigns include click and impression tracking.'],
        ];
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-12 sm:py-16 lg:py-20">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <div class="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-end">
                <div>
                    <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Advertise on {{ \App\Support\Site::name() }}</p>
                    <h1 class="mt-2 max-w-3xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">Reach travellers planning their Phuket trip</h1>
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-50/90">Get your hotel, restaurant, activity or brand in front of visitors who are already researching Phuket. Transparent pricing in USD, secure Stripe checkout and placements that launch fast.</p>
                    @if($discountPercent > 0)
                        <p class="mt-5 inline-flex items-center gap-2 rounded-full bg-sand px-4 py-2 font-ui text-xs font-bold uppercase tracking-wider text-brand-900">
                            <i class="fa-solid fa-tag text-[10px]" aria-hidden="true"></i> Limited offer: {{ $discountPercent }}% off every placement
                        </p>
                    @endif
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="#products" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                            <i class="fa-solid fa-bullhorn text-xs" aria-hidden="true"></i> Browse ad products
                        </a>
                        <a href="#how-it-works" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/30 px-6 py-3 font-card text-sm font-medium text-white transition hover:bg-white/10">
                            How it works <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    @foreach($stats as $stat)
                        <x-stat :value="$stat['value'].'+'" :label="$stat['label']" />
                    @endforeach
                </div>
            </div>
        </x-container>
    </section>

    <section id="products" class="scroll-mt-28 py-14 sm:py-16">
        <x-container>
            <x-section-heading eyebrow="Products & pricing" title="Choose how you want to stand out" :intro="$discountPercent > 0 ? 'Simple, flat pricing in USD — every placement is currently ' . $discountPercent . '% off, and longer campaigns unlock extra volume discounts.' : 'Simple, flat pricing in USD. Longer campaigns unlock automatic volume discounts.'" class="mb-8" />

            @if($products->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="font-card text-lg font-semibold text-brand-900">Advertising products are being updated</p>
                    <p class="mt-1 text-slate-500">Please check back shortly or get in touch with our team.</p>
                </div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($products as $product)
                        @php
                            $copy = $product->copy();
                            $variants = $product->activeVariants();
                            $startingPrice = $variants->isNotEmpty() ? (int) $variants->min('price_cents') : $product->price_cents;
                            $saleStartingPrice = \App\Support\Advertise::salePrice($startingPrice);
                        @endphp
                        <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
                            <div class="flex items-center gap-3 border-b border-slate-100 bg-brand-50/60 px-5 py-4">
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white">
                                    <i class="fa-solid {{ \App\Support\Advertise::productIcon($product->key) }}" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="font-card text-lg font-semibold leading-snug text-brand-900">{{ $product->name }}</h3>
                                    <p class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">
                                        From {{ \App\Support\Advertise::money($saleStartingPrice) }} / {{ \App\Support\Advertise::unitLabel($product->unit) }}
                                        @if($discountPercent > 0)
                                            <s class="font-medium text-slate-400">{{ \App\Support\Advertise::money($startingPrice) }}</s>
                                            <span class="rounded-full bg-accent/10 px-2 py-0.5 text-[10px] font-bold text-accent">{{ $discountPercent }}% off</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p class="text-[15px] leading-relaxed text-slate-600">{{ $product->tagline ?: $copy['tagline'] ?? '' }}</p>
                                <ul class="mt-4 space-y-2 text-sm text-slate-600">
                                    @foreach(array_slice((array) ($copy['features'] ?? []), 0, 3) as $feature)
                                        <li class="flex items-start gap-2">
                                            <i class="fa-solid fa-circle-check mt-1 text-xs text-emerald-500" aria-hidden="true"></i>
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="{{ route('advertise.show', $product->slug) }}" class="mt-auto inline-flex items-center justify-center gap-2 rounded-full bg-brand-900 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent">
                                    View details & order <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-container>
    </section>

    <section id="how-it-works" class="scroll-mt-28 bg-brand-50/60 py-14 sm:py-16">
        <x-container>
            <x-section-heading eyebrow="How it works" title="From order to launch in four steps" align="center" class="mb-8" />
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($steps as $index => $step)
                    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-accent/10 text-accent">
                                <i class="fa-solid {{ $step['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span class="font-display text-2xl font-bold text-slate-200">{{ $index + 1 }}</span>
                        </div>
                        <h3 class="mt-4 font-card text-lg font-semibold text-brand-900">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">{{ $step['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </x-container>
    </section>

    <section class="py-14 sm:py-16">
        <x-container>
            <div class="grid gap-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-center">
                <div>
                    <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-accent">Why advertise with us</p>
                    <h2 class="mt-2 font-display text-2xl font-bold text-brand-900 sm:text-3xl">A focused audience that is ready to book</h2>
                    <p class="mt-3 text-[17px] leading-relaxed text-slate-600">Readers arrive through our Phuket beaches, hotels, restaurants, activities and travel guide hubs while planning a trip. Paid placements are always clearly labelled Sponsored, so your brand is seen in a trustworthy editorial environment.</p>
                </div>
                <div class="space-y-3">
                    @foreach($stats as $stat)
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                                <i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <p class="text-sm text-slate-600"><strong class="font-semibold text-brand-900">{{ $stat['value'] }}</strong> {{ $stat['label'] }} published</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-container>
    </section>
@endsection
