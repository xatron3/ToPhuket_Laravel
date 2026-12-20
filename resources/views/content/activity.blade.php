@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $cities = $content->relatedCities();
        $facts = array_filter([
            'Price' => $content->metaString('activity_price'),
            'Duration' => $content->metaString('activity_duration'),
            'Difficulty' => $content->metaString('activity_difficulty'),
            'Type' => $content->metaString('activity_type'),
            'Family friendly' => $content->metaString('activity_family_friendly') === '1' ? 'Yes' : ($content->metaString('activity_family_friendly') === '' ? null : 'No'),
            'Indoor' => $content->metaString('activity_indoor') === '1' ? 'Yes' : ($content->metaString('activity_indoor') === '' ? null : 'No'),
            'Hotel pickup' => $content->metaString('activity_hotel_pickup') === '1' ? 'Available' : ($content->metaString('activity_hotel_pickup') === '' ? null : 'Not included'),
            'Location type' => $content->locationTypeLabel(),
        ]);
        $website = \App\Support\Html::relativeUrl($content->metaString('website_url'));
        $booking = $content->bookingUrl();
        $bookingIsAffiliate = \App\Support\Affiliate::isAffiliateUrl($booking);
        $hasActions = ($website !== '' && $website !== '#') || $booking !== '';
    @endphp

    <article class="single single-activity bg-white">
        <section class="relative isolate overflow-hidden bg-brand-900 text-white">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
            <x-container class="relative py-9 sm:py-12">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
                <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Things to Do in Phuket</p>
                <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $content->title }}</h1>
                @if($promoted ?? false)
                    <div class="mt-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-sand px-3 py-1 font-ui text-[11px] font-bold uppercase tracking-wider text-brand-900"><i class="fa-solid fa-star text-[9px]" aria-hidden="true"></i> Sponsored</span></div>
                @endif
                @if($content->excerpt)
                    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-brand-50/90">{{ \App\Support\Html::plainText($content->excerpt, 0) }}</p>
                @endif
                @if($content->author)
                    <div class="mt-4">
                        @include('partials.author-byline', ['author' => $content->author, 'content' => $content, 'tone' => 'dark'])
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @foreach($cities as $city)
                        <a href="{{ $city->urlPath() }}" class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white transition hover:bg-white/20 hover:text-sand">{{ $city->title }}</a>
                    @endforeach
                    @foreach($content->locationTypes as $type)
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $type->name }}</span>
                    @endforeach
                </div>
                @include('partials.favorite-button')
            </x-container>
        </section>

        <x-container class="py-10 lg:py-12">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="min-w-0 space-y-10">
                    @if($content->featuredImage)
                        <figure class="overflow-hidden rounded-2xl shadow-card">
                            <img src="{{ $content->featuredImage->url() }}" alt="{{ $content->featuredImage->altText() }}" fetchpriority="high" class="h-auto w-full"
                                @if($content->featuredImage->width) width="{{ $content->featuredImage->width }}" height="{{ $content->featuredImage->height }}" @endif>
                        </figure>
                    @endif

                    @if($content->metaString('location_text'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Location</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('location_text')) !!}</div>
                        </section>
                    @endif

                    <div class="entry-content" data-entry-body>{!! $body !!}</div>

                    <x-ad placement="article_end" />

                    @if($content->hasCoordinates())
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Find {{ $content->title }}</h2>
                            <x-map
                                class="mt-5"
                                :lat="$content->latitude()"
                                :lng="$content->longitude()"
                                :zoom="15"
                                :title="$content->title"
                                type="activity"
                                type-label="Activity"
                                :label="'Map of '.$content->title"
                                :markers="$map['markers']"
                                :categories="$map['categories']"
                                :filterable="true"
                                :fit-on-filter="true"
                            />
                        </section>
                    @endif

                    @include('partials.faqs', ['faqs' => $content->faqs])

                    @include('partials.author-box', ['author' => $content->author])

                    @include('partials.reviews')
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Activity details</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">{{ $content->title }}</h2>
                        @if($facts !== [])
                            <dl class="mt-4 divide-y divide-slate-100">
                                @foreach($facts as $label => $value)
                                    <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                        <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                                        <dd class="break-words text-[15px] font-medium text-brand-900">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        @if($hasActions)
                            <div class="mt-5 flex flex-col gap-2">
                                @if($booking !== '')
                                    <a class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark" href="{{ $booking }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($booking) }}">Book now</a>
                                @endif
                                @if($website && $website !== '#')
                                    <a class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50" href="{{ $website }}" target="_blank" rel="noopener nofollow">Official website</a>
                                @endif
                            </div>
                        @endif
                        @if($bookingIsAffiliate)
                            @include('partials.affiliate-disclosure')
                        @endif
                    </div>
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>

        @if($related->isNotEmpty())
            <section class="bg-brand-50/60 py-14">
                <x-container>
                    <x-section-heading eyebrow="More experiences" title="More Things to Do" class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($related as $item)
                            @include('partials.cards.activity', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif
    </article>
@endsection
