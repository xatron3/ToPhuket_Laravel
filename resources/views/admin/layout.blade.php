@php
    $routeName = request()->route()?->getName() ?? '';
    $activeType = request()->route('type');
    $typeIcons = [
        'page' => 'fa-file-lines',
        'post' => 'fa-newspaper',
        'beach' => 'fa-umbrella-beach',
        'activity' => 'fa-compass',
        'city' => 'fa-location-dot',
        'club' => 'fa-martini-glass-citrus',
        'hotel' => 'fa-bed',
        'restaurant' => 'fa-utensils',
    ];
    $typeOrder = ['page', 'post', 'hotel', 'restaurant', 'activity', 'beach', 'city', 'club'];
    $typeLabels = \App\Models\Content::TYPE_LABELS;
    $navCounts = $adminNavCounts ?? ['content' => [], 'messages' => 0];
    $counts = $navCounts['content'] ?? [];
    $messageCount = (int) ($navCounts['messages'] ?? 0);
    $pendingReviews = (int) ($navCounts['pending_reviews'] ?? 0);
    $missingCount = (int) ($navCounts['not_found'] ?? 0);
    $groupLabel = 'px-3 pb-1 pt-5 font-ui text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('site.name') }} Admin</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;600;700&family=Roboto+Slab:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-[15px] leading-relaxed text-slate-700 antialiased">
<a href="#admin-main" class="sr-only rounded-full bg-brand-900 px-4 py-2 font-ui text-xs font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70]">Skip to content</a>

<div class="min-h-screen lg:flex">
    <div class="fixed inset-0 z-40 hidden bg-brand-950/50 backdrop-blur-sm lg:hidden" data-sidebar-overlay aria-hidden="true"></div>

    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[86vw] -translate-x-full flex-col border-r border-slate-200 bg-white shadow-lift transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:shrink-0 lg:translate-x-0 lg:shadow-none" aria-label="Admin navigation">
        <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-slate-100 px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-900 text-sand shadow-sm">
                    <i class="fa-solid fa-umbrella-beach text-sm" aria-hidden="true"></i>
                </span>
                <span class="min-w-0">
                    <span class="block truncate font-card text-[15px] font-bold leading-tight tracking-tight text-brand-900">{{ config('site.name') }}</span>
                    <span class="block font-ui text-[10px] font-semibold uppercase tracking-[0.16em] text-brand-600">Admin workspace</span>
                </span>
            </a>
            <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 lg:hidden" data-sidebar-toggle aria-label="Close navigation">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overscroll-contain px-3 pb-4" aria-label="Admin sections">
            <div class="pt-3">
                <x-admin.nav-link :href="route('admin.dashboard')" icon="fa-gauge-high" :active="$routeName === 'admin.dashboard'">Dashboard</x-admin.nav-link>
            </div>

            <p class="{{ $groupLabel }}">Content</p>
            <div class="space-y-0.5">
                @foreach($typeOrder as $type)
                    @if(isset($typeLabels[$type]))
                        <x-admin.nav-link
                            :href="route('admin.contents.index', $type)"
                            :icon="$typeIcons[$type] ?? 'fa-file'"
                            :active="str_starts_with($routeName, 'admin.contents.') && $activeType === $type"
                            :badge="(string) (int) ($counts[$type] ?? 0)"
                        >{{ $typeLabels[$type] }}</x-admin.nav-link>
                    @endif
                @endforeach
            </div>

            <p class="{{ $groupLabel }}">Publishing</p>
            <div class="space-y-0.5">
                <x-admin.nav-link :href="route('admin.monthly-guide.edit')" icon="fa-calendar-days" :active="str_starts_with($routeName, 'admin.monthly-guide.')">Monthly guide</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.hotels.import')" icon="fa-wand-magic-sparkles" :active="str_starts_with($routeName, 'admin.hotels.')">Hotel prompt import</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.push.index')" icon="fa-cloud-arrow-up" :active="str_starts_with($routeName, 'admin.push.')">Push to live</x-admin.nav-link>
            </div>

            <p class="{{ $groupLabel }}">Library</p>
            <div class="space-y-0.5">
                <x-admin.nav-link :href="route('admin.media.index')" icon="fa-images" :active="str_starts_with($routeName, 'admin.media.')">Media</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.terms.index')" icon="fa-tags" :active="str_starts_with($routeName, 'admin.terms.')">Categories &amp; tags</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.redirects.index')" icon="fa-arrows-turn-right" :active="str_starts_with($routeName, 'admin.redirects.')">Redirects</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.not-found.index')" icon="fa-link-slash" :active="str_starts_with($routeName, 'admin.not-found.')" :badge="$missingCount > 0 ? (string) $missingCount : null">404 log</x-admin.nav-link>
            </div>

            <p class="{{ $groupLabel }}">Audience</p>
            <div class="space-y-0.5">
                <x-admin.nav-link :href="route('admin.submissions.index')" icon="fa-inbox" :active="str_starts_with($routeName, 'admin.submissions.')" :badge="$messageCount > 0 ? (string) $messageCount : null">Messages</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.reviews.index')" icon="fa-star" :active="str_starts_with($routeName, 'admin.reviews.') && ! str_starts_with($routeName, 'admin.reviews.google.')" :badge="$pendingReviews > 0 ? (string) $pendingReviews : null">Reviews</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.reviews.google.index')" icon="fa-brands fa-google" :active="str_starts_with($routeName, 'admin.reviews.google.')">Google reviews</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.users.index')" icon="fa-user-pen" :active="str_starts_with($routeName, 'admin.users.')">Users &amp; members</x-admin.nav-link>
            </div>

            <p class="{{ $groupLabel }}">Advertising</p>
            <div class="space-y-0.5">
                <x-admin.nav-link :href="route('admin.advertise.orders.index')" icon="fa-receipt" :active="str_starts_with($routeName, 'admin.advertise.orders.')">Ad orders</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.advertise.banners.index')" icon="fa-rectangle-ad" :active="str_starts_with($routeName, 'admin.advertise.banners.')">Banners</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.advertise.products.index')" icon="fa-tags" :active="str_starts_with($routeName, 'admin.advertise.products.')">Products &amp; pricing</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.affiliate.index')" icon="fa-link" :active="str_starts_with($routeName, 'admin.affiliate.')">Affiliate links</x-admin.nav-link>
            </div>

            <p class="{{ $groupLabel }}">Administration</p>
            <div class="space-y-0.5">
                <x-admin.nav-link :href="route('admin.settings.edit')" icon="fa-gear" :active="str_starts_with($routeName, 'admin.settings.')">Site settings</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.profile.edit')" icon="fa-id-card" :active="str_starts_with($routeName, 'admin.profile.')">My profile</x-admin.nav-link>
            </div>
        </nav>

        <div class="shrink-0 border-t border-slate-100 p-3">
            <div class="rounded-2xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200/70">
                <div class="flex items-center gap-2.5">
                    @if(auth()->user()?->avatar)
                        <img src="{{ auth()->user()->avatar->url('thumbnail') }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                    @else
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 font-ui text-xs font-semibold text-white">{{ auth()->user()?->initials() }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-ui text-xs font-semibold text-brand-900">{{ auth()->user()?->name }}</p>
                        <p class="truncate text-[11px] text-slate-500">{{ auth()->user()?->email }}</p>
                    </div>
                </div>
                <div class="mt-2.5 flex items-center gap-1.5">
                    <a href="{{ route('admin.profile.edit') }}" class="flex-1 rounded-xl bg-white px-2.5 py-1.5 text-center font-ui text-[11px] font-semibold text-brand-700 ring-1 ring-inset ring-slate-200 transition hover:bg-brand-50">My profile</a>
                    <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-white px-2.5 py-1.5 font-ui text-[11px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-200 transition hover:bg-rose-50 hover:text-rose-600">Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-brand-900 transition hover:border-brand-300 hover:bg-brand-50 lg:hidden" data-sidebar-toggle aria-label="Open navigation" aria-expanded="false" aria-controls="admin-sidebar">
                    <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
                </button>
                <nav class="min-w-0" aria-label="Breadcrumb">
                    <ol class="flex min-w-0 items-center gap-1.5 text-sm">
                        <li class="shrink-0">
                            <a href="{{ route('admin.dashboard') }}" class="font-ui text-xs font-medium text-slate-400 transition hover:text-brand-700">Admin</a>
                        </li>
                        <li class="shrink-0 text-slate-300" aria-hidden="true"><i class="fa-solid fa-chevron-right text-[8px]"></i></li>
                        <li class="min-w-0 truncate">
                            <span class="font-ui text-xs font-semibold text-brand-900">@hasSection('breadcrumb')@yield('breadcrumb')@else @yield('title', 'Dashboard')@endif</span>
                        </li>
                    </ol>
                </nav>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                    <span class="hidden sm:inline">View site</span>
                    <span class="sr-only sm:hidden">View site</span>
                </a>
            </div>
        </header>

        <main id="admin-main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto w-full max-w-[1400px] space-y-6">
                @include('admin.partials.flash')
                @yield('content')
            </div>
        </main>

        <footer class="border-t border-slate-200/80 px-4 py-4 text-center font-ui text-[11px] text-slate-400 sm:px-6">
            {{ config('site.name') }} admin &middot; {{ date('Y') }}
        </footer>
    </div>
</div>

@include('admin.partials.media-picker-modal')
</body>
</html>

