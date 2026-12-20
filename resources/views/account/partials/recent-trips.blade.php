<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-display text-xl font-bold text-brand-900">My trips</h2>
        <a href="{{ route('account.trips.index') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">View all</a>
    </div>

    @if(($recentTrips ?? collect())->isEmpty())
        <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-5 text-sm leading-relaxed text-slate-500">
            No trips yet. Use the <a href="{{ route('planner.index') }}" class="font-semibold text-brand-700 underline-offset-2 hover:text-accent hover:underline">Phuket trip planner</a> to build a day-by-day trip plan in minutes.
        </p>
    @else
        <ul class="mt-3 divide-y divide-slate-100">
            @foreach($recentTrips as $trip)
                <li>
                    <a href="{{ route('account.trips.show', $trip->id) }}" class="flex items-center gap-3 py-3 transition hover:text-accent">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <i class="fa-solid fa-route text-sm" aria-hidden="true"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-ui text-sm font-semibold text-brand-900">{{ $trip->title }}</span>
                            <span class="block text-[11px] text-slate-500">
                                {{ $trip->dayCount() }} {{ \Illuminate\Support\Str::plural('day', $trip->dayCount()) }} &middot; {{ (int) $trip->items_count }} {{ \Illuminate\Support\Str::plural('stop', (int) $trip->items_count) }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
