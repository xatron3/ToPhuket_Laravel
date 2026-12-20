@php
    $sections = [
        'restaurants' => ['Dining picks for your trip', 'fa-utensils'],
        'activities' => ['More things to do', 'fa-compass'],
        'beaches' => ['More beaches worth the trip', 'fa-umbrella-beach'],
        'clubs' => ['Nightlife &amp; bars', 'fa-martini-glass-citrus'],
    ];
@endphp

<div class="grid gap-6 md:grid-cols-2">
    @foreach($sections as $key => [$heading, $icon])
        @php $items = $recommendations[$key] ?? collect(); @endphp
        @if($items->isNotEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                <h3 class="flex items-center gap-2 font-display text-lg font-bold text-brand-900">
                    <i class="fa-solid {{ $icon }} text-brand-600" aria-hidden="true"></i> {{ $heading }}
                </h3>
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach($items as $stop)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ $stop['url'] }}" class="font-ui text-sm font-semibold text-brand-900 transition hover:text-accent">{{ $stop['title'] }}</a>
                                    <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-slate-500">{{ $stop['reason'] ?? $stop['excerpt'] }}</p>
                                </div>
                                <a href="{{ $stop['url'] }}" class="shrink-0 font-ui text-[11px] font-semibold text-brand-600 transition hover:text-accent">View <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i></a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</div>
