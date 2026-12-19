@extends('admin.layout')

@section('title', 'Order '.$order->reference)

@section('content')
    @php
        $badgeClasses = [
            'pending' => 'bg-amber-50 text-amber-700',
            'paid' => 'bg-sky-50 text-sky-700',
            'active' => 'bg-emerald-50 text-emerald-700',
            'fulfilled' => 'bg-emerald-50 text-emerald-700',
            'completed' => 'bg-slate-100 text-slate-600',
            'cancelled' => 'bg-rose-50 text-rose-700',
        ];
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.advertise.orders.index') }}" class="inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent"><i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> All ad orders</a>
                <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">{{ $order->product_name }} <span class="font-mono text-base font-semibold text-slate-400">{{ $order->reference }}</span></h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full px-3 py-1.5 font-ui text-xs font-semibold {{ $badgeClasses[$order->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $order->statusLabel() }}</span>
                <span class="rounded-full bg-brand-50 px-3 py-1.5 font-ui text-xs font-semibold text-brand-700">{{ $order->totalLabel() }}</span>
                @if($order->banner)
                    <a href="{{ route('admin.advertise.banners.edit', $order->banner->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-rectangle-ad text-[10px]" aria-hidden="true"></i> Edit banner</a>
                @endif
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
            <div class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                    <h3 class="font-display text-lg font-bold text-brand-900">Order details</h3>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="{{ $labelClass }}">Product</dt>
                            <dd class="font-medium text-brand-900">{{ $order->product_name }}</dd>
                            @if($order->variant_label)<dd class="text-xs text-slate-500">{{ $order->variant_label }}</dd>@endif
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Duration / quantity</dt>
                            <dd class="font-medium text-brand-900">{{ $order->durationLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Unit price</dt>
                            <dd class="font-medium text-brand-900">{{ $order->unitPriceLabel() }} / {{ \App\Support\Advertise::unitLabel($order->unit) }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Totals</dt>
                            <dd class="font-medium text-brand-900">
                                {{ $order->subtotalLabel() }}
                                @if($order->sale_discount_cents > 0)
                                    <span class="text-emerald-700">− {{ $order->saleDiscountLabel() }} sale ({{ $order->sale_discount_percent }}%)</span>
                                @endif
                                @if($order->volumeDiscountCents() > 0)
                                    <span class="text-emerald-700">− {{ $order->volumeDiscountLabel() }}@if($order->volume_discount_percent > 0) volume ({{ $order->volume_discount_percent }}%)@endif</span>
                                @endif
                                = {{ $order->totalLabel() }}
                            </dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Created</dt>
                            <dd class="font-medium text-brand-900">{{ $order->created_at?->format('M j, Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Payment</dt>
                            <dd class="font-medium {{ $order->isPaid() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $order->isPaid() ? 'Paid '.$order->paid_at?->format('M j, Y H:i') : 'Not paid yet' }}</dd>
                            @if($order->stripe_payment_intent_id)<dd class="truncate font-mono text-[11px] text-slate-400">{{ $order->stripe_payment_intent_id }}</dd>@endif
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                    <h3 class="font-display text-lg font-bold text-brand-900">Advertiser</h3>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="{{ $labelClass }}">Contact</dt>
                            <dd class="font-medium text-brand-900">{{ $order->advertiser_name }}</dd>
                            <dd class="text-xs text-slate-500">{{ $order->advertiser_email }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Company / phone</dt>
                            <dd class="font-medium text-brand-900">{{ $order->company ?: '—' }}</dd>
                            <dd class="text-xs text-slate-500">{{ $order->phone ?: '' }}</dd>
                        </div>
                        @if($order->listing_name)
                            <div>
                                <dt class="{{ $labelClass }}">Listing / topic</dt>
                                <dd class="font-medium text-brand-900">{{ $order->listing_name }}</dd>
                            </div>
                        @endif
                        @if($order->website_url)
                            <div>
                                <dt class="{{ $labelClass }}">Website</dt>
                                <dd class="break-all font-medium text-brand-900">{{ $order->website_url }}</dd>
                            </div>
                        @endif
                        @if($order->target_url)
                            <div>
                                <dt class="{{ $labelClass }}">Target URL</dt>
                                <dd class="break-all font-medium text-brand-900">{{ $order->target_url }}</dd>
                            </div>
                        @endif
                        @if($order->anchor_text)
                            <div>
                                <dt class="{{ $labelClass }}">Anchor text</dt>
                                <dd class="font-medium text-brand-900">{{ $order->anchor_text }}</dd>
                            </div>
                        @endif
                    </dl>
                    @if($order->notes)
                        <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3">
                            <p class="{{ $labelClass }}">Advertiser notes</p>
                            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $order->notes }}</p>
                        </div>
                    @endif
                </section>

                @if($order->banner)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display text-lg font-bold text-brand-900">Banner creative</h3>
                            <a href="{{ route('admin.advertise.banners.edit', $order->banner->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit banner</a>
                        </div>
                        <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <img src="{{ $order->banner->url() }}" alt="{{ $order->banner->altText() }}" class="mx-auto h-auto max-h-64 w-auto max-w-full rounded-lg object-contain">
                        </div>
                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="{{ $labelClass }}">Placement</dt>
                                <dd class="font-medium text-brand-900">{{ $order->banner->placementLabel() }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $labelClass }}">Banner status</dt>
                                <dd class="font-medium text-brand-900">{{ $order->banner->statusLabel() }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $labelClass }}">Views</dt>
                                <dd class="font-medium text-brand-900">{{ number_format($order->banner->impressions) }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $labelClass }}">Clicks</dt>
                                <dd class="font-medium text-brand-900">{{ number_format($order->banner->clicks) }} <span class="text-xs text-slate-500">({{ $order->banner->clickThroughRate() }})</span></dd>
                            </div>
                            <div class="col-span-2 sm:col-span-4">
                                <dt class="{{ $labelClass }}">Link</dt>
                                <dd class="break-all"><a href="{{ $order->banner->link_url }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline hover:text-accent">{{ $order->banner->link_url }}</a></dd>
                            </div>
                            <div>
                                <dt class="{{ $labelClass }}">Starts</dt>
                                <dd class="font-medium text-brand-900">{{ $order->banner->starts_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $labelClass }}">Ends</dt>
                                <dd class="font-medium text-brand-900">{{ $order->banner->ends_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </section>
                @endif
            </div>

            <aside class="xl:sticky xl:top-6 xl:self-start">
                <form method="POST" action="{{ route('admin.advertise.orders.update', $order->id) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="font-display text-lg font-bold text-brand-900">Fulfilment &amp; status</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Update the order status, link the content you created and set the live dates.</p>
                    </div>

                    <div>
                        <label for="order-status" class="{{ $labelClass }}">Status</label>
                        <select id="order-status" name="status" class="{{ $inputClass }}">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $order->status) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    @if($contentOptions->isNotEmpty())
                        <div>
                            <label for="order-content" class="{{ $labelClass }}">{{ $order->isPromotion() ? 'Content item to promote' : 'Content page (optional)' }}</label>
                            <select id="order-content" name="content_id" class="{{ $inputClass }}">
                                <option value="">— None —</option>
                                @foreach($contentOptions as $item)
                                    <option value="{{ $item->id }}" @selected((string) old('content_id', $order->content_id) === (string) $item->id)>
                                        {{ $item->title }} ({{ $item->slug }}){{ $item->status === 'publish' ? '' : ' · draft' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('content_id')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            @if($order->isPromotion() && $order->contentType())
                                <a href="{{ route('admin.contents.create', $order->contentType()) }}" class="mt-2 inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Create new {{ $order->contentType() }} content</a>
                            @endif
                        </div>
                    @elseif($order->isPromotion())
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                            No content exists yet.
                            <a href="{{ route('admin.contents.create', $order->contentType()) }}" class="font-semibold underline">Create the {{ $order->contentType() }} content</a>
                            first, then link it here and set the status to Active.
                        </div>
                    @endif

                    @if($order->isPromotion() || $order->isBanner())
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="order-starts-at" class="{{ $labelClass }}">Starts at</label>
                                <input id="order-starts-at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $order->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                                @error('starts_at')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="order-ends-at" class="{{ $labelClass }}">Ends at</label>
                                <input id="order-ends-at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $order->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                                @error('ends_at')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <p class="-mt-2 text-xs leading-relaxed text-slate-500">Leave the end date empty to calculate it from the purchased duration when activating. For banner orders, the banner state follows the order status.</p>
                    @endif

                    @if($order->product_key === 'backlink')
                        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
                            <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-700">Suggested link markup</p>
                            <code class="mt-1.5 block break-all rounded-lg bg-white px-3 py-2 font-mono text-[11px] leading-relaxed text-brand-900">&lt;a href="{{ $order->target_url }}" rel="sponsored nofollow noopener"&gt;{{ $order->anchor_text }}&lt;/a&gt;</code>
                        </div>
                    @endif

                    <div>
                        <label for="admin_notes" class="{{ $labelClass }}">Internal notes</label>
                        <textarea id="admin_notes" name="admin_notes" rows="4" class="{{ $inputClass }}">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                        @error('admin_notes')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i> Save order
                    </button>

                    <div class="border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500">
                        <p><strong class="text-brand-800">Workflow:</strong> create or update the content, link it above, set status to <em>Active</em> and save. Promoted content is pulled to the top of its hub with a Sponsored badge while the start and end dates are in range.</p>
                    </div>
                </form>
            </aside>
        </div>
    </div>
@endsection
