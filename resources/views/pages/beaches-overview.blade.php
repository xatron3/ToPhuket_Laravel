@extends('layouts.app')

@section('content')
    @php
        $html = fn (?string $value) => \App\Support\Html::paragraphs((string) $value);
        $isFiltered = $filters['q'] !== '' || $filters['coast'] !== '' || $filters['activities'];
        $resetUrl = '/beaches/#beaches-browse';
        $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $intro = $page->metaString('bo_intro');
        $about = $page->metaString('bo_about_beaches');
        $tips = $page->metaString('bo_beach_tips');
        $seoClosing = $page->metaString('bo_seo_closing');
        $chipActive = 'border-accent bg-accent text-white';
        $chipIdle = 'border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50';
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        @if($page->featuredImage)
            <img src="{{ $page->featuredImage->url() }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950/90 via-brand-900/85 to-brand-800/80"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        @endif
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <x-container class="relative py-10 sm:py-14">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">{{ $page->metaString('bo_hero_eyebrow', 'Phuket Beaches & Bays') }}</p>
            <h1 class="mt-2 max-w-4xl font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $page->title }}</h1>
            @if($intro !== '')
                <div class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90 [&_a]:text-sand [&_a]:underline [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:text-white">{!! $html($intro) !!}</div>
            @else
                <p class="mt-5 max-w-3xl text-[17px] leading-relaxed text-brand-50/90">Phuket’s coastline mixes famous west-coast beaches with quiet coves, calm east-coast bays and offshore island escapes. Compare them by coast, filter by what you need, and open the full guide for each beach.</p>
            @endif
            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                <x-stat :value="$stats['total']" label="Beaches listed" />
                <x-stat :value="$stats['coasts']" label="Coastlines" />
                <x-stat :value="$stats['western']" label="West-coast beaches" />
                <x-stat :value="$stats['activities']" label="With activities nearby" />
            </div>
        </x-container>
    </section>

    @if($featuredBeaches->isNotEmpty() && ! $isFiltered)
        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Editor's picks" title="Featured Phuket Beaches" intro="A shortlist of the island's best-known and most beautiful beaches." class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featuredBeaches as $beach)
                        @include('partials.cards.beach', ['item' => $beach])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    @if($coasts->isNotEmpty())
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Explore by coast" title="Phuket Beaches by Coast" intro="The west coast has the famous sunset strips, the east is calmer and more local, and the north and south hide quieter bays." class="mb-8" />
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($coasts as $coast)
                        <a href="/beaches/?coast={{ $coast['key'] }}#beaches-browse" class="group relative flex h-32 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card transition hover:-translate-y-1 hover:shadow-lift {{ $filters['coast'] === $coast['key'] ? 'ring-2 ring-accent' : '' }}">
                            @if($coast['image'])
                                <img src="{{ $coast['image']->url('medium_large') }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-900/40 to-transparent"></div>
                            <div class="relative mt-auto w-full p-4">
                                <p class="font-card text-base font-semibold text-white">{{ $coast['label'] }} coast</p>
                                <p class="font-ui text-[11px] font-medium uppercase tracking-wider text-brand-100">{{ $coast['count'] }} {{ \Illuminate\Support\Str::plural('beach', $coast['count']) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif
    <section id="beaches-browse" class="scroll-mt-32 py-14 sm:py-16">
        <x-container>
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="Find your beach" title="All Beaches in Phuket" intro="Search by name, narrow to a coast, or show only beaches with things to do nearby." />
                <p class="shrink-0 font-ui text-sm text-slate-500">Showing <strong class="text-brand-900">{{ $beaches->count() }}</strong> of {{ $allBeaches->count() }} beaches</p>
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                @foreach($coastOptions as $key => $label)
                    @if(($coastCounts[$key] ?? 0) > 0)
                        <a href="/beaches/?coast={{ $key }}#beaches-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['coast'] === $key ? $chipActive : $chipIdle }}">{{ $label }} coast <span class="opacity-70">({{ $coastCounts[$key] }})</span></a>
                    @endif
                @endforeach
                <a href="/beaches/?activities=1#beaches-browse" class="rounded-full border px-4 py-1.5 font-ui text-xs font-semibold transition {{ $filters['activities'] ? $chipActive : $chipIdle }}">Things to do nearby</a>
            </div>

            <form method="get" action="/beaches/#beaches-browse" data-auto-submit class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-5">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label for="beach-q" class="{{ $labelClass }}">Search</label>
                        <input id="beach-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Beach name or keyword" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label for="beach-coast" class="{{ $labelClass }}">Coast</label>
                        <select id="beach-coast" name="coast" class="{{ $fieldClass }}">
                            <option value="">All coasts</option>
                            @foreach($coastOptions as $key => $label)
                                @if(($coastCounts[$key] ?? 0) > 0)
                                    <option value="{{ $key }}" @selected($filters['coast'] === $key)>{{ $label }} coast ({{ $coastCounts[$key] }})</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="beach-activities" class="{{ $labelClass }}">Nearby</label>
                        <select id="beach-activities" name="activities" class="{{ $fieldClass }}">
                            <option value="">Any beach</option>
                            <option value="1" @selected($filters['activities'])>Has activities nearby</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i> Apply filters
                    </button>
                    @if($isFiltered)
                        <a href="{{ $resetUrl }}" class="inline-flex items-center gap-1.5 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">
                            <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i> Clear filters
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($beaches as $beach)
                    @include('partials.cards.beach', ['item' => $beach])
                    @if($loop->iteration === 3)
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="font-card text-lg font-semibold text-brand-900">No beaches match those filters</p>
                        <p class="mt-1 text-slate-500">Try widening your search or clearing the filters.</p>
                        <a href="{{ $resetUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Reset filters</a>
                    </div>
                @endforelse
            </div>
        </x-container>
    </section>

    @if($about !== '' || $tips !== '')
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <div class="grid gap-6 lg:grid-cols-2">
                    @if($about !== '')
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">About Phuket Beaches</h2>
                            <div class="entry-content mt-4">{!! $html($about) !!}</div>
                        </article>
                    @endif
                    @if($tips !== '')
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                            <h2 class="font-display text-2xl font-bold text-brand-900">Beach Tips</h2>
                            <div class="entry-content mt-4">{!! $html($tips) !!}</div>
                        </article>
                    @endif
                </div>
            </x-container>
        </section>
    @elseif($editorialBody !== '')
        <section class="bg-brand-50/60 py-14 sm:py-16">
            <x-container>
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                    <h2 class="font-display text-2xl font-bold text-brand-900">Phuket Beaches Guide</h2>
                    <div class="entry-content mt-4" data-entry-body>{!! $editorialBody !!}</div>
                </article>
            </x-container>
        </section>
    @endif

    @if($guides->isNotEmpty())
        <section class="py-14 sm:py-16">
            <x-container>
                <x-section-heading eyebrow="Read next" title="Phuket Beach Guides" class="mb-8" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($guides as $post)
                        @include('partials.cards.blog', ['item' => $post])
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    <section class="bg-brand-50/60 py-14 sm:py-16">
        <x-container>
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div>
                    @if($seoClosing !== '')
                        <div class="entry-content">{!! $html($seoClosing) !!}</div>
                    @endif

                    @include('partials.faqs', ['faqs' => $page->faqs])
                </div>

                <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <h3 class="font-display text-lg font-bold text-brand-900">Plan your beach day</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Pair your beach with a boat trip, a seafood lunch and a sunset drink — then check the weather before you go.</p>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="/activities/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Things to do in Phuket</a>
                            <a href="/restaurants-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Beachfront restaurants</a>
                            <a href="/hotels-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Beachfront hotels</a>
                            <a href="/weather-guide/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Phuket weather guide</a>
                        </div>
                    </div>
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </section>
@endsection
