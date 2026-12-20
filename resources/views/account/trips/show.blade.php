@extends('account.layout')

@section('account-title', $trip->title)
@section('account-subtitle', 'Customise every day, add more places and share your plan.')

@section('account-content')
    @php
        $start = $trip->start_date;
        $end = $trip->end_date;
        $dateLabel = $start ? $start->format('j M Y').($end ? ' – '.$end->format('j M Y') : '') : 'Flexible dates';
        $party = config('trips.party.'.$trip->party, []);
        $pace = config('trips.pace.'.$trip->pace, []);
        $budgetStyle = config('trips.budget.'.$trip->budget, []);
        $slotOptions = $slotOptions ?? (array) config('trips.slots', []);
    @endphp

    <section class="no-print rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid fa-calendar-days text-[11px]" aria-hidden="true"></i> {{ $dateLabel }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid {{ $party['icon'] ?? 'fa-user' }} text-[11px]" aria-hidden="true"></i> {{ $party['label'] ?? $trip->partyLabel() }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid fa-shoe-prints text-[11px]" aria-hidden="true"></i> {{ $pace['label'] ?? $trip->paceLabel() }} pace</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-xs font-semibold text-brand-700"><i class="fa-solid {{ $budgetStyle['icon'] ?? 'fa-wallet' }} text-[11px]" aria-hidden="true"></i> {{ $budgetStyle['label'] ?? $trip->budgetLabel() }}</span>
                @foreach($trip->interestLabels() as $label)
                    <span class="rounded-full bg-sand/30 px-3 py-1 font-ui text-xs font-semibold text-brand-800">{{ $label }}</span>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-print class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">
                    <i class="fa-solid fa-print text-[11px]" aria-hidden="true"></i> Print
                </button>
                <a href="{{ $trip->sharePath() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-4 py-2 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i> Open share page
                </a>
            </div>
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('account.trips.update', $trip->id) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                @method('PUT')
                <div class="min-w-[200px] flex-1">
                    <label for="trip-title" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Trip name</label>
                    <input id="trip-title" type="text" name="title" required maxlength="150" value="{{ old('title', $trip->title) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-800 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </div>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2.5 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                    <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Rename
                </button>
            </form>

            <div>
                <label for="trip-share-link" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Private share link</label>
                <div class="flex gap-2">
                    <input id="trip-share-link" type="text" readonly value="{{ $trip->shareUrl() }}" class="w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-xs text-slate-600">
                    <button type="button" data-copy="{{ $trip->shareUrl() }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2.5 font-ui text-xs font-semibold text-white transition hover:bg-brand-700">
                        <i class="fa-solid fa-copy text-[11px]" aria-hidden="true"></i> Copy
                    </button>
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">Anyone with this link can view your trip plan (read-only).</p>
            </div>
        </div>
    </section>

    <div class="mt-8">
        @include('planner.partials.days', ['days' => $days, 'trip' => $trip])
    </div>

    <section class="no-print mt-10">
        <div class="mb-4">
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Make it yours</p>
            <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Add more places</h2>
            <p class="mt-1 text-[15px] text-slate-500">Recommendations based on your trip answers. Pick a category, then add a stop to any day and time slot.</p>
        </div>

        @php
            $sections = [
                'restaurants' => ['Restaurants', 'fa-utensils', 'evening'],
                'activities' => ['Activities', 'fa-compass', 'morning'],
                'beaches' => ['Beaches', 'fa-umbrella-beach', 'morning'],
                'clubs' => ['Nightlife & bars', 'fa-martini-glass-citrus', 'night'],
            ];
        @endphp

        <div class="space-y-3">
            @foreach($sections as $key => [$heading, $icon, $defaultSlot])
                @php $items = $recommendations[$key] ?? collect(); @endphp
                @if($items->isNotEmpty())
                    <details class="rounded-2xl border border-slate-200 bg-white shadow-card" @if($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4">
                            <span class="flex items-center gap-2.5 font-display text-base font-bold text-brand-900">
                                <i class="fa-solid {{ $icon }} text-brand-600" aria-hidden="true"></i> {{ $heading }}
                            </span>
                            <span class="flex items-center gap-2 font-ui text-xs text-slate-500">{{ $items->count() }} suggestions <i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i></span>
                        </summary>
                        <div class="border-t border-slate-100 p-4 sm:p-5">
                            <ul class="space-y-2.5">
                                @foreach($items as $stop)
                                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ $stop['url'] }}" target="_blank" rel="noopener" class="font-ui text-sm font-semibold text-brand-900 transition hover:text-accent">{{ $stop['title'] }}</a>
                                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{{ $stop['reason'] ?? '' }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('account.trips.items.store', $trip->id) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="hidden" name="content_id" value="{{ $stop['content_id'] }}">
                                            <label for="add-day-{{ $stop['content_id'] }}" class="sr-only">Day for {{ $stop['title'] }}</label>
                                            <select id="add-day-{{ $stop['content_id'] }}" name="day_number" class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 font-sans text-xs text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                                                @for($d = 1; $d <= $trip->dayCount(); $d++)
                                                    <option value="{{ $d }}">Day {{ $d }}</option>
                                                @endfor
                                            </select>
                                            <label for="add-slot-{{ $stop['content_id'] }}" class="sr-only">Time of day for {{ $stop['title'] }}</label>
                                            <select id="add-slot-{{ $stop['content_id'] }}" name="slot" class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 font-sans text-xs text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                                                @foreach($slotOptions as $slotKey => $slotMeta)
                                                    <option value="{{ $slotKey }}" @selected($slotKey === $defaultSlot)>{{ $slotMeta['label'] }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-full bg-accent px-3.5 py-2 font-card text-xs font-medium text-white transition hover:bg-accent-dark">
                                                <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add
                                            </button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </details>
                @endif
            @endforeach
        </div>

        <p class="mt-4 text-center text-xs leading-relaxed text-slate-500">
            Want a different selection? <a href="{{ route('planner.index', array_filter(['plan' => 1, 'days' => $trip->dayCount(), 'party' => $trip->party, 'pace' => $trip->pace, 'budget' => $trip->budget, 'base_city' => $trip->base_city_slug, 'hotel' => $trip->hotel_slug, 'interests' => $trip->interestKeys()])) }}" class="font-semibold text-brand-700 underline-offset-2 hover:text-accent hover:underline">Rebuild this trip in the planner</a>
            or save places from your <a href="{{ route('account.favorites') }}" class="font-semibold text-brand-700 underline-offset-2 hover:text-accent hover:underline">favorites</a> — they are automatically prioritised when planning.
        </p>
    </section>
@endsection
