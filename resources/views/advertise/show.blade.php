@extends('layouts.app')

@section('content')
    @php
        $isBanner = $product->key === 'banner_ads';
        $isBacklink = $product->key === 'backlink';
        $isPromoted = in_array($product->key, ['promoted_hotel', 'promoted_restaurant', 'promoted_activity', 'promoted_post'], true);
        $listingFieldLabels = [
            'promoted_hotel' => 'Hotel name',
            'promoted_restaurant' => 'Restaurant name',
            'promoted_activity' => 'Activity or tour name',
            'promoted_post' => 'Working title or topic',
            'backlink' => 'Business or brand name',
        ];
        $listingLabel = $listingFieldLabels[$product->key] ?? 'Business or listing name';
        $selectedVariantKey = (string) old('variant', $variants->first()?->key ?? '');
        $initialVariant = $variants->firstWhere('key', $selectedVariantKey);
        $initialUnitPrice = $initialVariant?->price_cents ?? $product->price_cents;
        $initialQuantity = (int) old('quantity', $product->min_quantity);
        $discountPercent = \App\Support\Advertise::globalDiscountPercent();
        $initialBreakdown = \App\Support\Advertise::priceBreakdown($initialUnitPrice, $product->unit, $initialQuantity);
        $initialSubtotal = $initialBreakdown['subtotal_cents'];
        $initialSalePercent = $initialBreakdown['sale_discount_percent'];
        $initialSaleDiscount = $initialBreakdown['sale_discount_cents'];
        $initialVolumePercent = $initialBreakdown['volume_discount_percent'];
        $initialVolumeDiscount = $initialBreakdown['volume_discount_cents'];
        $initialTotal = $initialBreakdown['total_cents'];
        $discountTiers = collect(config('advertise.discounts.'.$product->unit, []))
            ->map(fn ($percent, $threshold) => $threshold.'+ '.\Illuminate\Support\Str::plural($product->unit, (int) $threshold).' — save '.$percent.'%')
            ->values();
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $startingPrice = $variants->isNotEmpty() ? (int) $variants->min('price_cents') : $product->price_cents;
        $startingSalePrice = \App\Support\Advertise::salePrice($startingPrice);
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-end">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sand text-brand-900">
                            <i class="fa-solid {{ \App\Support\Advertise::productIcon($product->key) }} text-lg" aria-hidden="true"></i>
                        </span>
                        <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Advertise on {{ \App\Support\Site::name() }}</p>
                    </div>
                    <h1 class="mt-4 max-w-3xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $product->name }}</h1>
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-50/90">{{ $product->tagline }}</p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="#order-form" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                            <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i> Order this placement
                        </a>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 font-ui text-xs font-semibold text-white">
                            From {{ \App\Support\Advertise::money($startingSalePrice) }} / {{ \App\Support\Advertise::unitLabel($product->unit) }}
                            @if($discountPercent > 0)
                                <s class="font-medium text-white/60">{{ \App\Support\Advertise::money($startingPrice) }}</s>
                                <span class="rounded-full bg-sand px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-900">{{ $discountPercent }}% off</span>
                            @endif
                        </span>
                        <span class="rounded-full bg-white/10 px-4 py-2 font-ui text-xs font-semibold text-white">USD · Stripe checkout</span>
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

    <section class="py-12 lg:py-16">
        <x-container>
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_440px]">
                <div class="min-w-0 space-y-10">
                    @if($product->description)
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">About this placement</h2>
                            <p class="mt-3 text-[17px] leading-relaxed text-slate-600">{{ $product->description }}</p>
                        </section>
                    @endif

                    @if(! empty($copy['features']))
                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">What's included</h2>
                            <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                                @foreach($copy['features'] as $feature)
                                    <li class="flex items-start gap-2.5 text-[15px] leading-relaxed text-slate-600">
                                        <i class="fa-solid fa-circle-check mt-1 text-emerald-500" aria-hidden="true"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    @if($faqs !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Frequently asked questions</h2>
                            <div class="mt-4 space-y-3">
                                @foreach($faqs as $faq)
                                    <details class="faq-item rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-card text-[15px] font-semibold text-brand-900">{{ $faq['question'] }}<i class="fa-solid fa-chevron-down text-[10px] text-slate-400" aria-hidden="true"></i></summary>
                                        <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ $faq['answer'] }}</p>
                                    </details>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($otherProducts->isNotEmpty())
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Other ways to advertise</h2>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                @foreach($otherProducts as $other)
                                    <a href="{{ route('advertise.show', $other->slug) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-card transition hover:-translate-y-0.5 hover:border-brand-300">
                                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                            <i class="fa-solid {{ \App\Support\Advertise::productIcon($other->key) }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-card text-sm font-semibold text-brand-900 group-hover:text-brand-600">{{ $other->name }}</span>
                                            <span class="block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                                From {{ \App\Support\Advertise::money(\App\Support\Advertise::salePrice($other->price_cents)) }} / {{ \App\Support\Advertise::unitLabel($other->unit) }}
                                                @if($discountPercent > 0)
                                                    <s class="ml-1 font-medium text-slate-400">{{ \App\Support\Advertise::money($other->price_cents) }}</s>
                                                @endif
                                            </span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <aside id="order-form" class="scroll-mt-28 lg:sticky lg:top-32 lg:self-start">
                    <form method="POST" action="{{ route('advertise.orders.store', $product->slug) }}" enctype="multipart/form-data"
                        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6"
                        data-advertise-form
                        data-currency-symbol="{{ \App\Support\Advertise::currencySymbol() }}"
                        data-unit="{{ $product->unit }}"
                        data-default-unit-price="{{ $product->price_cents }}"
                        data-discount-percent="{{ $discountPercent }}"
                        data-discounts="{{ json_encode((object) config('advertise.discounts.'.$product->unit, [])) }}">
                        @csrf

                        <div>
                            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Order now</p>
                            <h2 class="mt-1 font-display text-xl font-bold text-brand-900">{{ $product->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Secure checkout in USD. Takes about a minute.</p>
                        </div>

                        @if($errors->any())
                            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                                <p class="font-ui text-xs font-semibold uppercase tracking-wider text-rose-600">Please check the form</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($variants->isNotEmpty())
                            <fieldset>
                                <legend class="{{ $labelClass }}">Placement</legend>
                                <div class="space-y-2">
                                    @foreach($variants as $variant)
                                        @php
                                            $isChecked = $selectedVariantKey === $variant->key;
                                            $placementMeta = $variant->placementMeta();
                                            $size = (string) ($placementMeta['size'] ?? '');
                                        @endphp
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition {{ $isChecked ? 'border-accent bg-accent/5' : 'border-slate-200 bg-white hover:border-brand-300' }}">
                                            <input type="radio" name="variant" value="{{ $variant->key }}" data-variant-input data-price-cents="{{ $variant->price_cents }}" data-size="{{ $size }}" @checked($isChecked) class="mt-1 h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center justify-between gap-2">
                                                    <span class="font-card text-sm font-semibold text-brand-900">{{ $variant->label }}</span>
                                                    <span class="shrink-0 text-right font-ui text-xs font-semibold text-accent">
                                                        {{ \App\Support\Advertise::money(\App\Support\Advertise::salePrice($variant->price_cents)) }} / {{ \App\Support\Advertise::unitLabel($product->unit) }}
                                                        @if($discountPercent > 0)
                                                            <s class="ml-1 font-medium text-slate-400">{{ \App\Support\Advertise::money($variant->price_cents) }}</s>
                                                        @endif
                                                    </span>
                                                </span>
                                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $variant->description }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('variant')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif

                        @if($product->unit !== 'one_time')
                            <div>
                                <label for="ad-quantity" class="{{ $labelClass }}">Duration</label>
                                <select id="ad-quantity" name="quantity" data-quantity-input class="{{ $inputClass }}">
                                    @foreach($quantityOptions as $option)
                                        <option value="{{ $option }}" @selected($initialQuantity === $option)>{{ $option }} {{ \Illuminate\Support\Str::plural($product->unit, $option) }}</option>
                                    @endforeach
                                </select>
                                @if($discountTiers->isNotEmpty())
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $discountTiers->implode(' · ') }}</p>
                                @endif
                                @error('quantity')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @else
                            <input type="hidden" name="quantity" value="1" data-quantity-input>
                            <p class="rounded-xl bg-brand-50 px-4 py-3 font-ui text-xs font-semibold text-brand-700">One-time purchase · no subscription</p>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="ad-name" class="{{ $labelClass }}">Your name</label>
                                <input id="ad-name" name="name" type="text" required value="{{ old('name') }}" autocomplete="name" class="{{ $inputClass }}">
                                @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-email" class="{{ $labelClass }}">Email</label>
                                <input id="ad-email" name="email" type="email" required value="{{ old('email') }}" autocomplete="email" class="{{ $inputClass }}">
                                @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-company" class="{{ $labelClass }}">Company (optional)</label>
                                <input id="ad-company" name="company" type="text" value="{{ old('company') }}" autocomplete="organization" class="{{ $inputClass }}">
                                @error('company')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-phone" class="{{ $labelClass }}">Phone (optional)</label>
                                <input id="ad-phone" name="phone" type="text" value="{{ old('phone') }}" autocomplete="tel" class="{{ $inputClass }}">
                                @error('phone')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if($isPromoted || $isBacklink)
                            <div>
                                <label for="ad-listing-name" class="{{ $labelClass }}">{{ $listingLabel }}</label>
                                <input id="ad-listing-name" name="listing_name" type="text" required value="{{ old('listing_name') }}" class="{{ $inputClass }}">
                                @error('listing_name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        @if($isBacklink)
                            <div>
                                <label for="ad-target-url" class="{{ $labelClass }}">Page you want to link to</label>
                                <input id="ad-target-url" name="target_url" type="url" required value="{{ old('target_url') }}" placeholder="https://example.com/your-page" class="{{ $inputClass }}">
                                @error('target_url')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-anchor-text" class="{{ $labelClass }}">Preferred anchor text</label>
                                <input id="ad-anchor-text" name="anchor_text" type="text" required value="{{ old('anchor_text') }}" maxlength="120" class="{{ $inputClass }}">
                                @error('anchor_text')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        @if($isPromoted)
                            <div>
                                <label for="ad-website-url" class="{{ $labelClass }}">Website or booking URL (optional)</label>
                                <input id="ad-website-url" name="website_url" type="url" value="{{ old('website_url') }}" placeholder="https://example.com" class="{{ $inputClass }}">
                                @error('website_url')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        @if($isBanner)
                            <div>
                                <label for="ad-target-url" class="{{ $labelClass }}">Click-through URL</label>
                                <input id="ad-target-url" name="target_url" type="url" required value="{{ old('target_url') }}" placeholder="https://example.com/offer" class="{{ $inputClass }}">
                                @error('target_url')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-alt-text" class="{{ $labelClass }}">Image alt text (optional)</label>
                                <input id="ad-alt-text" name="alt_text" type="text" value="{{ old('alt_text') }}" maxlength="255" class="{{ $inputClass }}">
                                @error('alt_text')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="ad-banner-file" class="{{ $labelClass }}">Banner image</label>
                                <input id="ad-banner-file" name="banner_file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" required class="block w-full cursor-pointer rounded-xl border border-dashed border-brand-300 bg-brand-50/40 px-3.5 py-3 font-sans text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-600 file:px-4 file:py-2 file:font-card file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700">
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Recommended size: <strong data-banner-size-hint>{{ $variants->first()?->placementMeta()['size'] ?? 'see placement' }}</strong> · JPG, PNG, WebP or GIF up to {{ (int) (\App\Support\Advertise::bannerMaxUploadKb() / 1024) }} MB.</p>
                                @error('banner_file')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <div>
                            <label for="ad-notes" class="{{ $labelClass }}">Anything we should know? (optional)</label>
                            <textarea id="ad-notes" name="notes" rows="3" placeholder="{{ $isBanner ? 'Target audience, preferred start date or campaign notes…' : 'Your goals, offers, target area, existing listing links or key messages…' }}" class="{{ $inputClass }}">{{ old('notes') }}</textarea>
                            @error('notes')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4" data-advertise-summary>
                            <dl class="space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Unit price</dt>
                                    <dd class="font-medium text-brand-900"><span data-summary-unit>{{ \App\Support\Advertise::moneyExact($initialUnitPrice) }}</span> / {{ \App\Support\Advertise::unitLabel($product->unit) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Duration</dt>
                                    <dd class="font-medium text-brand-900">
                                        @if($product->unit === 'one_time')
                                            One-time
                                        @else
                                            <span data-summary-quantity>{{ $initialQuantity }}</span> × {{ \App\Support\Advertise::unitLabel($product->unit) }}
                                        @endif
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Subtotal</dt>
                                    <dd class="font-medium text-brand-900" data-summary-subtotal>{{ \App\Support\Advertise::moneyExact($initialSubtotal) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 text-emerald-700 {{ $initialSaleDiscount > 0 ? '' : 'hidden' }}" data-summary-sale-row>
                                    <dt>Sale discount <span class="font-ui text-[11px] font-semibold" data-summary-sale-label>{{ $initialSalePercent > 0 ? $initialSalePercent.'% off' : '' }}</span></dt>
                                    <dd class="font-semibold" data-summary-sale>-{{ \App\Support\Advertise::moneyExact($initialSaleDiscount) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 text-emerald-700 {{ $initialVolumeDiscount > 0 ? '' : 'hidden' }}" data-summary-volume-row>
                                    <dt>Volume discount <span class="font-ui text-[11px] font-semibold" data-summary-volume-label>{{ $initialVolumePercent > 0 ? $initialVolumePercent.'% off' : '' }}</span></dt>
                                    <dd class="font-semibold" data-summary-volume>-{{ \App\Support\Advertise::moneyExact($initialVolumeDiscount) }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-3 border-t border-slate-200 pt-3">
                                    <dt class="font-ui text-xs font-semibold uppercase tracking-wider text-slate-600">Total today</dt>
                                    <dd class="font-display text-2xl font-bold text-brand-900" data-summary-total>{{ \App\Support\Advertise::money($initialTotal) }}</dd>
                                </div>
                            </dl>
                            <p class="mt-2 text-xs text-slate-500">All prices in USD.@if($discountPercent > 0) {{ $discountPercent }}% site-wide discount included.@endif Longer runs save more automatically.</p>
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3.5 font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                            <i class="fa-solid {{ $stripeReady ? 'fa-lock' : 'fa-paper-plane' }} text-xs" aria-hidden="true"></i>
                            {{ $stripeReady ? 'Continue to secure checkout' : 'Submit order request' }}
                        </button>
                        <p class="text-center text-xs leading-relaxed text-slate-500">
                            @if($stripeReady)
                                You'll be redirected to Stripe to pay securely by card. No card details touch our servers.
                            @else
                                Online card payments are being switched on. We'll email you a secure payment link.
                            @endif
                        </p>
                    </form>
                </aside>
            </div>
        </x-container>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-advertise-form]');

            if (!form) {
                return;
            }

            const currency = form.dataset.currencySymbol || '$';
            const discounts = JSON.parse(form.dataset.discounts || '{}') || {};
            const defaultUnitPrice = parseInt(form.dataset.defaultUnitPrice || '0', 10);
            const salePercent = parseInt(form.dataset.discountPercent || '0', 10) || 0;

            const formatMoney = (cents) => {
                const value = Math.max(0, Math.round(cents)) / 100;
                const decimals = Number.isInteger(value) ? 0 : 2;

                return currency + value.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: 2 });
            };

            const discountPercent = (quantity) => {
                let percent = 0;

                Object.keys(discounts).forEach((threshold) => {
                    if (quantity >= parseInt(threshold, 10)) {
                        percent = Math.max(percent, parseInt(discounts[threshold], 10) || 0);
                    }
                });

                return percent;
            };

            const syncVariantStyles = () => {
                form.querySelectorAll('[data-variant-input]').forEach((input) => {
                    const label = input.closest('label');

                    if (!label) {
                        return;
                    }

                    label.classList.toggle('border-accent', input.checked);
                    label.classList.toggle('bg-accent/5', input.checked);
                    label.classList.toggle('border-slate-200', !input.checked);
                });
            };

            const update = () => {
                const quantityInput = form.querySelector('[data-quantity-input]');
                const quantity = parseInt(quantityInput ? quantityInput.value : '1', 10) || 1;
                const variant = form.querySelector('[data-variant-input]:checked');
                const unitPrice = variant ? parseInt(variant.dataset.priceCents || '0', 10) : defaultUnitPrice;
                const subtotal = unitPrice * quantity;
                const saleDiscount = salePercent > 0 ? Math.round(subtotal * salePercent / 100) : 0;
                const percent = discountPercent(quantity);
                const volumeDiscount = Math.min(
                    percent > 0 ? Math.round(subtotal * percent / 100) : 0,
                    Math.max(0, subtotal - saleDiscount)
                );
                const total = Math.max(0, subtotal - saleDiscount - volumeDiscount);

                const set = (selector, text) => {
                    const element = form.querySelector(selector);

                    if (element) {
                        element.textContent = text;
                    }
                };

                set('[data-summary-unit]', formatMoney(unitPrice));
                set('[data-summary-quantity]', String(quantity));
                set('[data-summary-subtotal]', formatMoney(subtotal));
                set('[data-summary-sale]', '-' + formatMoney(saleDiscount));
                set('[data-summary-sale-label]', salePercent > 0 ? salePercent + '% off' : '');
                set('[data-summary-volume]', '-' + formatMoney(volumeDiscount));
                set('[data-summary-volume-label]', percent > 0 ? percent + '% off' : '');
                set('[data-summary-total]', formatMoney(total));

                const saleRow = form.querySelector('[data-summary-sale-row]');

                if (saleRow) {
                    saleRow.classList.toggle('hidden', saleDiscount <= 0);
                }

                const volumeRow = form.querySelector('[data-summary-volume-row]');

                if (volumeRow) {
                    volumeRow.classList.toggle('hidden', volumeDiscount <= 0);
                }

                if (variant) {
                    const size = variant.dataset.size || '';

                    form.querySelectorAll('[data-banner-size-hint]').forEach((element) => {
                        if (size) {
                            element.textContent = size;
                        }
                    });
                }

                syncVariantStyles();
            };

            form.querySelectorAll('[data-variant-input], [data-quantity-input]').forEach((input) => {
                input.addEventListener('change', update);
            });

            update();
        });
    </script>
@endpush
