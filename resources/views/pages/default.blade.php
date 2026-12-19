@extends('layouts.app')

@section('content')
    @php
        $isHub = str_contains((string) $body, 'loop-grid') || str_contains((string) $body, 'card-default');
    @endphp

    <article class="bg-white">
        <header class="border-b border-slate-200 bg-brand-50/60">
            <x-container class="py-8 sm:py-10">
                @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs])
                @unless(str_contains((string) $body, '<h1'))
                    <h1 class="mt-4 font-display text-3xl font-bold leading-tight text-brand-900 sm:text-4xl">{{ $page->title }}</h1>
                @endunless
                @if($page->author)
                    <div class="mt-3">
                        @include('partials.author-byline', ['author' => $page->author, 'content' => $page])
                    </div>
                @endif
            </x-container>
        </header>

        <x-container class="py-10">
            @if($isHub)
                <div class="entry-content" data-entry-body>{!! $body !!}</div>
                <x-ad placement="article_end" class="mt-10" />
                @include('partials.faqs', ['faqs' => $page->faqs])
                <div class="mt-8">
                    @include('partials.author-box', ['author' => $page->author])
                </div>
            @else
                <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div class="min-w-0">
                        <div class="entry-content" data-entry-body>{!! $body !!}</div>

                        <x-ad placement="article_end" class="mt-10" />

                        <div class="mt-8">
                            @include('partials.author-box', ['author' => $page->author])
                        </div>

                        @if($page->hasCoordinates())
                            <x-map
                                class="mt-8"
                                :lat="$page->latitude()"
                                :lng="$page->longitude()"
                                :zoom="13"
                                :title="$page->title"
                                type="page"
                                type-label="Place"
                                :label="'Map for '.$page->title"
                                :markers="$map['markers']"
                                :categories="$map['categories']"
                                :filterable="true"
                                :fit-on-filter="true"
                            />
                        @endif
                    </div>
                    <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                            <h2 class="font-display text-lg font-bold text-brand-900">Explore Phuket</h2>
                            <ul class="mt-3 space-y-1">
                                @foreach([
                                    ['label' => 'Beaches', 'url' => '/beaches/'],
                                    ['label' => 'Things to do', 'url' => '/activities/'],
                                    ['label' => 'Hotels & stays', 'url' => '/hotels-phuket/'],
                                    ['label' => 'Restaurants', 'url' => '/restaurants-phuket/'],
                                    ['label' => 'Cities & areas', 'url' => '/cities/'],
                                ] as $link)
                                    <li>
                                        <a href="{{ $link['url'] }}" class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 font-ui text-sm font-medium text-brand-800 transition hover:bg-brand-50 hover:text-brand-600">
                                            {{ $link['label'] }} <i class="fa-solid fa-arrow-right text-[10px] text-accent" aria-hidden="true"></i>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                            <h2 class="font-display text-lg font-bold text-brand-900">Need a hand planning?</h2>
                            <p class="mt-2 text-[15px] leading-relaxed text-slate-600">Put the whole trip together with the complete guide, or get in touch with a question.</p>
                            <div class="mt-4 flex flex-col gap-2">
                                <a href="/complete-guide-phuket/" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Complete Phuket guide</a>
                                <a href="/contact/" class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-200 px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-white">Contact us</a>
                            </div>
                        </div>
                        @include('partials.advertise-cta', ['variant' => 'card'])
                        <x-banner placement="sidebar" class="mb-5" />
                        <x-ad placement="sidebar" />
                    </aside>
                </div>
                @include('partials.faqs', ['faqs' => $page->faqs])
            @endif
        </x-container>
    </article>
@endsection
