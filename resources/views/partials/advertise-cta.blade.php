@php
    $variant = $variant ?? 'card';
    $discountPercent = \App\Support\Advertise::globalDiscountPercent();
@endphp

@if($variant === 'footer')
    <div class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-white/10 bg-white/5 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
        <div>
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Advertise with us</p>
            <p class="mt-1 text-sm leading-relaxed text-gray-300">
                Own a hotel, restaurant or tour in Phuket? Reach travellers planning their trip on {{ \App\Support\Site::name() }}.
                @if($discountPercent > 0)<span class="font-semibold text-white">{{ $discountPercent }}% off every placement right now.</span>@endif
            </p>
        </div>
        <a href="/advertise/" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-semibold text-white transition hover:bg-accent-dark">
            Advertise options <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    </div>
@elseif($variant === 'banner')
    <div class="relative isolate overflow-hidden rounded-2xl border border-brand-200 bg-brand-50 p-6 shadow-card sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-16 -z-10 h-48 w-48 rounded-full bg-accent/10 blur-3xl"></div>
        <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Advertise with us</p>
                <h2 class="mt-2 font-display text-2xl font-bold text-brand-900 sm:text-3xl">Own a hotel, restaurant or tour in Phuket?</h2>
                <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Put your business in front of travellers who are already planning their Phuket trip. Promoted listings, sponsored guides and self-serve banner ads — transparent pricing and secure Stripe checkout.</p>
                @if($discountPercent > 0)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 font-ui text-xs font-bold uppercase tracking-wider text-brand-700 shadow-sm">
                        <i class="fa-solid fa-tag text-[10px] text-accent" aria-hidden="true"></i> {{ $discountPercent }}% off every placement right now
                    </p>
                @endif
            </div>
            <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:flex-col">
                <a href="/advertise/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                    <i class="fa-solid fa-bullhorn text-xs" aria-hidden="true"></i> Advertise on {{ \App\Support\Site::name() }}
                </a>
                <a href="/contact/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-6 py-3 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-white">Talk to our team</a>
            </div>
        </div>
    </div>
@else
    <aside class="rounded-2xl border border-brand-200 bg-brand-50 p-5" aria-label="Advertise with us">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent/10 text-accent">
                <i class="fa-solid fa-bullhorn text-sm" aria-hidden="true"></i>
            </span>
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Advertise with us</p>
        </div>
        <h2 class="mt-3 font-display text-lg font-bold text-brand-900">Have a business in Phuket?</h2>
        <p class="mt-1.5 text-[14px] leading-relaxed text-slate-600">Get your hotel, restaurant or tour seen by travellers planning their trip.
            @if($discountPercent > 0)<span class="font-semibold text-brand-800">{{ $discountPercent }}% off all placements right now.</span>@endif
        </p>
        <a href="/advertise/" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-brand-900 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent">
            See advertise options <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    </aside>
@endif
