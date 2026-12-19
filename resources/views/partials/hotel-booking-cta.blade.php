@php
    $booking = $hotel->bookingUrl();
    $website = \App\Support\Html::relativeUrl($hotel->metaString('hotel_website_url'));
    $hasWebsite = $website !== '' && $website !== '#';
    $bookingIsAffiliate = \App\Support\Affiliate::isAffiliateUrl($booking);
    $bookingOnBooking = $bookingIsAffiliate || \App\Support\Affiliate::isBookingUrl($booking);
    $priceFromLabel = $hotel->priceFromLabel();
    $band = $hotel->priceBand();
    $stars = $hotel->starRating();
@endphp

{{-- In-article booking card that keeps the next step visible while scrolling. --}}
@if($booking !== '' || $hasWebsite)
    <aside class="overflow-hidden rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50 via-white to-sand/25 p-6 shadow-card sm:p-7" aria-label="Book {{ $hotel->title }}">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-accent">Book your stay</p>
                <h2 class="mt-1 font-display text-xl font-bold text-brand-900 sm:text-2xl">Stay at {{ $hotel->title }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm">
                    @if($stars > 0)
                        <span class="font-ui text-xs font-bold tracking-wide text-amber-500" aria-label="{{ $stars }}-star hotel">{{ str_repeat('★', $stars) }}</span>
                    @endif
                    @if($priceFromLabel !== '')
                        <span class="text-slate-600">Rooms from <strong class="font-semibold text-brand-900">{{ $priceFromLabel }}</strong> / night</span>
                    @elseif($band)
                        <span class="rounded-full bg-white px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $band }}</span>
                    @endif
                </div>
                @if($booking !== '')
                    <p class="mt-2 text-[15px] leading-relaxed text-slate-600">
                        {{ $bookingOnBooking ? 'Compare live room rates and availability on Booking.com.' : 'Check live rates and availability for your dates.' }}
                    </p>
                @endif
                @if($bookingIsAffiliate)
                    @include('partials.affiliate-disclosure', ['class' => 'mt-2 text-[11px] leading-relaxed text-slate-500'])
                @endif
            </div>
            <div class="flex shrink-0 flex-col gap-2 sm:w-56">
                @if($booking !== '')
                    <a href="{{ $booking }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($booking) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Check availability
                    </a>
                @endif
                @if($hasWebsite)
                    <a href="{{ $website }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 bg-white px-5 py-3 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                        Visit hotel website
                    </a>
                @endif
            </div>
        </div>
    </aside>
@endif
