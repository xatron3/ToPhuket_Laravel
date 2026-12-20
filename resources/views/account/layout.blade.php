@extends('layouts.app')

@section('content')
    @php
        $navItems = [
            ['route' => 'account.index', 'label' => 'Overview', 'icon' => 'fa-gauge-high'],
            ['route' => 'account.trips.index', 'label' => 'My trips', 'icon' => 'fa-route'],
            ['route' => 'account.favorites', 'label' => 'Favorites', 'icon' => 'fa-heart'],
            ['route' => 'account.reviews', 'label' => 'My reviews', 'icon' => 'fa-star'],
        ];
        $activeRoute = request()->route()?->getName();
    @endphp

    <section class="relative isolate overflow-hidden bg-brand-900 text-white">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <x-container class="relative py-9 sm:py-11">
            @include('partials.breadcrumbs', ['items' => $seo->breadcrumbs ?? [], 'tone' => 'dark'])
            <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <p class="font-ui text-xs font-semibold uppercase tracking-[0.18em] text-sand">My ToPhuket</p>
                    <h1 class="mt-2 font-display text-3xl font-bold leading-tight text-white sm:text-4xl">@yield('account-title', 'My account')</h1>
                    <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-brand-50/90">@yield('account-subtitle', 'Your saved places, reviews and account settings.')</p>
                </div>
                <div class="flex items-center gap-2.5">
                    @if(auth()->user()->avatar)
                        <img src="{{ auth()->user()->avatar->url('thumbnail') }}" alt="" width="40" height="40" class="h-10 w-10 rounded-full object-cover">
                    @else
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 font-ui text-xs font-semibold text-white">{{ auth()->user()->initials() }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate font-ui text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-brand-100/80">{{ auth()->user()->email }}</p>
                    </div>
                </div>
            </div>
            <nav class="mt-6 flex flex-wrap items-center gap-2" aria-label="Account navigation">
                @foreach($navItems as $item)
                    <a href="{{ route($item['route']) }}" @if($activeRoute === $item['route'] || ($item['route'] === 'account.trips.index' && str_starts_with((string) $activeRoute, 'account.trips.')) ) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full px-4 py-2 font-card text-sm font-medium transition {{ $activeRoute === $item['route'] || ($item['route'] === 'account.trips.index' && str_starts_with((string) $activeRoute, 'account.trips.')) ? 'bg-white text-brand-900' : 'border border-white/20 bg-white/10 text-white hover:bg-white/20' }}">
                        <i class="fa-solid {{ $item['icon'] }} text-[12px]" aria-hidden="true"></i> {{ $item['label'] }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('account.logout') }}" class="inline-flex">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-white/20 px-4 py-2 font-card text-sm font-medium text-white/90 transition hover:bg-white/10">
                        <i class="fa-solid fa-arrow-right-from-bracket text-[12px]" aria-hidden="true"></i> Sign out
                    </button>
                </form>
            </nav>
        </x-container>
    </section>

    <x-container class="py-10 lg:py-12">
        @if(session('status'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[15px] text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[15px] text-rose-800" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[15px] text-rose-800" role="alert">
                Please check the highlighted fields and try again.
            </div>
        @endif
        @yield('account-content')
    </x-container>
@endsection
