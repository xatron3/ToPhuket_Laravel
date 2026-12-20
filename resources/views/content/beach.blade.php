@extends('layouts.app')

@section('content')
    @php
        $activities = $content->activities();
        $coast = $content->coastLabel();
    @endphp

    <article class="single single-beach bg-white">
        <section class="relative isolate overflow-hidden bg-brand-900 text-white">
            @if($content->featuredImage)
                <img src="{{ $content->featuredImage->url() }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover" fetchpriority="high">
                <div class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-950/85 via-brand-900/75 to-brand-900/85"></div>
            @else
                <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            @endif
            <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
            <x-container class="relative py-10 sm:py-14 lg:py-20">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
                <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Phuket Beaches &amp; Bays</p>
                <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $content->title }}</h1>
                @if($content->excerpt)
                    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-brand-50/90">{{ \App\Support\Html::plainText($content->excerpt, 0) }}</p>
                @endif
                @if($content->author)
                    <div class="mt-4">
                        @include('partials.author-byline', ['author' => $content->author, 'content' => $content, 'tone' => 'dark'])
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @if($coast)
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $coast }} Coast</span>
                    @endif
                    @foreach($content->locationTypes as $type)
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $type->name }}</span>
                    @endforeach
                    @if($activities->isNotEmpty())
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $activities->count() }} {{ \Illuminate\Support\Str::plural('activity', $activities->count()) }} nearby</span>
                    @endif
                </div>
                @include('partials.favorite-button')
            </x-container>
        </section>

        <x-container class="py-10 lg:py-12">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="min-w-0 space-y-10">
                    <div class="entry-content" data-entry-body>{!! $body !!}</div>

                    <x-ad placement="article_end" />

                    @if($content->hasCoordinates())
                        <x-map
                            :lat="$content->latitude()"
                            :lng="$content->longitude()"
                            :zoom="14"
                            :title="$content->title"
                            type="beach"
                            type-label="Beach"
                            :label="'Map of '.$content->title"
                            :markers="$map['markers']"
                            :categories="$map['categories']"
                            :filterable="true"
                            :fit-on-filter="true"
                        />
                    @endif

                    @include('partials.faqs', ['faqs' => $content->faqs])

                    @include('partials.author-box', ['author' => $content->author])

                    @include('partials.reviews')
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Beach at a glance</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">{{ $content->title }}</h2>
                        <dl class="mt-4 divide-y divide-slate-100">
                            @if($coast)
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Coast</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ $coast }}</dd>
                                </div>
                            @endif
                            <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Activities</dt>
                                <dd class="text-[15px] font-medium text-brand-900">{{ $activities->count() }} nearby</dd>
                            </div>
                        </dl>
                        <div class="mt-5 flex flex-col gap-2">
                            <a href="/beaches/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Compare all beaches</a>
                            <a href="/activities/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Things to do in Phuket</a>
                        </div>
                    </div>
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>

        @if($activities->isNotEmpty())
            <section class="border-t border-slate-200 bg-brand-50/60 py-14">
                <x-container>
                    <x-section-heading eyebrow="Nearby" title="Activities at {{ $content->title }}" intro="Things to do on and around the beach." class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($activities as $item)
                            @include('partials.cards.activity', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif

        @if($related->isNotEmpty())
            <section class="border-t border-slate-200 py-14">
                <x-container>
                    <x-section-heading eyebrow="Keep exploring" title="More Beaches in Phuket" class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($related as $item)
                            @include('partials.cards.beach', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif
    </article>
@endsection
