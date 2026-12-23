@if(\App\Support\Analytics::enabled())
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ \App\Support\Analytics::googleTagId() }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ \App\Support\Analytics::googleTagId() }}');
    </script>
@endif
