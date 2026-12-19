@if(!empty($seo))
    <title>{{ $seo->title }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <meta name="robots" content="{{ $seo->robots }}">
    <link rel="canonical" href="{{ $seo->canonical }}">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="{{ $seo->ogType }}">
    <meta property="og:title" content="{{ $seo->ogTitle ?: $seo->title }}">
    <meta property="og:description" content="{{ $seo->ogDescription ?: $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:site_name" content="{{ \App\Support\Site::name() }}">
    @if($seo->ogImage)
        <meta property="og:image" content="{{ $seo->ogImage }}">
    @endif
    <meta name="twitter:card" content="{{ $seo->twitterCard }}">
    <meta name="twitter:title" content="{{ $seo->ogTitle ?: $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->ogDescription ?: $seo->description }}">
    @if($seo->ogImage)
        <meta name="twitter:image" content="{{ $seo->ogImage }}">
    @endif
    @if(!empty($seo->schema))
        <script type="application/ld+json">{!! $seo->jsonLd() !!}</script>
    @endif
@endif
