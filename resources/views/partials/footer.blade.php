@php
    $logo = \App\Support\Site::logo();
    $footer = config('site.footer');
    $footerCities = \App\Models\City::query()->published()->ordered()->limit(5)->get();
    $quickLinks = $footer['quick_links'];
    if (! collect($quickLinks)->contains(fn ($link) => ($link['url'] ?? '') === '/authors/')) {
        $quickLinks[] = ['label' => 'Our Writers', 'url' => '/authors/'];
    }
    if (! collect($quickLinks)->contains(fn ($link) => ($link['url'] ?? '') === '/advertise/')) {
        $quickLinks[] = ['label' => 'Advertise', 'url' => '/advertise/'];
    }
    if (! collect($quickLinks)->contains(fn ($link) => ($link['url'] ?? '') === '/trip-planner/')) {
        $quickLinks[] = ['label' => 'Trip Planner', 'url' => '/trip-planner/'];
    }
@endphp

<footer class="site-footer bg-gray-900 text-sm text-gray-400">
    <x-container class="py-14">
        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-4">
                <a href="/" class="inline-block" aria-label="{{ \App\Support\Site::name() }} home">
                    @if($logo['url'])
                        <img src="{{ $logo['url'] }}" alt="{{ $logo['alt'] }}" class="h-8 w-auto brightness-0 invert">
                    @else
                        <span class="font-card text-2xl font-bold text-white">{{ \App\Support\Site::name() }}</span>
                    @endif
                </a>
                <p class="max-w-xs leading-relaxed text-gray-400">{{ \App\Support\Site::tagline() }}</p>
                <p class="max-w-xs text-[13px] leading-relaxed text-gray-500">{{ $footer['about'] }}</p>
                <ul class="mt-1 flex items-center gap-2.5">
                    @foreach(\App\Support\Site::social() as $social)
                        <li>
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/5 text-gray-300 transition hover:bg-accent hover:text-white">
                                <i class="fa-brands fa-{{ $social['icon'] }} text-sm" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="mb-4 font-ui text-xs font-semibold uppercase tracking-widest text-white">Popular Guides</h3>
                <ul class="flex flex-col gap-2">
                    @foreach($footer['guides'] as $link)
                        <li><a href="{{ $link['url'] }}" class="transition hover:text-accent">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="mb-4 font-ui text-xs font-semibold uppercase tracking-widest text-white">Explore Areas</h3>
                <ul class="flex flex-col gap-2">
                    @foreach($footerCities as $city)
                        <li><a href="{{ $city->urlPath() }}" class="transition hover:text-accent">{{ $city->title }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="mb-4 font-ui text-xs font-semibold uppercase tracking-widest text-white">Company</h3>
                <ul class="flex flex-col gap-2">
                    @foreach($quickLinks as $link)
                        <li><a href="{{ $link['url'] }}" class="transition hover:text-accent">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="mt-10">
            @include('partials.advertise-cta', ['variant' => 'footer'])
        </div>
    </x-container>

    <div class="border-t border-white/10">
        <x-container class="flex flex-col items-center justify-between gap-3 py-5 sm:flex-row">
            <p class="text-xs text-gray-500">&copy; {{ date('Y') }} {{ \App\Support\Site::name() }}. All rights reserved.</p>
            <p class="text-xs text-gray-500">Independent Phuket travel guide — beaches, food, stays &amp; things to do.</p>
        </x-container>
    </div>
</footer>
