@extends('account.layout')

@section('account-title', 'My trips')
@section('account-subtitle', 'Saved Phuket trip plans — open one to customise, print or share it.')

@section('account-content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">{{ $trips->total() }} {{ \Illuminate\Support\Str::plural('trip', $trips->total()) }} saved to your account.</p>
        <a href="{{ route('planner.index') }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
            <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i> Plan a new trip
        </a>
    </div>

    @if($trips->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"><i class="fa-solid fa-route text-lg" aria-hidden="true"></i></span>
            <h2 class="mt-4 font-display text-xl font-bold text-brand-900">No trips yet</h2>
            <p class="mx-auto mt-1.5 max-w-md text-[15px] text-slate-500">Use our free trip planner to build a day-by-day Phuket trip plan and save it here to edit and share later.</p>
            <a href="{{ route('planner.index') }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Open the trip planner <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach($trips as $trip)
                <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid fa-route text-sm" aria-hidden="true"></i></span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $trip->dayCount() }} {{ \Illuminate\Support\Str::plural('day', $trip->dayCount()) }}</span>
                    </div>
                    <h2 class="mt-3 font-card text-lg font-semibold leading-snug text-brand-900">
                        <a href="{{ route('account.trips.show', $trip->id) }}" class="transition hover:text-accent">{{ $trip->title }}</a>
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $trip->start_date ? $trip->start_date->format('j M Y').($trip->end_date ? ' – '.$trip->end_date->format('j M Y') : '') : 'Flexible dates' }}
                        &middot; {{ $trip->partyLabel() }} &middot; {{ $trip->paceLabel() }}
                    </p>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ (int) $trip->items_count }} {{ \Illuminate\Support\Str::plural('stop', (int) $trip->items_count) }} planned
                        @if($trip->base_city_slug) &middot; based in {{ ucwords(str_replace('-', ' ', $trip->base_city_slug)) }} @endif
                    </p>
                    <div class="mt-auto flex flex-wrap items-center gap-2 pt-4">
                        <a href="{{ route('account.trips.show', $trip->id) }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-4 py-2 font-card text-xs font-medium text-white transition hover:bg-accent-dark">Open trip</a>
                        <a href="{{ $trip->sharePath() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                            <i class="fa-solid fa-share-nodes text-[10px]" aria-hidden="true"></i> View share page
                        </a>
                        <form method="POST" action="{{ route('account.trips.destroy', $trip->id) }}" data-confirm="Delete the trip {{ $trip->title }}?" class="ml-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete trip" class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $trips, 'label' => 'Trips pagination'])
    @endif
@endsection
