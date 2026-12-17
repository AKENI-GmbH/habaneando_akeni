@php $cmpViaGtm = config('services.tracking.cmp_via_gtm') && config('services.tracking.gtm_id'); @endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">

    {{-- Consent-Mode-Default + Google Tag Manager: muss vor allem anderen stehen --}}
    @include('partials.tracking.head')

    {{-- Cookie-Banner, Ads-Tag und Meta-Pixel kommen entweder von hier oder aus dem GTM, nie von beiden (TRACKING_CMP_VIA_GTM). --}}
    @unless ($cmpViaGtm)
    <!-- Cookiebot -->
    <script id="Cookiebot" src="https://consent.cookiebot.com/uc.js" data-cbid="068f8454-d3b3-4ce1-96a8-15597bb068ab"
        data-blockingmode="manual" type="text/javascript"></script>

    {{-- ALT: direkt eingebautes Google-Ads-Tag. Wird abgeschaltet über TRACKING_LEGACY_GTAG=false,
         sobald das Ads-Tag in GTM läuft (siehe config/services.php → tracking.legacy_gtag). --}}
    @if (config('services.tracking.legacy_gtag'))
    <!-- Google tag (gtag.js) -->
    <script type="text/plain" data-cookieconsent="marketing" async
        src="https://www.googletagmanager.com/gtag/js?id=AW-18587260157"></script>
    <script type="text/plain" data-cookieconsent="marketing">
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'AW-18587260157');
    </script>
    @endif
    @endunless

    <title>{{ config('app.name', 'Habaneando') }} @yield('title')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!--[if IE]><meta http-equiv='X-UA-Compatible' content='IE=edge,chrome=1'><![endif]-->

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @yield('css')

    @unless ($cmpViaGtm)
    <!-- Meta Pixel Code (lädt erst nach Einwilligung in Marketing-Cookies) -->
    <script type="text/plain" data-cookieconsent="marketing">
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '943019884932462');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=943019884932462&ev=PageView&noscript=1"
    /></noscript>
    <!-- End Meta Pixel Code -->
    @endunless
</head>

<body>
    @include('partials.tracking.body')
    <livewire:frontendTopNavigation />
    {{ $slot }}
    <x-contact />
    <x-footer />

    @livewireScripts

    @yield('js')
</body>

</html>
