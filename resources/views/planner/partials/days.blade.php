@php
    $slotConfig = (array) config('trips.slots', []);
@endphp

<div class="space-y-5">
    @foreach($days as $day)
        @php $stopCount = collect($day['slots'])->flatten(1)->count(); @endphp
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-card">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-brand-50/50 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-900 font-display text-sm font-bold text-sand">D{{ $day['number'] }}</span>
                    <div>
                        <h3 class="font-display text-lg font-bold leading-snug text-brand-900">
                            Day {{ $day['number'] }}
                            @if($day['date'] ?? null)
                                <span class="ml-2 font-ui text-sm font-semibold text-slate-500">{{ $day['date']->format('D j M') }}</span>
                            @endif
                        </h3>
                        <p class="text-xs text-slate-500">{{ $stopCount }} {{ \Illuminate\Support\Str::plural('stop', $stopCount) }} planned</p>
                    </div>
                </div>
                <span class="hidden items-center gap-1.5 font-ui text-[11px] font-medium text-slate-400 sm:inline-flex">
                    <i class="fa-solid fa-location-dot text-brand-500" aria-hidden="true"></i> Phuket
                </span>
            </header>

            @if($stopCount === 0)
                <p class="px-5 py-6 text-sm text-slate-500">No stops planned for this day yet. Add something from the suggestions below.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($day['slots'] as $slot => $stops)
                        @php $slotMeta = $slotConfig[$slot] ?? ['label' => ucfirst($slot), 'icon' => 'fa-clock', 'time' => '']; @endphp
                        <div class="px-4 py-4 sm:px-6">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                    <i class="fa-solid {{ $slotMeta['icon'] }} text-[11px]" aria-hidden="true"></i>
                                </span>
                                <span class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-700">{{ $slotMeta['label'] }}</span>
                                @if(! empty($slotMeta['time']))
                                    <span class="font-ui text-[11px] text-slate-400">{{ $slotMeta['time'] }}</span>
                                @endif
                            </div>

                            <div class="space-y-3">
                                @foreach($stops as $stop)
                                    <article class="group flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-3.5 transition hover:border-brand-200 hover:shadow-card sm:flex-row sm:items-center">
                                        @if($stop['image'] ?? null)
                                            <a href="{{ $stop['url'] ?? '#' }}" class="block h-28 w-full shrink-0 overflow-hidden rounded-xl bg-brand-50 sm:h-20 sm:w-28">
                                                <img src="{{ $stop['image'] }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                            </a>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-700">{{ $stop['type_label'] }}</span>
                                                @if($stop['city'] ?? null)
                                                    <span class="font-ui text-[11px] text-slate-400">{{ $stop['city'] }}</span>
                                                @endif
                                                @if($stop['rating'] ?? null)
                                                    <span class="inline-flex items-center gap-1 font-ui text-[11px] font-semibold text-amber-600">
                                                        <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i> {{ number_format((float) $stop['rating'], 1) }}
                                                        @if($stop['review_count'] ?? null)
                                                            <span class="font-normal text-slate-400">({{ $stop['review_count'] }})</span>
                                                        @endif
                                                    </span>
                                                @endif
                                            </div>
                                            <h4 class="mt-1 font-card text-base font-semibold leading-snug text-brand-900">
                                                @if($stop['url'] ?? null)
                                                    <a href="{{ $stop['url'] }}" class="transition hover:text-accent">{{ $stop['title'] }}</a>
                                                @else
                                                    {{ $stop['title'] }}
                                                @endif
                                            </h4>
                                            @if($stop['excerpt'] ?? '')
                                                <p class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-slate-500">{{ $stop['excerpt'] }}</p>
                                            @endif
                                            @if($stop['reason'] ?? null)
                                                <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-sand/30 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-800">
                                                    <i class="fa-solid fa-wand-magic-sparkles text-[9px]" aria-hidden="true"></i>{{ $stop['reason'] }}
                                                </p>
                                            @endif
                                        </div>
                                        @if(isset($trip) && isset($stop['item_id']))
                                            <form method="POST" action="{{ route('account.trips.items.destroy', [$trip->id, $stop['item_id']]) }}" data-confirm="Remove {{ $stop['title'] }} from this day?" class="shrink-0 no-print">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Remove {{ $stop['title'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if(! empty($day['hotel']))
                @php $stay = $day['hotel']; @endphp
                <div class="border-t border-slate-100 bg-brand-50/40 px-4 py-4 sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                            <i class="fa-solid fa-bed text-[11px]" aria-hidden="true"></i>
                        </span>
                        <span class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-700">Stay idea for day {{ $day['number'] }}</span>
                    </div>

                    <article class="mt-3 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-3.5 transition hover:border-brand-200 hover:shadow-card sm:flex-row sm:items-center">
                        @if($stay['image'] ?? null)
                            <a href="{{ $stay['url'] }}" class="block h-28 w-full shrink-0 overflow-hidden rounded-xl bg-brand-50 sm:h-20 sm:w-28">
                                <img src="{{ $stay['image'] }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            </a>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if(! empty($stay['stars']))
                                    <span class="font-ui text-[11px] font-bold tracking-wide text-amber-500" aria-label="{{ $stay['stars'] }}-star hotel">{{ str_repeat('★', (int) $stay['stars']) }}</span>
                                @endif
                                @if($stay['city'] ?? null)
                                    <span class="font-ui text-[11px] text-slate-400">{{ $stay['city'] }}</span>
                                @endif
                                @if(! empty($stay['price_band']))
                                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-700">{{ $stay['price_band'] }}</span>
                                @endif
                                @if($stay['rating'] ?? null)
                                    <span class="inline-flex items-center gap-1 font-ui text-[11px] font-semibold text-amber-600">
                                        <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i> {{ number_format((float) $stay['rating'], 1) }}
                                    </span>
                                @endif
                            </div>
                            <h4 class="mt-1 font-card text-base font-semibold leading-snug text-brand-900">
                                <a href="{{ $stay['url'] }}" class="transition hover:text-accent">{{ $stay['title'] }}</a>
                            </h4>
                            @if($stay['reason'] ?? null)
                                <p class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-sand/30 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-800">
                                    <i class="fa-solid fa-wand-magic-sparkles text-[9px]" aria-hidden="true"></i>{{ $stay['reason'] }}
                                </p>
                            @endif
                            @if($stay['excerpt'] ?? '')
                                <p class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-slate-500">{{ $stay['excerpt'] }}</p>
                            @endif
                        </div>
                        <a href="{{ $stay['url'] }}" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                            View hotel <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
            @endif
        </section>
    @endforeach
</div>
