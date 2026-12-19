@php
    $seo = $seo ?? \App\Services\SeoBuilder::notFound();
@endphp

@extends('layouts.app')

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <x-container class="relative py-20 text-center sm:py-28">
            <div class="mx-auto max-w-2xl">
                <p class="font-script text-4xl text-sand">Oops</p>
                <p class="mt-2 font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">Error 404</p>
                <h1 class="mt-2 font-display text-4xl font-bold text-white sm:text-5xl">Page not found</h1>
                <p class="mt-4 text-lg leading-relaxed text-brand-50/90">The page you were looking for does not exist. Try searching or head back to the homepage.</p>
                <div class="mt-8 flex justify-center [&_input]:border-0 [&_input]:shadow-lift">
                    @include('partials.search-form')
                </div>
                <a class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-7 py-3 font-card text-sm font-medium text-brand-800 transition hover:-translate-y-0.5 hover:bg-sand hover:text-brand-900" href="/">
                    <i class="fa-solid fa-house text-xs" aria-hidden="true"></i> Back home
                </a>
            </div>
        </x-container>
    </section>
@endsection
