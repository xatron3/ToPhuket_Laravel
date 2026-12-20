@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $stars = (int) $content->metaString('hotel_star_rating');
        $priceFromLabel = $content->priceFromLabel();
        $checkin = $content->metaString('hotel_checkin_time');
        $checkout = $content->metaString('hotel_checkout_time');
        $roomsCount = $content->metaString('hotel_rooms_count');
        $roomsLabel = $roomsCount !== ''
            ? (str_contains(strtolower($roomsCount), 'room') ? $roomsCount : $roomsCount.' rooms')
            : null;

        // Compact "At a glance" facts for the sticky sidebar. Secondary details
        // sit in the collapsed "More details" list so the aside stays short.
        $facts = array_filter([
            'Nearest beach' => $content->nearestBeachLabel(),
            'Airport' => $content->airportLabel(),
            'Address' => $content->metaString('hotel_address'),
            'Property' => implode(' · ', array_filter([$content->propertyTypeLabel(), $roomsLabel])),
            'Check-in/out' => implode(' · ', array_filter([
                $checkin !== '' ? 'In '.$checkin : null,
                $checkout !== '' ? 'out '.$checkout : null,
            ])),
        ]);
        $moreFacts = array_filter([
            'Price band' => $priceFromLabel !== '' ? $content->priceBand() : null,
            'Phone' => $content->metaString('hotel_phone'),
            'Email' => $content->metaString('hotel_email'),
            'Opened' => $content->metaString('hotel_opened_year'),
            'Renovated' => $content->metaString('hotel_renovated_year'),
            'Last verified' => $content->metaString('hotel_last_verified'),
        ]);
        // Full text for the compact one-line sidebar facts, shown on hover.
        $factDetails = array_filter([
            'Nearest beach' => trim($content->nearestBeachName().' — '.$content->metaString('hotel_beach_distance'), ' —'),
            'Airport' => $content->metaString('hotel_airport_distance'),
        ]);
        $website = \App\Support\Html::relativeUrl($content->metaString('hotel_website_url'));
        $booking = $content->bookingUrl();
        $bookingIsAffiliate = \App\Support\Affiliate::isAffiliateUrl($booking);
        $bookingOnBooking = $bookingIsAffiliate || \App\Support\Affiliate::isBookingUrl($booking);
        $cities = $content->relatedCities();
        $rooms = $content->rooms();
        $amenities = $content->amenities();
        $gallery = $content->gallery();
        $bestFor = $content->bestFor();
        $hasWebsite = $website !== '' && $website !== '#';
        $hasActions = $booking !== '' || $hasWebsite;
        $barUrl = $booking !== '' ? $booking : ($hasWebsite ? $website : '');
        $barEyebrow = implode(' · ', array_filter([
            $stars > 0 ? str_repeat('★', $stars) : null,
            $content->priceBand() ?? $content->propertyTypeLabel(),
        ])) ?: 'Phuket hotel';
        $barHeadline = $priceFromLabel !== ''
            ? 'From '.$priceFromLabel.' / night'
            : ($bookingOnBooking ? 'Compare live rates on Booking.com' : 'Check live rates & availability');
    @endphp

    @section('body-class', $barUrl !== '' ? 'pb-28 lg:pb-0' : '')

    <article class="single single-hotel bg-white">
        <section class="relative isolate overflow-hidden bg-brand-900 text-white">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
            <x-container class="relative py-9 sm:py-12">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
                <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Phuket Hotels &amp; Stays</p>
                <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $content->title }}</h1>
                @if($promoted ?? false)
                    <div class="mt-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-sand px-3 py-1 font-ui text-[11px] font-bold uppercase tracking-wider text-brand-900"><i class="fa-solid fa-star text-[9px]" aria-hidden="true"></i> Sponsored</span></div>
                @endif
                @if($content->metaString('hotel_tagline'))
                    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-brand-50/90">{{ $content->metaString('hotel_tagline') }}</p>
                @endif
                @if($content->author)
                    <div class="mt-4">
                        @include('partials.author-byline', ['author' => $content->author, 'content' => $content, 'tone' => 'dark'])
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    @if($stars > 0)
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-bold tracking-wider text-sand">{{ str_repeat('★', $stars) }}</span>
                    @endif
                    @if($content->priceBand())
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $content->priceBand() }}</span>
                    @endif
                    @if($content->settingLabel())
                        <span class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white">{{ $content->settingLabel() }}</span>
                    @endif
                    @foreach($cities as $city)
                        <a href="{{ $city->urlPath() }}" class="rounded-full bg-white/10 px-3 py-1 font-ui text-xs font-semibold text-white transition hover:bg-white/20 hover:text-sand">{{ $city->title }}</a>
                    @endforeach
                </div>
                @include('partials.favorite-button')
                @if($hasActions)
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if($booking !== '')
                            <a href="{{ $booking }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($booking) }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Check availability
                            </a>
                        @endif
                        @if($priceFromLabel !== '')
                            <span class="rounded-full bg-white/10 px-3 py-1.5 font-ui text-xs font-semibold text-white">From {{ $priceFromLabel }} / night</span>
                        @endif
                        @if($hasWebsite)
                            <a href="{{ $website }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 font-card text-sm font-medium text-brand-800 transition hover:bg-sand">
                                Hotel website
                            </a>
                        @endif
                    </div>
                @endif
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

                    @if($content->metaString('hotel_why_we_like'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Why We Like {{ $content->title }}</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('hotel_why_we_like')) !!}</div>
                        </section>
                    @endif

                    <div class="entry-content" data-entry-body>{!! $body !!}</div>

                    <x-ad placement="article_end" />

                    @if($rooms !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Rooms &amp; Suites</h2>
                            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                                @foreach($rooms as $room)
                                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                                        <h3 class="font-card text-lg font-semibold text-brand-900">{{ $room['name'] }}</h3>
                                        @if($room['description'])
                                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">{{ $room['description'] }}</p>
                                        @endif
                                        <dl class="mt-4 flex flex-wrap gap-2">
                                            @if($room['occupancy'])<div class="rounded-lg bg-brand-50 px-2.5 py-1.5"><dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Occupancy</dt><dd class="text-[13px] font-semibold text-brand-900">{{ $room['occupancy'] }}</dd></div>@endif
                                            @if($room['size'])<div class="rounded-lg bg-brand-50 px-2.5 py-1.5"><dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Size</dt><dd class="text-[13px] font-semibold text-brand-900">{{ $room['size'] }}</dd></div>@endif
                                            @if($room['price'])<div class="rounded-lg bg-brand-50 px-2.5 py-1.5"><dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Price</dt><dd class="text-[13px] font-semibold text-brand-900">{{ $room['price'] }}</dd></div>@endif
                                        </dl>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @include('partials.hotel-booking-cta', ['hotel' => $content])

                    @if($amenities !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Amenities &amp; Facilities</h2>
                            <ul class="mt-5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach($amenities as $amenity)
                                    <li class="flex items-center gap-2.5 text-[15px] text-slate-700">
                                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i></span>
                                        {{ config('site.hotel_amenities.'.$amenity) ?? ucwords(str_replace('_', ' ', $amenity)) }}
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if($content->metaString('hotel_good_to_know'))
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Good to Know</h2>
                            <div class="entry-content mt-4">{!! $html($content->metaString('hotel_good_to_know')) !!}</div>
                        </section>
                    @endif

                    @if($gallery !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Photo Gallery</h2>
                            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach($gallery as $image)
                                    <figure class="overflow-hidden rounded-xl">
                                        <img src="{{ $image->url('large') }}" alt="{{ $image->altText() ?: $content->title }}" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-500 hover:scale-105">
                                    </figure>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($bestFor !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Best For</h2>
                            <ul class="mt-4 flex flex-wrap gap-2">
                                @foreach($bestFor as $tag)
                                    <li class="rounded-full bg-brand-50 px-3 py-1.5 font-ui text-xs font-medium text-brand-700">{{ ucfirst(str_replace('_', ' ', $tag)) }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if($content->metaString('location_text') || $content->hasCoordinates())
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Location</h2>
                            @if($content->metaString('location_text'))
                                <div class="entry-content mt-4">{!! $html($content->metaString('location_text')) !!}</div>
                            @endif
                            @if($content->hasCoordinates())
                                <x-map
                                    class="mt-5"
                                    :lat="$content->latitude()"
                                    :lng="$content->longitude()"
                                    :zoom="15"
                                    :title="$content->title"
                                    type="hotel"
                                    type-label="Hotel"
                                    :label="'Map of '.$content->title"
                                    :markers="$map['markers']"
                                    :categories="$map['categories']"
                                    :filterable="true"
                                    :fit-on-filter="true"
                                />
                            @endif
                        </section>
                    @endif

                    @include('partials.faqs', ['faqs' => $content->faqs])

                    @include('partials.author-box', ['author' => $content->author])

                    @include('partials.reviews')
                </div>

                <aside class="space-y-3 lg:sticky lg:top-32 lg:max-h-[calc(100vh-9rem)] lg:self-start lg:overflow-y-auto">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card">
                        <div class="border-b border-slate-100 bg-gradient-to-br from-brand-50 to-white p-4">
                            <p class="font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-600">Check rates &amp; availability</p>
                            <h2 class="mt-0.5 font-display text-lg font-bold leading-snug text-brand-900">{{ $content->title }}</h2>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[13px]">
                                @if($stars > 0)
                                    <span class="font-ui text-xs font-bold tracking-wide text-amber-500" aria-label="{{ $stars }}-star hotel">{{ str_repeat('★', $stars) }}</span>
                                @endif
                                @if($priceFromLabel !== '')
                                    <span class="text-slate-600">From <strong class="font-semibold text-brand-900">{{ $priceFromLabel }}</strong> / night</span>
                                @elseif($content->priceBand())
                                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-ui text-[11px] font-medium text-brand-700">{{ $content->priceBand() }}</span>
                                @endif
                            </div>
                            @if($hasActions)
                                <div class="mt-3 flex flex-col gap-1.5">
                                    @if($booking !== '')
                                        <a class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-4 py-2.5 font-card text-[13px] font-semibold text-white transition hover:bg-accent-dark" href="{{ $booking }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($booking) }}">
                                            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Check availability
                                        </a>
                                    @endif
                                    @if($hasWebsite)
                                        <a class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-4 py-2 font-card text-[13px] font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50" href="{{ $website }}" target="_blank" rel="noopener nofollow">Hotel website</a>
                                    @endif
                                </div>
                            @endif
                            @if($bookingIsAffiliate)
                                @include('partials.affiliate-disclosure', ['class' => 'mt-2 text-[10px] leading-snug text-slate-500'])
                            @endif
                        </div>
                        <div class="p-4">
                            <p class="font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-600">At a glance</p>
                            @if($facts !== [])
                                <dl class="mt-1 divide-y divide-slate-100">
                                    @foreach($facts as $label => $value)
                                        @php
                                            $isCompact = isset($factDetails[$label]);
                                            $factTitle = $label === 'Address' ? $value : ($isCompact && $factDetails[$label] !== $value ? $factDetails[$label] : null);
                                        @endphp
                                        <div class="grid grid-cols-[96px_1fr] items-baseline gap-2 py-1">
                                            <dt class="font-ui text-[10px] font-semibold uppercase leading-tight tracking-wider text-slate-500">{{ $label }}</dt>
                                            <dd class="min-w-0 truncate text-[13px] font-medium leading-snug text-brand-900"@if($factTitle !== null) title="{{ $factTitle }}"@endif>{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                            @if($moreFacts !== [])
                                <details class="group mt-1.5 border-t border-slate-100 pt-1.5">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-600 transition hover:text-brand-700 [&::-webkit-details-marker]:hidden">
                                        More details
                                        <i class="fa-solid fa-chevron-down text-[9px] transition group-open:rotate-180" aria-hidden="true"></i>
                                    </summary>
                                    <dl class="mt-1 divide-y divide-slate-100">
                                        @foreach($moreFacts as $label => $value)
                                            <div class="grid grid-cols-[96px_1fr] items-baseline gap-2 py-1">
                                                <dt class="font-ui text-[10px] font-semibold uppercase leading-tight tracking-wider text-slate-500">{{ $label }}</dt>
                                                <dd class="min-w-0 truncate text-[13px] font-medium leading-snug text-brand-900" title="{{ $value }}">{{ $value }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </details>
                            @endif
                        </div>
                    </div>
                    @include('partials.advertise-cta', ['variant' => 'card'])
                    <x-banner placement="sidebar" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>

        @if($related->isNotEmpty())
            <section class="bg-brand-50/60 py-14">
                <x-container>
                    <x-section-heading eyebrow="Compare stays" title="More Hotels in Phuket" class="mb-8" />
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($related as $item)
                            @include('partials.cards.hotel', ['item' => $item])
                        @endforeach
                    </div>
                </x-container>
            </section>
        @endif

        @include('partials.mobile-booking-bar', [
            'url' => $barUrl,
            'label' => $booking !== '' ? 'Check availability' : 'Hotel website',
            'eyebrow' => $barEyebrow,
            'headline' => $barHeadline,
            'disclosure' => $bookingIsAffiliate,
        ])
    </article>
@endsection
