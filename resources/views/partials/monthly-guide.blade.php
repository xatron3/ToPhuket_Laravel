@php
    $seasonStyles = [
        'dry' => ['icon' => 'fa-sun', 'chip' => 'bg-amber-50 text-amber-800'],
        'hot' => ['icon' => 'fa-temperature-high', 'chip' => 'bg-accent/10 text-accent-dark'],
        'rainy' => ['icon' => 'fa-cloud-showers-heavy', 'chip' => 'bg-sky-50 text-sky-800'],
    ];
@endphp

<section id="phuket-by-month" class="scroll-mt-32 py-14 sm:py-16">
    <x-container>
        <x-section-heading
            eyebrow="Plan by month"
            title="Phuket by Month"
            intro="Weather, seasons and festivals for every month of the year — pick a month to see what to expect and what to read next."
            align="center"
            class="mb-8"
        />

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-6" data-month-tabs>
            <div role="tablist" aria-label="Choose a month" class="flex flex-wrap justify-center gap-2">
                @foreach($monthlyGuides as $month)
                    <button type="button" role="tab" id="month-tab-{{ $month['number'] }}" aria-selected="{{ $month['is_current'] ? 'true' : 'false' }}" aria-controls="month-panel-{{ $month['number'] }}" tabindex="{{ $month['is_current'] ? '0' : '-1' }}" data-month-tab="{{ $month['number'] }}"
                        class="shrink-0 rounded-full bg-brand-50 px-4 py-1.5 font-card text-sm font-medium text-brand-800 transition hover:bg-brand-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/20 aria-selected:bg-brand-600 aria-selected:text-white aria-selected:shadow-card aria-selected:hover:bg-brand-600"
                    >
                        <span class="sm:hidden">{{ $month['short'] }}</span>
                        <span class="hidden sm:inline">{{ $month['name'] }}</span>
                    </button>
                @endforeach
            </div>

            @foreach($monthlyGuides as $month)
                @php($season = $seasonStyles[$month['season']] ?? $seasonStyles['dry'])

                <div id="month-panel-{{ $month['number'] }}" role="tabpanel" aria-labelledby="month-tab-{{ $month['number'] }}" data-month-panel="{{ $month['number'] }}"{{ $month['is_current'] ? '' : ' hidden' }}
                    class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-8"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h3 class="font-display text-2xl font-bold leading-tight text-brand-900">{{ $month['name'] }} in Phuket</h3>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold uppercase tracking-wider {{ $season['chip'] }}">
                                <i class="fa-solid {{ $season['icon'] }}" aria-hidden="true"></i>
                                {{ $month['season_label'] }}
                            </span>
                        </div>

                        <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-slate-600">{{ $month['summary'] }}</p>

                        <dl class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-slate-200 bg-brand-50/50 px-4 py-3">
                                <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Avg high</dt>
                                <dd class="mt-0.5 font-display text-2xl font-bold text-brand-900">{{ round($month['high']) }}°C</dd>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-brand-50/50 px-4 py-3">
                                <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Avg low</dt>
                                <dd class="mt-0.5 font-display text-2xl font-bold text-brand-900">{{ round($month['low']) }}°C</dd>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-brand-50/50 px-4 py-3">
                                <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rainy days</dt>
                                <dd class="mt-0.5 font-display text-2xl font-bold text-brand-900">{{ $month['rainy_days'] }}</dd>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-brand-50/50 px-4 py-3">
                                <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Humidity</dt>
                                <dd class="mt-0.5 font-display text-2xl font-bold text-brand-900">{{ $month['humidity'] }}%</dd>
                            </div>
                        </dl>
                        @if($month['weather_guide'])
                            <a href="{{ $month['weather_guide']->urlPath() }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:-translate-y-0.5 hover:bg-accent-dark">
                                Read the {{ $month['name'] }} weather guide
                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>

                    <div class="h-fit rounded-2xl bg-brand-50/70 p-5 sm:p-6">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-accent">Also this month</p>

                        @if(! empty($month['highlights']))
                            <ul class="mt-3 space-y-2.5">
                                @foreach($month['highlights'] as $highlight)
                                    <li>
                                        <a href="{{ $highlight['article']->urlPath() }}" class="group flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5 text-inherit no-underline transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-card hover:no-underline">
                                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                                <i class="fa-solid {{ $highlight['icon'] }} text-sm" aria-hidden="true"></i>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block font-card text-sm font-semibold leading-snug text-brand-900 transition-colors group-hover:text-brand-600">{{ $highlight['article']->title }}</span>
                                                <span class="mt-0.5 block text-[13px] leading-snug text-slate-500">{{ $highlight['hint'] }}</span>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <a href="/weather-guide/" class="mt-4 inline-flex items-center gap-1.5 font-ui text-xs font-semibold uppercase tracking-wider text-brand-700 transition hover:text-brand-600">
                            Full weather guide <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </x-container>
</section>

