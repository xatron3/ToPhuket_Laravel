@extends('layouts.app')

@section('content')
    @php
        $isPaid = $order->isPaid();
    @endphp

    <section class="border-b border-slate-200 bg-brand-50/60">
        <x-container class="py-10 sm:py-12">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs])
            <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-accent">Advertising order</p>
                    <h1 class="mt-1 font-display text-3xl font-bold leading-tight text-brand-900 sm:text-4xl">{{ $order->product_name }}</h1>
                    <p class="mt-2 font-ui text-sm font-semibold text-slate-500">Reference <span class="font-mono text-brand-800">{{ $order->reference }}</span></p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold {{ $isPaid ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' }}">
                        <i class="fa-solid {{ $isPaid ? 'fa-circle-check' : 'fa-clock' }} text-[10px]" aria-hidden="true"></i>
                        {{ $order->statusLabel() }}
                    </span>
                    <p class="mt-2 font-display text-3xl font-bold text-brand-900">{{ $order->totalLabel() }}</p>
                    <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total in USD</p>
                </div>
            </div>
        </x-container>
    </section>

    <x-container class="py-10 lg:py-12">
        <div class="space-y-5">
            @if(session('status'))
                <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500" aria-hidden="true"></i>
                    <p class="font-medium">{{ session('status') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500" aria-hidden="true"></i>
                    <p class="font-medium">{{ session('error') }}</p>
                </div>
            @endif

            @if($cancelled && ! $isPaid)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                    Payment was cancelled. Your order is saved — you can try the secure checkout again below.
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <div class="min-w-0 space-y-6">
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                        @if($order->status === \App\Models\AdOrder::STATUS_PENDING)
                            <h2 class="font-display text-xl font-bold text-brand-900">Complete your payment</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Your order is reserved but not yet paid. Complete checkout to start your placement.</p>
                            @if($stripeReady)
                                <form method="POST" action="{{ route('advertise.orders.pay', $order->reference) }}" class="mt-5">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                                        <i class="fa-solid fa-lock text-xs" aria-hidden="true"></i> Pay {{ $order->shortTotalLabel() }} securely with Stripe
                                    </button>
                                </form>
                            @else
                                <p class="mt-4 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800">Online card payments are not switched on yet. We will email a secure payment link to <strong>{{ $order->advertiser_email }}</strong>.</p>
                            @endif
                        @elseif($order->status === \App\Models\AdOrder::STATUS_PAID && $order->isBanner())
                            <h2 class="font-display text-xl font-bold text-brand-900">Payment received — banner awaiting review</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Thank you! Your banner is queued for a quick review and will go live for the dates shown shortly. We will email you at <strong>{{ $order->advertiser_email }}</strong> if anything needs changing.</p>
                        @elseif($order->status === \App\Models\AdOrder::STATUS_PAID)
                            <h2 class="font-display text-xl font-bold text-brand-900">Payment received — we are preparing your placement</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Thank you! Our team has your order and will prepare your placement, then update this page and email <strong>{{ $order->advertiser_email }}</strong> once it is live.</p>
                            @if($order->product_key === 'backlink')
                                <p class="mt-3 text-[15px] leading-relaxed text-slate-600">We place editorial links within 2–3 business days and will send you the live URL as soon as it is published.</p>
                            @endif
                        @elseif($order->status === \App\Models\AdOrder::STATUS_ACTIVE)
                            <h2 class="font-display text-xl font-bold text-brand-900">Your placement is live</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Everything is up and running. Keep this page bookmarked — it shows the current status of your campaign.</p>
                        @elseif(in_array($order->status, [\App\Models\AdOrder::STATUS_FULFILLED, \App\Models\AdOrder::STATUS_COMPLETED], true))
                            <h2 class="font-display text-xl font-bold text-brand-900">Order complete</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Thank you for advertising with {{ \App\Support\Site::name() }}. This order has been fulfilled.</p>
                        @else
                            <h2 class="font-display text-xl font-bold text-brand-900">Order cancelled</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">This order was cancelled. If this was unexpected, contact us with your reference and we will help.</p>
                        @endif

                        @if($order->starts_at || $order->ends_at)
                            <dl class="mt-5 grid gap-3 sm:grid-cols-2">
                                @if($order->starts_at)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                        <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Starts</dt>
                                        <dd class="mt-0.5 font-card text-sm font-semibold text-brand-900">{{ $order->starts_at->format('F j, Y') }}</dd>
                                    </div>
                                @endif
                                @if($order->ends_at)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                        <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Ends</dt>
                                        <dd class="mt-0.5 font-card text-sm font-semibold text-brand-900">{{ $order->ends_at->format('F j, Y') }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                        @if($order->content && $order->isPromotion())
                            <a href="{{ $order->content->urlPath() }}" class="mt-5 inline-flex items-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i> View your promoted page
                            </a>
                        @endif
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                        <h2 class="font-display text-xl font-bold text-brand-900">Order summary</h2>
                        <dl class="mt-4 divide-y divide-slate-100 text-sm">
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Product</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->product_name }}</dd>
                            </div>
                            @if($order->variant_label)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Placement</dt>
                                    <dd class="text-right font-medium text-brand-900">{{ $order->variant_label }}</dd>
                                </div>
                            @endif
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Duration</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->durationLabel() }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Unit price</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->unitPriceLabel() }} / {{ \App\Support\Advertise::unitLabel($order->unit) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Subtotal</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->subtotalLabel() }}</dd>
                            </div>
                            @if($order->sale_discount_cents > 0)
                                <div class="flex items-start justify-between gap-4 py-2.5 text-emerald-700">
                                    <dt>Sale discount ({{ $order->sale_discount_percent }}% off)</dt>
                                    <dd class="text-right font-semibold">-{{ $order->saleDiscountLabel() }}</dd>
                                </div>
                            @endif
                            @if($order->volumeDiscountCents() > 0)
                                <div class="flex items-start justify-between gap-4 py-2.5 text-emerald-700">
                                    <dt>Volume discount @if($order->volume_discount_percent > 0)({{ $order->volume_discount_percent }}% off)@endif</dt>
                                    <dd class="text-right font-semibold">-{{ $order->volumeDiscountLabel() }}</dd>
                                </div>
                            @endif
                            <div class="flex items-baseline justify-between gap-4 py-3">
                                <dt class="font-ui text-xs font-semibold uppercase tracking-wider text-slate-600">Total paid</dt>
                                <dd class="text-right font-display text-xl font-bold text-brand-900">{{ $order->totalLabel() }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                        <h2 class="font-display text-xl font-bold text-brand-900">Your details</h2>
                        <dl class="mt-4 divide-y divide-slate-100 text-sm">
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Contact</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->advertiser_name }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Email</dt>
                                <dd class="text-right font-medium text-brand-900">{{ $order->advertiser_email }}</dd>
                            </div>
                            @if($order->company)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Company</dt>
                                    <dd class="text-right font-medium text-brand-900">{{ $order->company }}</dd>
                                </div>
                            @endif
                            @if($order->listing_name)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Listing / topic</dt>
                                    <dd class="text-right font-medium text-brand-900">{{ $order->listing_name }}</dd>
                                </div>
                            @endif
                            @if($order->website_url)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Website</dt>
                                    <dd class="break-all text-right font-medium text-brand-900">{{ $order->website_url }}</dd>
                                </div>
                            @endif
                            @if($order->target_url)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Target URL</dt>
                                    <dd class="break-all text-right font-medium text-brand-900">{{ $order->target_url }}</dd>
                                </div>
                            @endif
                            @if($order->anchor_text)
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="text-slate-500">Anchor text</dt>
                                    <dd class="text-right font-medium text-brand-900">{{ $order->anchor_text }}</dd>
                                </div>
                            @endif
                            @if($order->notes)
                                <div class="py-2.5">
                                    <dt class="text-slate-500">Notes</dt>
                                    <dd class="mt-1 text-[15px] leading-relaxed text-slate-700">{{ $order->notes }}</dd>
                                </div>
                            @endif
                        </dl>
                    </section>
                </div>

                <aside class="space-y-5 lg:sticky lg:top-32 lg:self-start">
                    @if($order->banner)
                        @php $banner = $order->banner; @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Your banner</p>
                            <h2 class="mt-1 font-display text-lg font-bold text-brand-900">{{ $banner->placementLabel() }}</h2>
                            <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-2">
                                <img src="{{ $banner->url() }}" alt="{{ $banner->altText() }}" class="mx-auto h-auto max-h-56 w-auto max-w-full rounded-lg object-contain">
                            </div>
                            <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                                <div class="rounded-xl bg-slate-50 px-2 py-2.5">
                                    <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Views</dt>
                                    <dd class="mt-0.5 font-display text-lg font-bold text-brand-900">{{ number_format($banner->impressions) }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 px-2 py-2.5">
                                    <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Clicks</dt>
                                    <dd class="mt-0.5 font-display text-lg font-bold text-brand-900">{{ number_format($banner->clicks) }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 px-2 py-2.5">
                                    <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">CTR</dt>
                                    <dd class="mt-0.5 font-display text-lg font-bold text-brand-900">{{ $banner->clickThroughRate() }}</dd>
                                </div>
                            </dl>
                            <p class="mt-3 text-xs leading-relaxed text-slate-500">Status: <strong class="font-semibold text-brand-800">{{ $banner->statusLabel() }}</strong>. Tracking starts when the banner goes live.</p>
                        </div>
                    @endif

                    <div class="rounded-2xl border border-brand-200 bg-brand-50 p-5">
                        <h2 class="font-display text-lg font-bold text-brand-900">Need a hand?</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Email us with your order reference <strong class="font-mono text-xs">{{ $order->reference }}</strong> and we will help with creative, links or dates.</p>
                        <a href="/contact/" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 shadow-sm transition hover:bg-brand-600 hover:text-white">Contact us</a>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                        <h2 class="font-display text-lg font-bold text-brand-900">Explore more placements</h2>
                        <div class="mt-3 flex flex-col gap-2">
                            <a href="{{ route('advertise.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">All advertise options</a>
                            <a href="/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Back to {{ \App\Support\Site::name() }}</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </x-container>
@endsection
