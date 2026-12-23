<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.google-tag')
    @include('partials.favicon')
    @include('partials.seo', ['seo' => $seo ?? null])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Montserrat:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@400;500;600;700&family=Roboto+Slab:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    @if(\App\Support\Ads::enabled())
        <link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>
        <meta name="google-adsense-account" content="{{ \App\Support\Ads::client() }}">
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ \App\Support\Ads::client() }}" crossorigin="anonymous"></script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="site bg-white font-sans text-slate-700 antialiased @yield('body-class')">
    <a class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white" href="#main">Skip to content</a>
    @include('partials.header')

    @php $headerBanner = \App\Support\Advertise::bannerForPlacement('header'); @endphp
    @if($headerBanner)
        <div class="border-b border-slate-200 bg-white py-4" data-banner-region="header">
            <x-container>
                <x-banner placement="header" :banner="$headerBanner" />
            </x-container>
        </div>
    @endif

    <main id="main" class="site-main">
        @yield('content')
    </main>

    @php $footerBanner = \App\Support\Advertise::bannerForPlacement('footer'); @endphp
    @if($footerBanner)
        <div class="border-t border-slate-200 bg-white py-6" data-banner-region="footer">
            <x-container>
                <x-banner placement="footer" :banner="$footerBanner" />
            </x-container>
        </div>
    @endif

    @if(\App\Support\Ads::has('footer'))
        <div class="border-t border-slate-200 bg-white py-8">
            <x-container>
                <x-ad placement="footer" />
            </x-container>
        </div>
    @endif

    @include('partials.footer')
    @stack('scripts')
</body>
</html>
