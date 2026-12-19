@extends('admin.layout')

@section('title', 'Products & pricing')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $autoActivateValue = (string) old('auto_activate_banners', $autoActivateBanners ? '1' : '0');
        $discountValue = (string) old('discount_percent', $discountPercent);
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Products &amp; pricing</h2>
                <p class="mt-1 text-sm text-slate-500">Edit the prices, names, durations and active state of every advertising product. Prices are in USD and the site-wide discount below is applied to every product at checkout.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.advertise.orders.index') }}" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-receipt text-xs" aria-hidden="true"></i> Ad orders</a>
                <a href="{{ route('admin.advertise.banners.index') }}" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-rectangle-ad text-xs" aria-hidden="true"></i> Banners</a>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h3 class="font-display text-lg font-bold text-brand-900">Stripe &amp; automation</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="flex items-center gap-3 rounded-xl border px-4 py-3 {{ $stripeReady ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                    <i class="fa-solid {{ $stripeReady ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
                    <div class="text-sm">
                        <p class="font-semibold">Stripe checkout {{ $stripeReady ? 'connected' : 'not configured' }}</p>
                        <p class="text-xs opacity-80">{{ $stripeReady ? 'STRIPE_SECRET is set — buyers are sent to Stripe Checkout.' : 'Add STRIPE_SECRET starting with sk_ or rk_ to .env — see the steps below.' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl border px-4 py-3 {{ $webhookReady ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                    <i class="fa-solid {{ $webhookReady ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
                    <div class="text-sm">
                        <p class="font-semibold">Webhook {{ $webhookReady ? 'configured' : 'not configured' }}</p>
                        <p class="break-all text-xs opacity-80">Endpoint: {{ url('/advertise/stripe/webhook') }}</p>
                        @if(! $webhookReady)<p class="text-xs opacity-80">Paste the real <code class="font-mono">whsec_…</code> signing secret (not the placeholder).</p>@endif
                    </div>
                </div>
            </div>
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">How to connect Stripe</p>
                <ol class="mt-2 list-decimal space-y-1 pl-4">
                    <li>Copy your keys from <a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline hover:text-accent">dashboard.stripe.com/apikeys</a>.</li>
                    <li>Add <code class="font-mono">STRIPE_SECRET=sk_test_…</code> / <code class="font-mono">sk_live_…</code> (or a restricted key <code class="font-mono">rk_…</code> with <strong>Checkout Sessions: Read + Write</strong>) and <code class="font-mono">STRIPE_KEY=pk_…</code> to the site's <code class="font-mono">.env</code> file.</li>
                    <li>In Stripe → Developers → Webhooks (in <strong>Live mode</strong> for live keys), add the endpoint above and select <code class="font-mono">checkout.session.completed</code> and <code class="font-mono">checkout.session.async_payment_succeeded</code>.</li>
                    <li>Click <strong>Reveal</strong> under the endpoint's signing secret, copy the real <code class="font-mono">whsec_…</code> value into <code class="font-mono">STRIPE_WEBHOOK_SECRET=whsec_…</code> in <code class="font-mono">.env</code> (replace any placeholder/comment), then run <code class="font-mono">php artisan config:clear</code>.</li>
                </ol>
                <p class="mt-2">Stripe checkout works with <code class="font-mono">STRIPE_SECRET</code> alone; the webhook secret makes orders settle automatically when the buyer does not return to the site. Orders still work as requests when Stripe keys are empty. Run <code class="font-mono">php artisan advertise:stripe-check</code> on the server to verify the key and its permissions.</p>
            </div>
        </section>

        <form method="POST" action="{{ route('admin.advertise.products.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-card sm:p-6">
                <h3 class="font-display text-lg font-bold text-brand-900">Site-wide discount</h3>
                <p class="mt-1 text-sm text-slate-600">Applied to every advertising product and banner placement. Volume discounts for longer campaigns still stack on top. Set to 0 to switch the discount off.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-[200px_minmax(0,1fr)] sm:items-center">
                    <div>
                        <label for="discount_percent" class="{{ $labelClass }}">Discount (%)</label>
                        <input id="discount_percent" name="discount_percent" type="number" min="0" max="100" step="1" required value="{{ $discountValue }}" class="{{ $inputClass }}">
                    </div>
                    <p class="rounded-xl border border-emerald-200 bg-white px-4 py-3 text-sm leading-relaxed text-slate-600">
                        Every price on the public <a href="{{ route('advertise.index') }}" class="font-semibold text-brand-700 underline hover:text-accent">/advertise/</a> pages and at Stripe checkout is reduced by this percentage.
                        @if($discountPercent > 0)
                            Customers currently see <strong class="font-semibold text-emerald-700">{{ $discountPercent }}% off</strong> all placements.
                        @else
                            The discount is currently switched off.
                        @endif
                    </p>
                </div>
                @error('discount_percent')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <h3 class="font-display text-lg font-bold text-brand-900">Automation</h3>
                <input type="hidden" name="auto_activate_banners" value="0">
                <label class="mt-3 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="auto_activate_banners" value="1" @checked($autoActivateValue === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>Activate paid banners automatically
                        <span class="mt-0.5 block text-xs font-normal text-slate-500">When on, a banner goes live the moment Stripe confirms payment. Turn off to review every banner first.</span>
                    </span>
                </label>
            </section>

            <div class="space-y-5">
                @foreach($products as $product)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid {{ \App\Support\Advertise::productIcon($product->key) }}" aria-hidden="true"></i></span>
                                    <h3 class="font-display text-lg font-bold text-brand-900">{{ $product->name }}</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] text-slate-500">{{ $product->slug }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Billed per {{ \App\Support\Advertise::unitLabel($product->unit) }} · base price {{ $product->priceLabel() }}
                                    @if($discountPercent > 0)
                                        · sale price {{ \App\Support\Advertise::money(\App\Support\Advertise::salePrice($product->price_cents)) }} / {{ \App\Support\Advertise::unitLabel($product->unit) }} ({{ $discountPercent }}% off)
                                    @endif
                                </p>
                            </div>
                            <input type="hidden" name="products[{{ $product->id }}][is_active]" value="0">
                            <label class="flex items-center gap-2 font-ui text-xs font-semibold text-slate-600">
                                <input type="checkbox" name="products[{{ $product->id }}][is_active]" value="1" @checked(old('products.'.$product->id.'.is_active', $product->is_active)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Active
                            </label>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="sm:col-span-2">
                                <label for="product-name-{{ $product->id }}" class="{{ $labelClass }}">Name</label>
                                <input id="product-name-{{ $product->id }}" name="products[{{ $product->id }}][name]" type="text" required value="{{ old('products.'.$product->id.'.name', $product->name) }}" class="{{ $inputClass }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="product-tagline-{{ $product->id }}" class="{{ $labelClass }}">Tagline</label>
                                <input id="product-tagline-{{ $product->id }}" name="products[{{ $product->id }}][tagline]" type="text" value="{{ old('products.'.$product->id.'.tagline', $product->tagline) }}" class="{{ $inputClass }}">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-4">
                                <label for="product-description-{{ $product->id }}" class="{{ $labelClass }}">Description</label>
                                <textarea id="product-description-{{ $product->id }}" name="products[{{ $product->id }}][description]" rows="2" class="{{ $inputClass }}">{{ old('products.'.$product->id.'.description', $product->description) }}</textarea>
                            </div>
                            <div>
                                <label for="product-price-{{ $product->id }}" class="{{ $labelClass }}">Price (USD) / {{ \App\Support\Advertise::unitLabel($product->unit) }}</label>
                                <input id="product-price-{{ $product->id }}" name="products[{{ $product->id }}][price]" type="number" step="0.01" min="0" required value="{{ old('products.'.$product->id.'.price', number_format($product->price_cents / 100, 2, '.', '')) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="product-min-{{ $product->id }}" class="{{ $labelClass }}">Min quantity</label>
                                <input id="product-min-{{ $product->id }}" name="products[{{ $product->id }}][min_quantity]" type="number" min="1" value="{{ $product->unit === 'one_time' ? 1 : old('products.'.$product->id.'.min_quantity', $product->min_quantity) }}" class="{{ $inputClass }}" @disabled($product->unit === 'one_time')>
                                @if($product->unit === 'one_time')<input type="hidden" name="products[{{ $product->id }}][min_quantity]" value="1">@endif
                            </div>
                            <div>
                                <label for="product-max-{{ $product->id }}" class="{{ $labelClass }}">Max quantity</label>
                                <input id="product-max-{{ $product->id }}" name="products[{{ $product->id }}][max_quantity]" type="number" min="1" value="{{ $product->unit === 'one_time' ? 1 : old('products.'.$product->id.'.max_quantity', $product->maxQuantity()) }}" class="{{ $inputClass }}" @disabled($product->unit === 'one_time')>
                                @if($product->unit === 'one_time')<input type="hidden" name="products[{{ $product->id }}][max_quantity]" value="1">@endif
                            </div>
                            <div>
                                <label for="product-sort-{{ $product->id }}" class="{{ $labelClass }}">Sort order</label>
                                <input id="product-sort-{{ $product->id }}" name="products[{{ $product->id }}][sort_order]" type="number" min="0" value="{{ old('products.'.$product->id.'.sort_order', $product->sort_order) }}" class="{{ $inputClass }}">
                            </div>
                        </div>

                        @if($product->variants->isNotEmpty())
                            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <p class="font-ui text-xs font-semibold uppercase tracking-wider text-slate-500">Banner placements</p>
                                <div class="mt-3 space-y-3">
                                    @foreach($product->variants as $variant)
                                        <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-12 sm:items-end">
                                            <input type="hidden" name="variants[{{ $variant->id }}][is_active]" value="0">
                                            <div class="sm:col-span-3">
                                                <label for="variant-label-{{ $variant->id }}" class="{{ $labelClass }}">Label</label>
                                                <input id="variant-label-{{ $variant->id }}" name="variants[{{ $variant->id }}][label]" type="text" required value="{{ old('variants.'.$variant->id.'.label', $variant->label) }}" class="{{ $inputClass }}">
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label for="variant-description-{{ $variant->id }}" class="{{ $labelClass }}">Description</label>
                                                <input id="variant-description-{{ $variant->id }}" name="variants[{{ $variant->id }}][description]" type="text" value="{{ old('variants.'.$variant->id.'.description', $variant->description) }}" class="{{ $inputClass }}">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label for="variant-price-{{ $variant->id }}" class="{{ $labelClass }}">Price (USD) / week</label>
                                                <input id="variant-price-{{ $variant->id }}" name="variants[{{ $variant->id }}][price]" type="number" step="0.01" min="0" required value="{{ old('variants.'.$variant->id.'.price', number_format($variant->price_cents / 100, 2, '.', '')) }}" class="{{ $inputClass }}">
                                            </div>
                                            <div class="sm:col-span-1">
                                                <label for="variant-sort-{{ $variant->id }}" class="{{ $labelClass }}">Sort</label>
                                                <input id="variant-sort-{{ $variant->id }}" name="variants[{{ $variant->id }}][sort_order]" type="number" min="0" value="{{ old('variants.'.$variant->id.'.sort_order', $variant->sort_order) }}" class="{{ $inputClass }}">
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="flex items-center gap-2 font-ui text-xs font-semibold text-slate-600">
                                                    <input type="checkbox" name="variants[{{ $variant->id }}][is_active]" value="1" @checked(old('variants.'.$variant->id.'.is_active', $variant->is_active)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Active
                                                </label>
                                                <p class="mt-1 font-mono text-[10px] text-slate-400">{{ $variant->key }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>

            @include('admin.partials.save-bar', [
                'saveLabel' => 'Save products & pricing',
                'cancelUrl' => route('admin.advertise.orders.index'),
                'cancelLabel' => 'Back to orders',
                'viewUrl' => route('advertise.index'),
                'viewLabel' => 'View advertise page',
            ])
        </form>
    </div>
@endsection
