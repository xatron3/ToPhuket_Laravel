@extends('layouts.app')

@section('content')
    @php
        $expertise = $author->expertiseList();
        $languages = $author->languagesList();
        $socials = $author->socialProfiles();
        $about = trim((string) ($author->about ?: $author->bio));
        $heroStats = array_values(array_filter([
            ['value' => $postCount, 'label' => 'Published guides'],
            ['value' => $placeCount, 'label' => 'Places reviewed'],
            $author->years_experience ? ['value' => $author->years_experience.'+', 'label' => 'Years of experience'] : null,
            ['value' => $totalPublished, 'label' => 'Total articles'],
        ]));
    @endphp

    <article class="single single-author bg-white">
        <section class="relative isolate overflow-hidden bg-brand-900 text-white">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-cyan-400/15 blur-3xl"></div>

            <x-container class="relative py-10 sm:py-14 lg:py-16">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs, 'tone' => 'dark'])

                <div class="mt-6 flex flex-col gap-6 sm:flex-row sm:items-center">
                    <div class="shrink-0">
                        @if($author->avatar)
                            <img src="{{ $author->avatar->url('medium') }}" alt="{{ $author->name }}" width="160" height="160" fetchpriority="high" class="h-32 w-32 rounded-full object-cover shadow-lift ring-4 ring-white/25 sm:h-40 sm:w-40">
                        @else
                            <span class="inline-flex h-32 w-32 items-center justify-center rounded-full bg-brand-600 font-display text-4xl font-bold text-white shadow-lift ring-4 ring-white/25 sm:h-40 sm:w-40">{{ $author->initials() }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Author profile</p>
                        <h1 class="mt-2 font-display text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $author->name }}</h1>
                        <p class="mt-1.5 font-card text-lg font-medium text-sand">{{ $author->roleLabel() }}</p>

                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 font-ui text-[13px] text-brand-50/85">
                            @if($author->location)
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-location-dot text-sand" aria-hidden="true"></i>{{ $author->location }}</span>
                            @endif
                            @if($author->created_at)
                                <span class="inline-flex items-center gap-1.5"><i class="fa-regular fa-calendar text-sand" aria-hidden="true"></i>Writing since {{ $author->created_at->format('Y') }}</span>
                            @endif
                            @if($languages !== [])
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-language text-sand" aria-hidden="true"></i>{{ implode(', ', $languages) }}</span>
                            @endif
                        </div>

                        @if($author->bio)
                            <p class="mt-4 max-w-3xl text-[17px] leading-relaxed text-brand-50/90">{{ \App\Support\Html::plainText($author->bio, 0) }}</p>
                        @endif

                        @if($socials !== [])
                            <div class="mt-5 flex flex-wrap items-center gap-2">
                                @foreach($socials as $social)
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener me" class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-2 font-ui text-xs font-semibold text-white transition hover:bg-white hover:text-brand-900">
                                        <i class="{{ $social['icon'] }}" aria-hidden="true"></i>{{ $social['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:max-w-3xl">
                    @foreach($heroStats as $stat)
                        <x-stat :value="$stat['value']" :label="$stat['label']" />
                    @endforeach
                </div>
            </x-container>
        </section>

        <x-container class="py-10 lg:py-12">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="min-w-0 space-y-12">
                    @if($about !== '')
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">About {{ $author->firstName() }}</h2>
                            <div class="entry-content mt-4">{!! \App\Support\Html::paragraphs($about) !!}</div>
                        </section>
                    @endif

                    @if($expertise !== [] || $languages !== [])
                        <section>
                            <h2 class="font-display text-2xl font-bold text-brand-900">Expertise &amp; languages</h2>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($expertise as $topic)
                                    <span class="rounded-full bg-brand-50 px-3.5 py-1.5 font-ui text-sm font-medium text-brand-700 ring-1 ring-brand-100">{{ $topic }}</span>
                                @endforeach
                                @foreach($languages as $language)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-ui text-sm font-medium text-slate-600 ring-1 ring-slate-200">
                                        <i class="fa-solid fa-language text-brand-500" aria-hidden="true"></i>{{ $language }}
                                    </span>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($posts->isNotEmpty())
                        <section id="guides" class="scroll-mt-32">
                            <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end">
                                <div>
                                    <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Written by {{ $author->firstName() }}</p>
                                    <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Latest Phuket guides</h2>
                                </div>
                                <p class="shrink-0 font-ui text-sm text-slate-500"><strong class="text-brand-900">{{ $postCount }}</strong> {{ \Illuminate\Support\Str::plural('guide', $postCount) }}</p>
                            </div>
                            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                @foreach($posts as $item)
                                    @include('partials.cards.blog', ['item' => $item, 'showAuthor' => false])
                                @endforeach
                            </div>
                            @if($posts->hasPages())
                                <nav class="mt-8 flex items-center justify-between gap-3" aria-label="Author guides pagination">
                                    @if($posts->onFirstPage())
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 font-card text-sm font-medium text-slate-400">Previous</span>
                                    @else
                                        <a href="{{ $posts->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Previous</a>
                                    @endif
                                    <span class="font-ui text-xs text-slate-500">Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>
                                    @if($posts->hasMorePages())
                                        <a href="{{ $posts->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Next <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 font-card text-sm font-medium text-slate-400">Next</span>
                                    @endif
                                </nav>
                            @endif
                        </section>
                    @endif

                    @if($places->isNotEmpty())
                        <section>
                            <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end">
                                <div>
                                    <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Places &amp; experiences</p>
                                    <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">Reviewed by {{ $author->firstName() }}</h2>
                                </div>
                                <p class="shrink-0 font-ui text-sm text-slate-500"><strong class="text-brand-900">{{ $placeCount }}</strong> {{ \Illuminate\Support\Str::plural('place', $placeCount) }}</p>
                            </div>
                            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                @foreach($places as $item)
                                    @include('partials.cards.card', ['item' => $item, 'showType' => true])
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($posts->isEmpty() && $places->isEmpty())
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                            <p class="font-card text-lg font-semibold text-brand-900">No published articles yet</p>
                            <p class="mt-1 text-slate-500">{{ $author->firstName() }} is working on new Phuket guides — check back soon.</p>
                            <a href="/" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Explore ToPhuket</a>
                        </div>
                    @endif

                    <section class="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">Editorial standards</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-brand-900">How {{ $author->firstName() }}’s guides are checked</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Content is based on first-hand visits and local research, reviewed by our editorial team before publishing, and updated when prices, opening hours or access details change. Spotted something out of date? <a href="/contact/" class="font-medium text-accent underline-offset-2 hover:text-accent-dark hover:underline">Let us know</a>.</p>
                    </section>
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                        <div class="flex items-center gap-3">
                            @if($author->avatar)
                                <img src="{{ $author->avatar->url('thumbnail') }}" alt="{{ $author->name }}" width="56" height="56" loading="lazy" class="h-14 w-14 rounded-full object-cover">
                            @else
                                <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 font-display text-lg font-bold text-white">{{ $author->initials() }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-card text-base font-semibold text-brand-900">{{ $author->name }}</p>
                                <p class="truncate font-ui text-[11px] font-semibold text-brand-600">{{ $author->roleLabel() }}</p>
                            </div>
                        </div>

                        <dl class="mt-4 divide-y divide-slate-100">
                            @if($author->location)
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Based in</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ $author->location }}</dd>
                                </div>
                            @endif
                            @if($author->years_experience)
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Experience</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ $author->years_experience }} years</dd>
                                </div>
                            @endif
                            @if($languages !== [])
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Languages</dt>
                                    <dd class="text-[15px] font-medium text-brand-900">{{ implode(', ', $languages) }}</dd>
                                </div>
                            @endif
                            @if($lastUpdated)
                                <div class="grid grid-cols-[105px_1fr] gap-3 py-2.5">
                                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Last updated</dt>
                                    <dd class="text-[15px] font-medium text-brand-900"><time datetime="{{ $lastUpdated->toIso8601String() }}">{{ $lastUpdated->format('F j, Y') }}</time></dd>
                                </div>
                            @endif
                        </dl>

                        @if($socials !== [])
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach($socials as $social)
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $author->name }} on {{ $social['label'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-brand-200 text-brand-700 transition hover:border-brand-600 hover:bg-brand-600 hover:text-white">
                                        <i class="{{ $social['icon'] }} text-sm" aria-hidden="true"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5 flex flex-col gap-2">
                            <a href="/authors/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Meet all our writers</a>
                            <a href="/contact/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Contact the team</a>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                        <h2 class="font-display text-lg font-bold text-brand-900">Trusted Phuket advice</h2>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Guides are written by named local writers, checked before publishing and updated as Phuket changes.</p>
                        <ul class="mt-3 space-y-1">
                            @foreach([
                                ['label' => 'About ToPhuket', 'url' => '/about/'],
                                ['label' => 'Best beaches', 'url' => '/beaches/'],
                                ['label' => 'Things to do', 'url' => '/activities/'],
                                ['label' => 'Hotels & stays', 'url' => '/hotels-phuket/'],
                            ] as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 font-ui text-sm font-medium text-brand-800 transition hover:bg-white hover:text-brand-600">
                                        {{ $link['label'] }} <i class="fa-solid fa-arrow-right text-[10px] text-accent" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <x-banner placement="sidebar" class="mb-5" />
                    <x-ad placement="sidebar" />
                </aside>
            </div>
        </x-container>
    </article>
@endsection
