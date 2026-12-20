@php
    $prefs = $plan['preferences'];
    $baseCity = $plan['base_city'];
    $start = $prefs['start_date'] ? \Carbon\Carbon::parse($prefs['start_date']) : null;
    $end = $prefs['end_date'] ? \Carbon\Carbon::parse($prefs['end_date']) : null;
    $dateLabel = $start ? $start->format('j M Y').($end ? ' – '.$end->format('j M Y') : '') : 'Flexible dates';
    $party = config('trips.party.'.$prefs['party'], []);
    $pace = config('trips.pace.'.$prefs['pace'], []);
    $budgetStyle = config('trips.budget.'.$prefs['budget'], []);
    $interestLabels = array_map(static fn ($key) => config('trips.interests.'.$key.'.label', ucfirst((string) $key)), $prefs['interests']);
    $summary = $plan['summary'];
@endphp

<div id="planner-results" class="scroll-mt-24 space-y-8">
    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-card sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Your personalised trip plan</p>
                <h2 class="mt-1 font-display text-2xl font-bold leading-tight text-brand-900 sm:text-3xl">Your {{ $prefs['days'] }}-day Phuket plan</h2>
                <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-slate-600">A hand-balanced mix of beaches, activities, restaurants and a hotel idea for every day — matched to your travel style. Open any stop for the full local guide, then save the plan to customise everything.</p>
            </div>
            <button type="button" data-print class="no-print inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">
                <i class="fa-solid fa-print text-[11px]" aria-hidden="true"></i> Print plan
            </button>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid fa-calendar-days text-[11px]" aria-hidden="true"></i> {{ $dateLabel }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid {{ $party['icon'] ?? 'fa-user' }} text-[11px]" aria-hidden="true"></i> {{ $party['label'] ?? ucfirst($prefs['party']) }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid fa-shoe-prints text-[11px]" aria-hidden="true"></i> {{ $pace['label'] ?? ucfirst($prefs['pace']) }} pace</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid {{ $budgetStyle['icon'] ?? 'fa-wallet' }} text-[11px]" aria-hidden="true"></i> {{ $budgetStyle['label'] ?? ucfirst($prefs['budget']) }}</span>
            @foreach($interestLabels as $label)
                <span class="rounded-full bg-sand/30 px-3 py-1 font-ui text-xs font-semibold text-brand-800">{{ $label }}</span>
            @endforeach
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach([
                ['value' => $summary['days'], 'label' => 'Days planned', 'icon' => 'fa-calendar-day'],
                ['value' => $summary['stops'], 'label' => 'Stops in total', 'icon' => 'fa-location-dot'],
                ['value' => $summary['restaurants'], 'label' => 'Restaurants', 'icon' => 'fa-utensils'],
                ['value' => $summary['beaches'] + $summary['activities'], 'label' => 'Beach & activity picks', 'icon' => 'fa-umbrella-beach'],
            ] as $stat)
                <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-inset ring-slate-200/70">
                    <i class="fa-solid {{ $stat['icon'] }} text-xs text-brand-500" aria-hidden="true"></i>
                    <p class="mt-2 font-display text-2xl font-bold leading-none text-brand-900">{{ $stat['value'] }}</p>
                    <p class="mt-1 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    @if($baseCity)
        @php $hotels = $plan['recommendations']['hotels'] ?? collect(); @endphp
        <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <div class="rounded-3xl border border-brand-200 bg-brand-50/70 p-5 sm:p-7">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Where to base yourself</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">{{ $baseCity->title }}</h2>
                <p class="mt-1.5 inline-flex items-center gap-1.5 text-sm font-medium text-brand-700">
                    <i class="fa-solid fa-wand-magic-sparkles text-[11px]" aria-hidden="true"></i> {{ $plan['base_city_reason'] }}
                </p>
                <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ \App\Support\Html::plainText($baseCity->metaString('city_overview'), 220) }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @if($baseCity->metaString('city_atmosphere'))
                        <span class="rounded-full bg-white px-3 py-1 font-ui text-xs font-semibold text-brand-700">{{ $baseCity->metaString('city_atmosphere') }} vibe</span>
                    @endif
                    @foreach(array_slice($baseCity->bestFor(), 0, 4) as $tag)
                        <span class="rounded-full bg-white px-3 py-1 font-ui text-xs font-semibold text-brand-700">{{ $tag }}</span>
                    @endforeach
                </div>
                <a href="{{ $baseCity->urlPath() }}" class="mt-5 inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                    Full {{ $baseCity->title }} guide <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-card sm:p-7">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Where to stay</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">{{ ! empty($plan['hotel']) ? 'Your hotel for this trip' : 'Stays that fit your trip' }}</h2>
                    </div>
                    <a href="/hotels-phuket/?area={{ $baseCity->id }}#hotels-browse" class="shrink-0 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">All hotels</a>
                </div>

                @if(! empty($plan['hotel']))
                    @php $chosenHotel = $plan['hotel']; @endphp
                    <div class="mt-4 flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50/60 p-3.5">
                        @if($chosenHotel['image'] ?? null)
                            <img src="{{ $chosenHotel['image'] }}" alt="" width="64" height="64" loading="lazy" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="inline-flex items-center gap-1.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-600"><i class="fa-solid fa-bed text-[10px]" aria-hidden="true"></i> You're staying here</p>
                            <a href="{{ $chosenHotel['url'] }}" class="mt-0.5 block font-card text-sm font-semibold text-brand-900 transition hover:text-accent">{{ $chosenHotel['title'] }}</a>
                            <p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $chosenHotel['reason'] }}</p>
                        </div>
                        <a href="{{ $chosenHotel['url'] }}" class="shrink-0 font-ui text-[11px] font-semibold text-brand-600 transition hover:text-accent">View</a>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-slate-500">We've built your days around this hotel, so you won't see daily hotel suggestions.</p>
                @else
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">No booking yet? We've added a hotel idea to every day of your plan below.</p>
                @endif

                @if($hotels->isNotEmpty())
                    <p class="mt-4 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ ! empty($plan['hotel']) ? 'Other stays you might like' : 'Top stays near your base' }}</p>
                    <ul class="mt-2 divide-y divide-slate-100">
                        @foreach($hotels as $hotel)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                @if($hotel['image'] ?? null)
                                    <img src="{{ $hotel['image'] }}" alt="" width="56" height="56" loading="lazy" class="h-14 w-14 shrink-0 rounded-xl object-cover">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <a href="{{ $hotel['url'] }}" class="font-card text-sm font-semibold text-brand-900 transition hover:text-accent">{{ $hotel['title'] }}</a>
                                    <p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $hotel['reason'] }}</p>
                                </div>
                                <a href="{{ $hotel['url'] }}" class="shrink-0 font-ui text-[11px] font-semibold text-brand-600 transition hover:text-accent">View</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Day by day</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Your trip plan</h2>
            </div>
            <p class="font-ui text-xs text-slate-500">Open any stop for tips, maps and reviews.</p>
        </div>
        @include('planner.partials.days', ['days' => $plan['days']])
    </section>

    @if($plan['guides']->isNotEmpty())
        <section>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Read before you go</p>
                    <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Guides for your trip</h2>
                </div>
                <a href="/blog/" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">All guides</a>
            </div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($plan['guides'] as $guide)
                    @include('partials.cards.blog', ['item' => $guide])
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="mb-4">
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Swap or add stops</p>
            <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">More places you'll love</h2>
            <p class="mt-1 text-[15px] text-slate-500">Save the trip and you can add any of these to a specific day and time.</p>
        </div>
        @include('planner.partials.recommendations', ['recommendations' => $plan['recommendations']])
    </section>

    @if(! empty($plan['tips']))
        <section>
            <div class="mb-4">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Travel smarter</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Good to know for your trip</h2>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach($plan['tips'] as $tip)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <i class="fa-solid {{ $tip['icon'] }} text-sm" aria-hidden="true"></i>
                        </span>
                        <h3 class="mt-3 font-card text-base font-semibold text-brand-900">{{ $tip['title'] }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $tip['text'] }}</p>
                        <a href="{{ $tip['url'] }}" class="mt-3 inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">
                            {{ $tip['link'] }} <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section id="save-trip" class="no-print relative overflow-hidden rounded-3xl bg-brand-900 p-6 text-white shadow-lift sm:p-8">
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        @auth
            <div class="relative grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,420px)] lg:items-center">
                <div>
                    <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-sand">Save &amp; customise</p>
                    <h2 class="mt-1.5 font-display text-2xl font-bold text-white sm:text-3xl">Love this plan? Make it yours.</h2>
                    <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-brand-50/90">Save this trip plan to your free account to swap out stops, add more places from your favourites and share a private link with your travel crew.</p>
                    <ul class="mt-4 space-y-2 text-sm text-brand-50/90">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Edit every day and time slot</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Add places from your saved favourites</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand" aria-hidden="true"></i> Share or print the final trip plan</li>
                    </ul>
                </div>
                <form method="POST" action="{{ route('planner.save') }}" class="rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                    @csrf
                    @foreach(['days' => $prefs['days'], 'start_date' => $prefs['start_date'], 'end_date' => $prefs['end_date'], 'party' => $prefs['party'], 'pace' => $prefs['pace'], 'budget' => $prefs['budget'], 'base_city' => $prefs['base_city'], 'hotel' => $prefs['hotel'] ?? null] as $name => $value)
                        @if($value !== null && $value !== '')
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    @foreach($prefs['interests'] as $interest)
                        <input type="hidden" name="interests[]" value="{{ $interest }}">
                    @endforeach
                    <label for="planner-title" class="block font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-50/80">Trip name <span class="font-normal normal-case tracking-normal">(optional)</span></label>
                    <input id="planner-title" type="text" name="title" maxlength="150" placeholder="e.g. Phuket with friends · January" class="mt-2 w-full rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white outline-none transition placeholder:text-white/50 focus:border-sand focus:ring-4 focus:ring-sand/20">
                    <button type="submit" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-bookmark text-sm" aria-hidden="true"></i> Save this trip
                    </button>
                    <p class="mt-2 text-center text-xs text-brand-50/70">Saved to your account · editable any time</p>
                </form>
            </div>
        @else
            <div class="relative mx-auto max-w-3xl text-center">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-sand">Free account</p>
                <h2 class="mt-1.5 font-display text-2xl font-bold text-white sm:text-3xl">Love this plan? Save it for free.</h2>
                <p class="mx-auto mt-2 max-w-xl text-[15px] leading-relaxed text-brand-50/90">Create a free account to save this trip plan, customise every stop and share a private link with your travel crew — or sign back in to keep planning.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('account.register', ['redirect' => request()->getRequestUri()]) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">
                        Create a free account <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('account.login', ['redirect' => request()->getRequestUri()]) }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/30 bg-white/10 px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-white/20">
                        Sign in
                    </a>
                </div>
                <p class="mt-3 text-xs text-brand-50/60">No spam. Your answers stay private and can be changed at any time.</p>
            </div>
        @endauth
    </section>
</div>
