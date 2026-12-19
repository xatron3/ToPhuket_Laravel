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
    $navBase = 'flex items-center gap-3 rounded-xl px-3 py-2 font-ui text-[13px] font-medium transition';
    $navActive = 'bg-white/10 text-white';
    $navIdle = 'text-brand-100/80 hover:bg-white/5 hover:text-white';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('site.name') }} Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;600;700&family=Roboto+Slab:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-[15px] leading-relaxed text-slate-700 antialiased">
<div class="min-h-screen lg:flex">
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 hidden w-64 flex-col overflow-y-auto bg-brand-900 text-brand-100 shadow-lift lg:sticky lg:top-0 lg:flex lg:h-screen lg:shrink-0">
        <div class="flex items-center justify-between gap-2 px-5 py-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-card text-lg font-bold tracking-tight text-white">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-accent text-white"><i class="fa-solid fa-umbrella-beach text-sm" aria-hidden="true"></i></span>
                {{ config('site.name') }} <span class="font-ui text-[10px] font-semibold uppercase tracking-widest text-sand">Admin</span>
            </a>
            <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-brand-100 transition hover:bg-white/10 lg:hidden" data-sidebar-toggle aria-label="Toggle menu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="flex-1 space-y-6 px-4 pb-6" aria-label="Admin navigation">
            <div class="space-y-1">
                <a href="{{ route('admin.dashboard') }}" class="{{ $navBase }} {{ $routeName === 'admin.dashboard' ? $navActive : $navIdle }}">
                    <i class="fa-solid fa-gauge-high w-4 text-center text-xs" aria-hidden="true"></i> Dashboard
                </a>
            </div>

            <div>
                <p class="mb-2 px-3 font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-300">Content</p>
                <div class="space-y-1">
                    @foreach(\App\Models\Content::TYPE_LABELS as $type => $label)
                        <a href="{{ route('admin.contents.index', $type) }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.contents.') && $activeType === $type ? $navActive : $navIdle }}">
                            <i class="fa-solid {{ $typeIcons[$type] ?? 'fa-file' }} w-4 text-center text-xs" aria-hidden="true"></i> {{ $label }}
                        </a>
                    @endforeach
                    <a href="{{ route('admin.monthly-guide.edit') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.monthly-guide.') ? $navActive : $navIdle }}">
                        <i class="fa-solid fa-calendar-days w-4 text-center text-xs" aria-hidden="true"></i> Monthly guide
                    </a>
                    <a href="{{ route('admin.hotels.import') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.hotels.') ? $navActive : $navIdle }}">
                        <i class="fa-solid fa-wand-magic-sparkles w-4 text-center text-xs" aria-hidden="true"></i> Hotel prompt import
                    </a>
                    <a href="{{ route('admin.push.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.push.') ? $navActive : $navIdle }}">
                        <i class="fa-solid fa-cloud-arrow-up w-4 text-center text-xs" aria-hidden="true"></i> Push to live
                    </a>
                </div>
            </div>

            <div>
                <p class="mb-2 px-3 font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-300">Library</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.media.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.media.') ? $navActive : $navIdle }}"><i class="fa-solid fa-images w-4 text-center text-xs" aria-hidden="true"></i> Media</a>
                    <a href="{{ route('admin.terms.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.terms.') ? $navActive : $navIdle }}"><i class="fa-solid fa-tags w-4 text-center text-xs" aria-hidden="true"></i> Categories &amp; tags</a>
                    <a href="{{ route('admin.redirects.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.redirects.') ? $navActive : $navIdle }}"><i class="fa-solid fa-arrows-turn-right w-4 text-center text-xs" aria-hidden="true"></i> Redirects</a>
                    <a href="{{ route('admin.submissions.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.submissions.') ? $navActive : $navIdle }}"><i class="fa-solid fa-inbox w-4 text-center text-xs" aria-hidden="true"></i> Messages</a>
                    <a href="{{ route('admin.affiliate.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.affiliate.') ? $navActive : $navIdle }}"><i class="fa-solid fa-link w-4 text-center text-xs" aria-hidden="true"></i> Affiliate links</a>
                </div>
            </div>

            <div>
                <p class="mb-2 px-3 font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-300">Advertise</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.advertise.orders.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.advertise.orders.') ? $navActive : $navIdle }}"><i class="fa-solid fa-receipt w-4 text-center text-xs" aria-hidden="true"></i> Ad orders</a>
                    <a href="{{ route('admin.advertise.banners.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.advertise.banners.') ? $navActive : $navIdle }}"><i class="fa-solid fa-rectangle-ad w-4 text-center text-xs" aria-hidden="true"></i> Banners</a>
                    <a href="{{ route('admin.advertise.products.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.advertise.products.') ? $navActive : $navIdle }}"><i class="fa-solid fa-tags w-4 text-center text-xs" aria-hidden="true"></i> Products &amp; pricing</a>
                </div>
            </div>

            <div>
                <p class="mb-2 px-3 font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-300">Site</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.settings.edit') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.settings.') ? $navActive : $navIdle }}"><i class="fa-solid fa-gear w-4 text-center text-xs" aria-hidden="true"></i> Site settings</a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.users.') ? $navActive : $navIdle }}"><i class="fa-solid fa-user-pen w-4 text-center text-xs" aria-hidden="true"></i> Users &amp; authors</a>
                    <a href="{{ route('admin.profile.edit') }}" class="{{ $navBase }} {{ str_starts_with($routeName, 'admin.profile.') ? $navActive : $navIdle }}"><i class="fa-solid fa-id-card w-4 text-center text-xs" aria-hidden="true"></i> My profile</a>
                </div>
            </div>
        </nav>

        <div class="border-t border-white/10 px-5 py-4">
            <p class="truncate font-ui text-xs font-semibold text-white">{{ auth()->user()?->name }}</p>
            <p class="truncate text-[11px] text-brand-200">{{ auth()->user()?->email }}</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-40 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-brand-900 transition hover:border-brand-300 hover:bg-brand-50 lg:hidden" data-sidebar-toggle aria-label="Open navigation">
                    <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
                </button>
                <div class="min-w-0">
                    <p class="font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-brand-600">Admin</p>
                    <h1 class="truncate font-display text-lg font-bold leading-tight text-brand-900">@yield('title', 'Dashboard')</h1>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-brand-200 px-3 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50 sm:px-4">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i>
                    <span class="hidden sm:inline">View site</span>
                    <span class="sr-only sm:hidden">View site</span>
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-900 px-4 py-2 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                        <i class="fa-solid fa-arrow-right-from-bracket text-[11px]" aria-hidden="true"></i> <span class="hidden sm:inline">Sign out</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @include('admin.partials.flash')
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 px-4 py-4 text-center font-ui text-[11px] text-slate-400 sm:px-6">
            {{ config('site.name') }} admin &middot; {{ date('Y') }}
        </footer>
    </div>
</div>

@include('admin.partials.media-picker-modal')
</body>
</html>