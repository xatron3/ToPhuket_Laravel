<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-display text-xl font-bold text-brand-900">Recently saved</h2>
        <a href="{{ route('account.favorites') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">View all</a>
    </div>

    @if($recentFavorites->isEmpty())
        <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-5 text-sm text-slate-500">
            You have not saved any places yet. Tap <span class="font-semibold text-brand-800">Save to favorites</span> on any beach, restaurant, hotel or activity.
        </p>
    @else
        <ul class="mt-3 divide-y divide-slate-100">
            @foreach($recentFavorites as $favorite)
                <li>
                    <a href="{{ $favorite->urlPath() }}" class="flex items-center gap-3 py-3 transition hover:text-accent">
                        @if($favorite->featuredImage)
                            <img src="{{ $favorite->featuredImage->url('thumbnail') }}" alt="" width="44" height="44" loading="lazy" class="h-11 w-11 shrink-0 rounded-xl object-cover">
                        @else
                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid fa-location-dot text-sm" aria-hidden="true"></i></span>
                        @endif
                        <span class="min-w-0">
                            <span class="block truncate font-ui text-sm font-semibold text-brand-900">{{ $favorite->title }}</span>
                            <span class="block font-ui text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $favorite->typeLabel() }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
