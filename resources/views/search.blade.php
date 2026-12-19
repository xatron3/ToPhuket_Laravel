@extends('layouts.app')

@section('content')
    @php
        $presentGroups = collect($results['counts'])->filter(fn ($count) => $count > 0);
        $categoryCount = $presentGroups->count();
        $resultQuery = $results['corrected'] ?? $query;
    @endphp

    <section class="relative isolate z-20 bg-brand-900 text-white">
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-sun/20 blur-3xl"></div>
        </div>
        <x-container class="relative py-10 sm:py-14">
            <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Search</p>
            <h1 class="mt-2 font-display text-3xl font-bold leading-tight text-white sm:text-4xl">
                @if($query !== '') Search results @else Search ToPhuket @endif
            </h1>
            <div class="mt-6">
                @include('partials.search-form', [
                    'variant' => 'page',
                    'inputId' => 'search-field',
                    'value' => $query,
                    'placeholder' => 'Search areas, hotels, restaurants, things to do…',
                ])
            </div>
            @if($query !== '')
                <p class="mt-4 font-ui text-sm text-brand-100">
                    <strong class="font-semibold text-white">{{ $results['total'] }}</strong> result{{ $results['total'] === 1 ? '' : 's' }} for &ldquo;{{ $resultQuery }}&rdquo;@if($categoryCount > 0)
                        <span class="text-brand-200">· found in {{ $categoryCount }} categor{{ $categoryCount === 1 ? 'y' : 'ies' }}</span>
                    @endif
                </p>
            @endif
        </x-container>
    </section>

    <x-container class="py-10 lg:py-12">
        @if(! empty($results['corrected']))
            <div class="mb-6 flex flex-wrap items-center gap-2 rounded-2xl border border-brand-100 bg-brand-50 px-4 py-3 font-ui text-sm text-brand-800">
                <i class="fa-solid fa-spell-check text-accent" aria-hidden="true"></i>
                <span>Showing results for <strong class="font-semibold">{{ $results['corrected'] }}</strong> instead of &ldquo;{{ $query }}&rdquo;.</span>
            </div>
        @endif
        @if($query === '')
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                <h2 class="font-display text-2xl font-bold text-brand-900">What are you looking for?</h2>
                <p class="mt-2 max-w-3xl text-slate-600">Start typing in the search box above for instant suggestions grouped by area, hotel, restaurant, beach and guide — or jump straight to a popular search.</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach($popularSearches as $popular)
                        <a href="{{ \App\Services\SearchService::resultsUrl($popular['query']) }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-sm font-medium text-brand-800 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            <i class="fa-solid {{ $popular['icon'] }} text-[11px] text-accent" aria-hidden="true"></i>{{ $popular['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="mt-10">
                <h2 class="font-display text-2xl font-bold text-brand-900">Browse by category</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($quickLinks as $quick)
                        <a href="{{ $quick['url'] }}" class="group flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-card transition duration-200 hover:-translate-y-1 hover:border-brand-200 hover:shadow-lift">
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <i class="fa-solid {{ $quick['icon'] }} text-base" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block font-card text-base font-semibold text-brand-900 transition-colors group-hover:text-brand-600">{{ $quick['label'] }}</span>
                                <span class="mt-0.5 block text-sm text-slate-500">{{ $quick['text'] }}</span>
                            </span>
                            <i class="fa-solid fa-arrow-right ml-auto shrink-0 text-[11px] text-slate-300 transition group-hover:text-accent" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        @elseif($results['total'] === 0)
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center sm:p-10">
                <p class="font-card text-lg font-semibold text-brand-900">No results found for &ldquo;{{ $query }}&rdquo;</p>
                <p class="mt-1 text-slate-500">Try a shorter or different search term, or start from one of these popular searches.</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    @foreach($popularSearches as $popular)
                        <a href="{{ \App\Services\SearchService::resultsUrl($popular['query']) }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 font-ui text-sm font-medium text-brand-800 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                            <i class="fa-solid {{ $popular['icon'] }} text-[11px] text-accent" aria-hidden="true"></i>{{ $popular['label'] }}
                        </a>
                    @endforeach
                </div>
                <a href="/" class="mt-6 inline-flex items-center gap-2 rounded-full border-2 border-brand-600 px-6 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:text-white">
                    <i class="fa-solid fa-house text-xs" aria-hidden="true"></i> Back to homepage
                </a>
            </div>
        @else
            {{-- Category tabs --}}
            @if($categoryCount > 1)
                <nav aria-label="Filter results by category" class="flex flex-wrap items-center gap-2">
                    <a href="{{ \App\Services\SearchService::resultsUrl($resultQuery) }}" class="inline-flex items-center gap-1.5 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $activeType === null ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">
                        All results <span class="{{ $activeType === null ? 'text-white/80' : 'text-slate-400' }}">{{ $results['total'] }}</span>
                    </a>
                    @foreach(\App\Services\SearchService::GROUPS as $key => $group)
                        @if($presentGroups->has($key))
                            <a href="{{ \App\Services\SearchService::resultsUrl($resultQuery, $key) }}" class="inline-flex items-center gap-1.5 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $activeType === $key ? 'border-accent bg-accent text-white' : 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50' }}">
                                <i class="fa-solid {{ $group['icon'] }} text-[10px]" aria-hidden="true"></i>{{ $group['short'] }} <span class="{{ $activeType === $key ? 'text-white/80' : 'text-slate-400' }}">{{ $presentGroups[$key] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>
            @endif

            @if($results['groups']->isEmpty() && $activeType !== null)
                <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                    <p class="font-card text-lg font-semibold text-brand-900">No {{ strtolower(\App\Services\SearchService::GROUPS[$activeType]['label'] ?? 'results') }} matched &ldquo;{{ $query }}&rdquo;</p>
                    <p class="mt-1 text-slate-500">There {{ $results['total'] === 1 ? 'is' : 'are' }} {{ $results['total'] }} result{{ $results['total'] === 1 ? '' : 's' }} in other categories.</p>
                    <a href="{{ \App\Services\SearchService::resultsUrl($resultQuery) }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                        View all results <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>
            @endif


            {{-- Grouped results --}}
            @foreach($results['groups'] as $group)
                @php
                    $visibleItems = $activeType === null ? $group['items']->take(\App\Services\SearchService::RESULTS_PER_GROUP) : $group['items'];
                @endphp
                <section class="{{ $loop->first ? 'mt-8' : 'mt-12' }}" aria-labelledby="search-group-{{ $group['key'] }}">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <i class="fa-solid {{ $group['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2 id="search-group-{{ $group['key'] }}" class="font-display text-xl font-bold text-brand-900 sm:text-2xl">{{ $group['label'] }}</h2>
                                <p class="font-ui text-xs font-medium text-slate-500">{{ $group['total'] }} result{{ $group['total'] === 1 ? '' : 's' }}</p>
                            </div>
                        </div>
                        @if($activeType === null && $group['total'] > $visibleItems->count())
                            <a href="{{ \App\Services\SearchService::resultsUrl($resultQuery, $group['key']) }}" class="inline-flex shrink-0 items-center gap-1.5 font-ui text-sm font-semibold text-accent transition hover:text-accent-dark hover:underline">
                                View all {{ $group['total'] }} {{ strtolower($group['short']) }} <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>


                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($visibleItems as $item)
                            @switch($item->type)
                                @case('hotel')
                                    @include('partials.cards.hotel', ['item' => $item])
                                    @break
                                @case('restaurant')
                                    @include('partials.cards.restaurant', ['item' => $item])
                                    @break
                                @case('activity')
                                    @include('partials.cards.activity', ['item' => $item])
                                    @break
                                @case('beach')
                                    @include('partials.cards.beach', ['item' => $item])
                                    @break
                                @case('post')
                                    @include('partials.cards.blog', ['item' => $item])
                                    @break
                                @case('city')
                                    @include('partials.cards.card', [
                                        'item' => $item,
                                        'excerpt' => \Illuminate\Support\Str::limit(\App\Support\Html::plainText($item->metaString('city_overview'), 0), 120),
                                        'showType' => false,
                                    ])
                                    @break
                                @default
                                    @include('partials.cards.card', ['item' => $item, 'showType' => true])
                            @endswitch
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif
    </x-container>
@endsection

