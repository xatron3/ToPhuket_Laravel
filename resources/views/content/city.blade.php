@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $bestFor = $content->bestFor();
    @endphp

    <article class="single single-city bg-white">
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
                <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Phuket Area Guide</p>
                <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $content->title }}</h1>
                @if($content->excerpt)
                    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-brand-50/90">{{ \App\Support\Html::plainText($content->excerpt, 0) }}</p>
                @endif
                @if($content->author)
                    <div class="mt-4">
                        @include('partials.author-byline', ['author' => $content->author, 'content' => $content, 'tone' => 'dark'])
                    </div>
                @endif
                @if($bestFor !== [])
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach($bestFor as $tag)
                            <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
                @include('partials.favorite-button')
            </x-container>
        </section>

        <x-container class="py-10 lg:py-12">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="min-w-0 space-y-12">
                    @if($content->metaString('city_overview'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Overview</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('city_overview')) !!}</div>
                        </section>
                    @endif

                    @if($content->metaString('city_best_time_to_visit'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Best Time to Visit {{ $content->title }}</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('city_best_time_to_visit')) !!}</div>
                        </section>
                    @endif

                    @if($content->metaString('city_getting_there'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Getting There</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('city_getting_there')) !!}</div>
                        </section>
                    @endif

                    @if($content->metaString('city_restaurants_intro') || $restaurants !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Restaurants in {{ $content->title }}</h2>
                            @if($content->metaString('city_restaurants_intro'))
                                <div class="entry-content mt-4">{!! $html($content->metaString('city_restaurants_intro')) !!}</div>
                            @endif
                            @if($restaurants !== [])
                                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                    @foreach($restaurants as $item)
                                        @include('partials.cards.restaurant', ['item' => $item])

                                        @if($loop->iteration === 2)
                                            <x-ad placement="in_feed" class="sm:col-span-2" />
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    @if($content->metaString('city_clubs_intro') || $clubs !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Nightlife in {{ $content->title }}</h2>
                            @if($content->metaString('city_clubs_intro'))
                                <div class="entry-content mt-4">{!! $html($content->metaString('city_clubs_intro')) !!}</div>
                            @endif
                            @if($clubs !== [])
                                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                    @foreach($clubs as $item)
                                        @include('partials.cards.card', ['item' => $item])
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    @if($content->metaString('city_activities_intro') || $activities !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Things to Do in {{ $content->title }}</h2>
                            @if($content->metaString('city_activities_intro'))
                                <div class="entry-content mt-4">{!! $html($content->metaString('city_activities_intro')) !!}</div>
                            @endif
                            @if($activities !== [])
                                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                    @foreach($activities as $item)
                                        @include('partials.cards.activity', ['item' => $item])
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    @if($content->metaString('city_locations_intro'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Local Tips for {{ $content->title }}</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('city_locations_intro')) !!}</div>
                        </section>
                    @endif

                    @if($hotels !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Where to Stay in {{ $content->title }}</h2>
                            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                @foreach($hotels as $item)
                                    @include('partials.cards.hotel', ['item' => $item])
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @include('partials.faqs', ['faqs' => $content->faqs])

                    @include('partials.author-box', ['author' => $content->author])

                    @include('partials.reviews')
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Area snapshot</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">{{ $content->title }} at a Glance</h2>
                        <dl class="mt-4 divide-y divide-slate-100">
                            @if($content->metaString('city_atmosphere'))
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Atmosphere</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ $content->metaString('city_atmosphere') }}</dd>
                                </div>
                            @endif
                            @if($content->metaString('city_airport_distance'))
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Airport</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ $content->metaString('city_airport_distance') }}</dd>
                                </div>
                            @endif
                            @if($bestFor !== [])
                                <div class="py-3">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Best for</dt>
                                    <dd class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach($bestFor as $tag)
                                            <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $tag }}</span>
                                        @endforeach
                                    </dd>
                                </div>
                            @endif
                        </dl>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="/restaurants-phuket/?area={{ $content->id }}#restaurants-browse" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Restaurants in {{ $content->title }}</a>
                            <a href="/hotels-phuket/?area={{ $content->id }}#hotels-browse" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Hotels in {{ $content->title }}</a>
                            <a href="/activities/?area={{ $content->id }}#activities-browse" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Things to do</a>
                        </div>
                    </div>

                    @include('partials.planner-cta', [
                        'baseCity' => $content,
                        'headline' => 'Plan a trip to '.$content->title,
                        'text' => 'Build a day-by-day trip plan based in '.$content->title.' with beaches, restaurants and things to do nearby.',
                    ])
                    @if($content->hasCoordinates())
                        <x-map
                            :lat="$content->latitude()"
                            :lng="$content->longitude()"
                            :zoom="13"
                            :title="$content->title"
                            type="city"
                            type-label="Area"
                            :label="'Map of '.$content->title"
                            height="h-56"
                            :markers="$map['markers']"
                            :categories="$map['categories']"
                            :filterable="true"
                            :fit-on-filter="true"
                        />
                    @endif
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>

        @if($relatedPosts !== [])
            <section class="border-t border-slate-200 bg-brand-50/60 py-14">
                <x-container>
                    <x-section-heading eyebrow="Fresh from the blog" title="Latest Articles About {{ $content->title }}" class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($relatedPosts as $item)
                            @include('partials.cards.blog', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif
    </article>
@endsection
