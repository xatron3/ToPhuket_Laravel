@php
    $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 font-sans text-sm text-slate-800 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    $labelClass = 'mb-2 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    $paceIcons = ['relaxed' => 'fa-couch', 'balanced' => 'fa-scale-balanced', 'packed' => 'fa-bolt'];
@endphp

<form method="GET" action="{{ route('planner.index') }}#planner-results" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-lift sm:p-7" data-no-print>
    <input type="hidden" name="plan" value="1">

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Tell us about your trip</p>
            <h2 class="mt-1 font-display text-xl font-bold text-brand-900 sm:text-2xl">Your Phuket trip, in 30 seconds</h2>
        </div>
        <a href="{{ route('planner.index') }}" class="font-ui text-xs font-semibold text-slate-500 transition hover:text-brand-700">Reset answers</a>
    </div>

    <div class="mt-6 space-y-7">
        {{-- When & how long --}}
        <fieldset>
            <legend class="mb-3 font-display text-base font-bold text-brand-900">1. When are you travelling?</legend>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="planner-start" class="{{ $labelClass }}">Arrival date <span class="font-normal normal-case tracking-normal text-slate-400">(optional)</span></label>
                    <input id="planner-start" type="date" name="start_date" value="{{ $preferences['start_date'] ?? '' }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="planner-end" class="{{ $labelClass }}">Departure date <span class="font-normal normal-case tracking-normal text-slate-400">(optional)</span></label>
                    <input id="planner-end" type="date" name="end_date" value="{{ $preferences['end_date'] ?? '' }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="planner-days" class="{{ $labelClass }}">Trip length</label>
                    <select id="planner-days" name="days" class="{{ $inputClass }}">
                        @for($days = (int) config('trips.days.min', 1); $days <= (int) config('trips.days.max', 14); $days++)
                            <option value="{{ $days }}" @selected((int) ($preferences['days'] ?? 4) === $days)>{{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">Add dates and we'll lay the plan out on a calendar day by day. No dates yet? Just pick your trip length.</p>
        </fieldset>

        {{-- Party --}}
        <fieldset>
            <legend class="mb-3 font-display text-base font-bold text-brand-900">2. Who is coming?</legend>
            <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                @foreach(config('trips.party') as $key => $option)
                    <label class="cursor-pointer">
                        <input type="radio" name="party" value="{{ $key }}" class="peer sr-only" @checked(($preferences['party'] ?? 'couple') === $key)>
                        <span class="flex h-full flex-col gap-1.5 rounded-2xl border border-slate-200 bg-white p-3.5 transition hover:border-brand-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-600/20 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15">
                            <span class="flex items-center gap-2 font-card text-sm font-semibold text-brand-900"><i class="fa-solid {{ $option['icon'] }} text-brand-600" aria-hidden="true"></i> {{ $option['label'] }}</span>
                            <span class="text-xs leading-snug text-slate-500">{{ $option['hint'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Pace --}}
        <fieldset>
            <legend class="mb-3 font-display text-base font-bold text-brand-900">3. What's your travel style?</legend>
            <div class="grid gap-2.5 sm:grid-cols-3">
                @foreach(config('trips.pace') as $key => $option)
                    <label class="cursor-pointer">
                        <input type="radio" name="pace" value="{{ $key }}" class="peer sr-only" @checked(($preferences['pace'] ?? 'balanced') === $key)>
                        <span class="flex h-full flex-col gap-1.5 rounded-2xl border border-slate-200 bg-white p-3.5 transition hover:border-brand-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-600/20 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15">
                            <span class="flex items-center gap-2 font-card text-sm font-semibold text-brand-900"><i class="fa-solid {{ $paceIcons[$key] ?? 'fa-shoe-prints' }} text-brand-600" aria-hidden="true"></i> {{ $option['label'] }}</span>
                            <span class="text-xs leading-snug text-slate-500">{{ $option['hint'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Interests --}}
        <fieldset>
            <legend class="mb-1 font-display text-base font-bold text-brand-900">4. What do you love doing?</legend>
            <p class="mb-3 text-xs text-slate-500">Pick as many as you like — we'll balance the days between them.</p>
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                @foreach(config('trips.interests') as $key => $option)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="interests[]" value="{{ $key }}" class="peer sr-only" @checked(in_array($key, $preferences['interests'] ?? [], true))>
                        <span class="flex h-full items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2.5 font-ui text-[13px] font-semibold text-slate-600 transition hover:border-brand-300 peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15">
                            <i class="fa-solid {{ $option['icon'] }} text-[13px]" aria-hidden="true"></i> {{ $option['label'] }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Budget & base --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <fieldset>
                <legend class="mb-3 font-display text-base font-bold text-brand-900">5. What's your budget?</legend>
                <div class="grid gap-2.5 sm:grid-cols-3">
                    @foreach(config('trips.budget') as $key => $option)
                        <label class="cursor-pointer">
                            <input type="radio" name="budget" value="{{ $key }}" class="peer sr-only" @checked(($preferences['budget'] ?? 'mid') === $key)>
                            <span class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-3 transition hover:border-brand-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-600/20 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15">
                                <span class="flex items-center gap-1.5 font-card text-sm font-semibold text-brand-900"><i class="fa-solid {{ $option['icon'] }} text-brand-600" aria-hidden="true"></i> {{ $option['label'] }}</span>
                                <span class="mt-1 block text-xs leading-snug text-slate-500">{{ $option['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="mb-3 font-display text-base font-bold text-brand-900">6. Got a favourite area?</legend>
                <label for="planner-base" class="sr-only">Base area</label>
                <select id="planner-base" name="base_city" class="{{ $inputClass }}">
                    <option value="">Let us pick the best area for you</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->slug }}" @selected(($preferences['base_city'] ?? null) === $city->slug)>{{ $city->title }}</option>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-slate-500">We'll centre your days around this area and suggest the best places to stay nearby. Not sure? Leave it to us — we match the base to your interests.</p>
            </fieldset>
        </div>

        {{-- Hotel --}}
        <fieldset>
            <legend class="mb-3 font-display text-base font-bold text-brand-900">7. Already booked a hotel? <span class="font-sans text-sm font-normal text-slate-400">(optional)</span></legend>
            <label for="planner-hotel" class="sr-only">Hotel</label>
            <select id="planner-hotel" name="hotel" class="{{ $inputClass }}">
                <option value="">Not yet — suggest a hotel for every day</option>
                @foreach($hotelsByArea ?? [] as $area => $areaHotels)
                    <optgroup label="{{ $area }}">
                        @foreach($areaHotels as $hotel)
                            <option value="{{ $hotel->slug }}" @selected(($preferences['hotel'] ?? null) === $hotel->slug)>{{ $hotel->title }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <p class="mt-2 text-xs text-slate-500">Already have a booking? Pick it and we'll build your days around that hotel and skip hotel suggestions. Leave this empty and we'll add a hotel idea to every day of your plan.</p>
        </fieldset>

        <div class="flex flex-col items-stretch gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-2 text-xs text-slate-500">
                <i class="fa-solid fa-shield-halved text-brand-500" aria-hidden="true"></i>
                Free to try · no sign-up needed to preview your plan
            </p>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-8 py-3.5 font-card text-base font-medium text-white shadow-card transition hover:-translate-y-0.5 hover:bg-accent-dark">
                <i class="fa-solid fa-wand-magic-sparkles text-sm" aria-hidden="true"></i>
                {{ ($plan ?? null) ? 'Rebuild my trip plan' : 'Build my trip plan' }}
            </button>
        </div>
    </div>
</form>
