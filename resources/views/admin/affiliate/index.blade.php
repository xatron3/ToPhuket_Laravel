@extends('admin.layout')

@section('title', 'Affiliate links')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $cardClass = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6';
        $copyButtonClass = 'inline-flex shrink-0 items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
        $codeClass = 'rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px]';
        $currencies = ['THB' => 'THB (฿)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'AUD' => 'AUD', 'SGD' => 'SGD'];
    @endphp

    <div class="space-y-6">
        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl">
                    <h2 class="font-display text-lg font-bold text-brand-900">CJ Affiliate &times; Booking.com</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        Outbound Booking.com links on hotel and activity pages are wrapped in your CJ click URL with a
                        per-page sub-ID (<code class="{{ $codeClass }}">sid</code>), so every booking is attributed to the exact placement.
                        Add the publisher ID (PID) and Booking.com link ID from a real CJ link, for example
                        <code class="{{ $codeClass }}">https://www.jdoqocy.com/click-&lt;PID&gt;-&lt;LINK_ID&gt;</code>.
                    </p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-ui text-[11px] font-semibold {{ $enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        <i class="fa-solid {{ $enabled ? 'fa-circle-check' : 'fa-triangle-exclamation' }}" aria-hidden="true"></i>
                        {{ $enabled ? 'Affiliate links are live' : 'Affiliate links are off' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-ui text-[11px] font-semibold {{ $apiConfigured ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        <i class="fa-solid {{ $apiConfigured ? 'fa-plug-circle-check' : 'fa-plug' }}" aria-hidden="true"></i>
                        {{ $apiConfigured ? 'CJ product API configured' : 'CJ product API not configured' }}
                    </span>
                    @if(! $apiConfigured && $apiMissing !== [])
                        <span class="max-w-[240px] text-[11px] leading-snug text-slate-500">Missing: {{ implode(', ', $apiMissing) }}</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="{{ $cardClass }}">
            <h2 class="font-display text-lg font-bold text-brand-900">Affiliate settings</h2>
            <p class="mt-1 text-sm text-slate-500">Stored in <code class="{{ $codeClass }}">site_settings</code> under <code class="{{ $codeClass }}">affiliate.*</code>. Empty values fall back to <code class="{{ $codeClass }}">config/affiliate.php</code> / <code class="{{ $codeClass }}">.env</code>.</p>

            <div class="mt-4 rounded-2xl border border-brand-200 bg-brand-50/60 p-4 sm:p-5">
                <h3 class="font-card text-base font-semibold text-brand-900">Quick connect: paste a CJ tracking link</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">
                    In CJ's deep link builder: select <strong>Booking.com</strong> as the advertiser, select your <strong>ToPhuket.com</strong> property,
                    enter any Booking.com URL (e.g. <code class="{{ $codeClass }}">https://www.booking.com/</code>), leave SID empty and click <strong>Copy Link</strong>.
                    Paste that Tracking Link here &mdash; the publisher ID, link ID, click domain and exact link template are extracted automatically and wrapping is enabled.
                </p>
                <form method="POST" action="{{ route('admin.affiliate.import') }}" class="mt-3 flex flex-col gap-2 lg:flex-row">
                    @csrf
                    <textarea name="tracking_link" rows="2" placeholder="https://www.anrdoezrs.net/click-101942057-...?url=...&amp;sid=" class="{{ $inputClass }} font-mono text-xs">{{ old('tracking_link') }}</textarea>
                    <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-brand-900 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                        <i class="fa-solid fa-download text-xs" aria-hidden="true"></i> Extract &amp; enable
                    </button>
                </form>
                @if($linkTemplate)
                    <p class="mt-2 break-all text-xs text-slate-500">Active link template: <code class="{{ $codeClass }}">{{ $linkTemplate }}</code></p>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.affiliate.settings.update') }}" class="mt-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="enabled" value="0">
                <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled'])) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>Enable affiliate link wrapping
                        <span class="mt-0.5 block text-xs font-normal text-slate-500">When off, Booking.com URLs are linked without tracking.</span>
                    </span>
                </label>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <div>
                        <label for="affiliate-publisher-id" class="{{ $labelClass }}">CJ publisher ID (PID)</label>
                        <input id="affiliate-publisher-id" name="publisher_id" type="text" value="{{ old('publisher_id', $settings['publisher_id']) }}" placeholder="e.g. 101899632" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="affiliate-booking-link-id" class="{{ $labelClass }}">Booking.com link ID</label>
                        <input id="affiliate-booking-link-id" name="booking_link_id" type="text" value="{{ old('booking_link_id', $settings['booking_link_id']) }}" placeholder="e.g. 11891539" class="{{ $inputClass }}">
                        <p class="mt-1 text-xs text-slate-500">Second number in a <code class="{{ $codeClass }}">/click-&lt;PID&gt;-&lt;LINK_ID&gt;</code> link (not the advertiser ID).</p>
                    </div>
                    <div>
                        <label for="affiliate-click-domain" class="{{ $labelClass }}">CJ click domain</label>
                        <input id="affiliate-click-domain" name="click_domain" type="text" value="{{ old('click_domain', $settings['click_domain']) }}" placeholder="www.anrdoezrs.net" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="affiliate-sid-prefix" class="{{ $labelClass }}">Sub-ID (sid) prefix</label>
                        <input id="affiliate-sid-prefix" name="sid_prefix" type="text" value="{{ old('sid_prefix', $settings['sid_prefix']) }}" placeholder="tophuket" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="affiliate-booking-aid" class="{{ $labelClass }}">Booking.com aid (optional)</label>
                        <input id="affiliate-booking-aid" name="booking_aid" type="text" value="{{ old('booking_aid', $settings['booking_aid']) }}" placeholder="Appended to the destination URL" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="affiliate-company-id" class="{{ $labelClass }}">CJ company ID (cid)</label>
                        <input id="affiliate-company-id" name="company_id" type="text" value="{{ old('company_id', $settings['company_id']) }}" placeholder="e.g. 8138497" class="{{ $inputClass }}">
                        <p class="mt-1 text-xs text-slate-500">Account-level ID for the Product Feed API (shown in CJ Account Manager under company/account details). Different from the property PID.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="affiliate-access-token" class="{{ $labelClass }}">CJ Personal Access Token</label>
                        <input id="affiliate-access-token" name="access_token" type="password" value="" autocomplete="off" placeholder="{{ $hasAccessToken ? 'Stored - leave blank to keep the current token' : 'Paste your token from developers.cj.com' }}" class="{{ $inputClass }}">
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Needed for the CJ product feed search. Create it at developers.cj.com &rarr; Personal Access Tokens. Prefer <code class="rounded bg-slate-100 px-1 font-mono text-[10px]">CJ_PERSONAL_ACCESS_TOKEN</code> in .env for production.</p>
                        @if($hasAccessToken)
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="clear_access_token" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                Remove the stored token
                            </label>
                        @endif
                    </div>
                </div>

                @include('admin.partials.save-bar', [
                    'saveLabel' => 'Save affiliate settings',
                    'viewUrl' => url('/'),
                    'viewLabel' => 'View site',
                ])
            </form>
            <form method="POST" action="{{ route('admin.affiliate.test') }}" class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                    <i class="fa-solid fa-plug-circle-check text-xs" aria-hidden="true"></i> Test CJ API connection
                </button>
                <span class="text-xs text-slate-500">Uses the saved token and company ID to list travel product feeds.</span>
            </form>
        </section>

        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Link builder</h2>
                    <p class="mt-1 text-sm text-slate-500">Paste any Booking.com hotel or attraction URL, or generate a pre-filled Booking.com search link. The sub-ID shows up in CJ reports and Booking.com labels.</p>
                </div>
                @unless($enabled)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 font-ui text-[11px] font-semibold text-amber-700"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Links stay untracked until CJ IDs are saved</span>
                @endunless
            </div>

            @if($linkError)
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $linkError }}</div>
            @endif

            @if($link)
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Generated link</p>
                    <div class="mt-2 flex flex-col gap-2 lg:flex-row">
                        <input type="text" readonly value="{{ $link }}" class="w-full rounded-xl border border-emerald-200 bg-white px-3.5 py-2.5 font-mono text-xs text-slate-700 outline-none">
                        <div class="flex shrink-0 gap-2">
                            <button type="button" data-copy="{{ $link }}" class="{{ $copyButtonClass }}">Copy link</button>
                            <a href="{{ $link }}" target="_blank" rel="noopener nofollow" class="{{ $copyButtonClass }}">Open</a>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-emerald-800/80">{{ $enabled ? 'Wrapped with your CJ click URL and sub-ID.' : 'Affiliate wrapping is off, so this is the plain destination URL.' }}</p>
                </div>
            @endif

            <div class="mt-5 grid gap-6 xl:grid-cols-2">
                <form method="GET" action="{{ route('admin.affiliate.index') }}" class="rounded-2xl border border-slate-200 p-4 sm:p-5">
                    <input type="hidden" name="action" value="link">
                    <h3 class="font-card text-base font-semibold text-brand-900">Wrap a Booking.com URL</h3>
                    <div class="mt-3 space-y-4">
                        <div>
                            <label for="builder-url" class="{{ $labelClass }}">Booking.com URL</label>
                            <input id="builder-url" name="url" type="url" value="{{ $linkInput['url'] }}" placeholder="https://www.booking.com/hotel/th/..." class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-url-sid" class="{{ $labelClass }}">Placement / sub-ID</label>
                            <input id="builder-url-sid" name="sid" type="text" value="{{ $linkInput['sid'] }}" placeholder="e.g. guide-kata-beach or hotel-kata-beach-resort" class="{{ $inputClass }}">
                        </div>
                    </div>
                    <button type="submit" class="mt-4 inline-flex items-center gap-2 rounded-full bg-brand-900 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700"><i class="fa-solid fa-link text-xs" aria-hidden="true"></i> Generate tracked link</button>
                </form>
                <form method="GET" action="{{ route('admin.affiliate.index') }}" class="rounded-2xl border border-slate-200 p-4 sm:p-5">
                    <input type="hidden" name="action" value="search_link">
                    <h3 class="font-card text-base font-semibold text-brand-900">Booking.com search link</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="builder-search-query" class="{{ $labelClass }}">Destination / hotel name</label>
                            <input id="builder-search-query" name="search_query" type="text" value="{{ $linkInput['search_query'] }}" placeholder="e.g. Kata Beach" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-checkin" class="{{ $labelClass }}">Check-in</label>
                            <input id="builder-checkin" name="checkin" type="date" value="{{ $linkInput['checkin'] }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-checkout" class="{{ $labelClass }}">Check-out</label>
                            <input id="builder-checkout" name="checkout" type="date" value="{{ $linkInput['checkout'] }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-adults" class="{{ $labelClass }}">Adults</label>
                            <input id="builder-adults" name="adults" type="number" min="1" value="{{ $linkInput['adults'] }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-children" class="{{ $labelClass }}">Children</label>
                            <input id="builder-children" name="children" type="number" min="0" value="{{ $linkInput['children'] }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-rooms" class="{{ $labelClass }}">Rooms</label>
                            <input id="builder-rooms" name="rooms" type="number" min="1" value="{{ $linkInput['rooms'] }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="builder-currency" class="{{ $labelClass }}">Currency</label>
                            <select id="builder-currency" name="currency" class="{{ $inputClass }}">
                                <option value="">Default</option>
                                @foreach($currencies as $currencyCode => $currencyLabel)
                                    <option value="{{ $currencyCode }}" @selected($linkInput['currency'] === $currencyCode)>{{ $currencyLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="builder-search-sid" class="{{ $labelClass }}">Placement / sub-ID</label>
                            <input id="builder-search-sid" name="sid" type="text" value="{{ $linkInput['sid'] }}" placeholder="e.g. hotels-overview" class="{{ $inputClass }}">
                        </div>
                    </div>
                    <button type="submit" class="mt-4 inline-flex items-center gap-2 rounded-full bg-brand-900 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700"><i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Generate search link</button>
                </form>
            </div>
        </section>

        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">CJ travel product search</h2>
                    <p class="mt-1 max-w-3xl text-sm text-slate-500">
                        Search Booking.com hotels and activities in your CJ product feed (GraphQL <code class="{{ $codeClass }}">travelExperienceProducts</code>).
                        Every result includes a ready tracked click URL with your PID. Results are cached for a few minutes to stay within CJ's rate limits.
                    </p>
                </div>
            </div>

            @unless($apiConfigured)
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                    <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                    The product feed search needs a CJ Personal Access Token, your CJ company ID (cid) and your publisher ID (PID).
                    @if($apiMissing !== [])
                        Still missing: <strong>{{ implode(', ', $apiMissing) }}</strong>.
                    @endif
                </div>
            @endunless

            <form method="GET" action="{{ route('admin.affiliate.index') }}" class="mt-4 rounded-2xl border border-slate-200 p-4 sm:p-5">
                <input type="hidden" name="catalog" value="1">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2">
                        <label for="catalog-q" class="{{ $labelClass }}">Keywords</label>
                        <input id="catalog-q" name="q" type="search" value="{{ $filters['keywords'] }}" placeholder="e.g. Kata Beach resort" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="catalog-type" class="{{ $labelClass }}">Type</label>
                        <select id="catalog-type" name="type" class="{{ $inputClass }}">
                            <option value="all" @selected($filters['type'] === 'all')>All travel products</option>
                            <option value="hotel" @selected($filters['type'] === 'hotel')>Hotels &amp; stays</option>
                            <option value="activity" @selected($filters['type'] === 'activity')>Activities &amp; attractions</option>
                        </select>
                    </div>
                    <div>
                        <label for="catalog-currency" class="{{ $labelClass }}">Currency</label>
                        <select id="catalog-currency" name="currency" class="{{ $inputClass }}">
                            @foreach($currencies as $currencyCode => $currencyLabel)
                                <option value="{{ $currencyCode }}" @selected($filters['currency'] === $currencyCode)>{{ $currencyLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="catalog-joined" class="{{ $labelClass }}">Relationship</label>
                        <input type="hidden" name="joined" value="0">
                        <label class="flex h-[46px] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700">
                            <input id="catalog-joined" type="checkbox" name="joined" value="1" @checked($filters['joined_only']) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Joined advertisers only
                        </label>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-semibold text-white transition hover:bg-accent-dark"><i class="fa-solid fa-magnifying-glass-dollar text-xs" aria-hidden="true"></i> Search CJ catalog</button>
                    <span class="text-xs text-slate-500">Filtered to serviceable area TH (Thailand).</span>
                </div>
            </form>

            @if($catalogError)
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> {{ $catalogError }}</div>
            @endif

            @if($catalog)
                <div class="mt-5 flex flex-wrap items-center justify-between gap-2">
                    <p class="font-ui text-sm text-slate-500">Showing <strong class="text-brand-900">{{ $catalog['returned'] }}</strong> of {{ $catalog['total'] }} matching products</p>
                </div>

                @if($catalog['items'] === [])
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        <p>No travel products matched those filters. Try a broader keyword.</p>
                        @if($filters['joined_only'])
                            <p class="mx-auto mt-2 max-w-xl text-xs text-slate-400">Some CJ programmes (for example Booking.com APAC) do not publish a product feed, so joined-only searches can be empty. Use the Link builder above to wrap Booking.com URLs instead.</p>
                        @endif
                    </div>
                @else
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        @foreach($catalog['items'] as $item)
                            <article class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                @if($item['image'])
                                    <img src="{{ $item['image'] }}" alt="" loading="lazy" class="hidden h-24 w-32 shrink-0 rounded-xl object-cover sm:block">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($item['type'] !== '')
                                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-700">{{ $item['type'] }}</span>
                                        @endif
                                        <span class="font-ui text-[11px] font-medium text-slate-500">{{ $item['advertiser'] }}</span>
                                    </div>
                                    <h3 class="mt-1 font-card text-[15px] font-semibold leading-snug text-brand-900">{{ $item['title'] }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ collect([$item['city'], $item['country']])->filter()->implode(', ') }}
                                        @if($item['stars'] !== '') &middot; {{ $item['stars'] }}&#9733; @endif
                                        @if($item['price'] !== '') &middot; {{ $item['price'] }} {{ $item['price_currency'] }}
                                            @if($item['sale_price'] !== '') (sale {{ $item['sale_price'] }}) @endif
                                        @endif
                                    </p>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @if($item['free_cancellation'])<span class="rounded-full bg-emerald-50 px-2 py-0.5 font-ui text-[10px] font-medium text-emerald-700">Free cancellation</span>@endif
                                        @if($item['free_breakfast'])<span class="rounded-full bg-emerald-50 px-2 py-0.5 font-ui text-[10px] font-medium text-emerald-700">Free breakfast</span>@endif
                                        @if($item['duration'] !== '')<span class="rounded-full bg-slate-100 px-2 py-0.5 font-ui text-[10px] font-medium text-slate-600">{{ $item['duration'] }}</span>@endif
                                    </div>
                                    @if($item['click_url'] !== '')
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <button type="button" data-copy="{{ $item['click_url'] }}" class="{{ $copyButtonClass }}"><i class="fa-solid fa-copy text-[11px]" aria-hidden="true"></i> Copy tracked link</button>
                                            <a href="{{ $item['click_url'] }}" target="_blank" rel="noopener nofollow" class="{{ $copyButtonClass }}">Open</a>
                                            @if($item['link'] !== '')
                                                <a href="{{ $item['link'] }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-1 px-2 py-2 font-ui text-xs font-semibold text-slate-500 transition hover:text-brand-700">Landing page</a>
                                            @endif
                                        </div>
                                    @else
                                        <p class="mt-3 font-ui text-[11px] font-medium text-amber-600">No tracked click URL returned for this product.</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
