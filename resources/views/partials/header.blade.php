@php
    $topbarLinks = \App\Support\Navigation::topbar();
    $primaryNavigation = \App\Support\Navigation::primary();
    $logo = \App\Support\Site::logo();
@endphp

<header class="site-header sticky top-0 z-50 bg-white shadow-[0_2px_12px_rgba(4,56,74,0.06)]">
    <div class="bg-brand-900 text-white">
        <x-container class="flex h-10 items-center justify-end gap-4 sm:justify-between">
            <nav aria-label="Top bar" class="hidden min-w-0 sm:block">
                <ul class="flex flex-wrap items-center gap-x-5 gap-y-1 font-ui text-[12px] font-medium sm:text-[13px]">
                    @foreach($topbarLinks as $link)
                        <li>
                            <a href="{{ $link['url'] }}" class="text-white/80 transition hover:text-sand">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <ul class="flex shrink-0 items-center gap-1.5">
                @foreach(\App\Support\Site::social() as $social)
                    <li>
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}" class="inline-flex h-7 w-7 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-sand">
                            <i class="fa-brands fa-{{ $social['icon'] }} text-[13px]" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-container>
    </div>

    <div class="border-b border-slate-200/80 bg-white/95 backdrop-blur">
        <x-container class="relative flex h-20 items-center justify-between gap-4 xl:gap-6">
            <a class="flex shrink-0 items-center gap-2" href="/" aria-label="{{ \App\Support\Site::name() }} home">
                @if($logo['url'])
                    <img src="{{ $logo['url'] }}" alt="{{ $logo['alt'] }}" class="h-11 w-auto">
                @else
                    <span class="font-card text-2xl font-bold tracking-tight text-brand-900">{{ \App\Support\Site::name() }}</span>
                @endif
            </a>

            <nav id="main-nav" class="absolute left-0 right-0 top-full z-50 hidden max-h-[calc(100vh-8rem)] w-full overflow-y-auto overscroll-contain border-t border-slate-200 bg-white px-4 pb-6 pt-3 shadow-lift sm:px-6 lg:static lg:block lg:max-h-none lg:w-auto lg:flex-1 lg:overflow-visible lg:border-0 lg:p-0 lg:shadow-none" aria-label="Primary navigation">
                @include('partials.navigation', ['navigation' => $primaryNavigation])
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('planner.index') }}" aria-label="Trip planner" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-accent text-white transition hover:bg-accent-dark md:hidden">
                    <i class="fa-solid fa-route text-sm" aria-hidden="true"></i>
                </a>
                <a href="{{ route('planner.index') }}" class="hidden h-10 items-center gap-1.5 rounded-full bg-accent px-4 font-card text-[13px] font-semibold text-white shadow-sm transition hover:bg-accent-dark md:inline-flex">
                    <i class="fa-solid fa-route text-xs" aria-hidden="true"></i> Plan a trip
                </a>
                <a href="/search" aria-label="Search" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-900 transition hover:bg-brand-600 hover:text-white">
                    <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                </a>
                @auth
                    <a href="{{ route('account.index') }}" aria-label="My account" class="inline-flex h-10 items-center gap-2 rounded-full border border-slate-200 bg-white py-1.5 pl-1.5 pr-3 text-brand-900 transition hover:border-brand-300 hover:bg-brand-50">
                        @if(auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar->url('thumbnail') }}" alt="" width="28" height="28" class="h-7 w-7 rounded-full object-cover">
                        @else
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 font-ui text-[11px] font-semibold text-white">{{ auth()->user()->initials() }}</span>
                        @endif
                        <span class="hidden font-ui text-[13px] font-semibold sm:inline">{{ auth()->user()->firstName() }}</span>
                    </a>
                @else
                    <a href="{{ route('account.login') }}" aria-label="Sign in" class="inline-flex h-10 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 font-ui text-[13px] font-semibold text-brand-900 transition hover:border-brand-300 hover:bg-brand-50">
                        <i class="fa-regular fa-user text-sm" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Sign in</span>
                    </a>
                @endauth
                <button class="nav-toggle inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-brand-900 transition hover:border-brand-300 hover:bg-brand-50 lg:hidden" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="main-nav">
                    <i class="fa-solid fa-bars text-base" aria-hidden="true"></i>
                </button>
            </div>
        </x-container>
    </div>
</header>
