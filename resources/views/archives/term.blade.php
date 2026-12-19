@extends('layouts.app')

@section('content')
    <section class="border-b border-slate-200 bg-brand-50/70">
        <x-container class="py-9 sm:py-12">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs])
            <p class="mt-5 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ $term->taxonomyLabel() }}</p>
            <h1 class="mt-2 font-display text-3xl font-bold leading-tight text-brand-900 sm:text-4xl">{{ $term->name }}</h1>
            @if($term->description)
                <div class="entry-content mt-4 max-w-3xl">{!! $term->description !!}</div>
            @endif
        </x-container>
    </section>

    <x-container class="py-10">
        @if($posts->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="font-card text-lg font-semibold text-brand-900">No articles found yet</p>
                <p class="mt-1 text-slate-500">There is nothing published in this collection at the moment.</p>
                <a href="/" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Back to the homepage</a>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($posts as $item)
                    @if($item->type === 'post')
                        @include('partials.cards.blog', ['item' => $item])
                    @else
                        @include('partials.cards.card', ['item' => $item, 'showType' => true])
                    @endif
                    @if($loop->iteration === 3)
                        <x-ad placement="in_feed" class="my-2 sm:col-span-2 lg:col-span-3" />
                    @endif
                @endforeach
            </div>
        @endif
    </x-container>
@endsection
