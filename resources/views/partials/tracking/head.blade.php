{{--
    Tracking-Kopf: MUSS ganz oben im <head> stehen, vor Cookiebot.
    1. Google Consent Mode v2 – Standard: alles abgelehnt, bis Cookiebot die Zustimmung meldet.
    2. Google Tag Manager (ID aus config/services.php → tracking.gtm_id).
    Cookiebot läuft im manuellen Modus; data-cookieconsent="ignore" sorgt dafür,
    dass diese Scripts nie von Cookiebot blockiert werden. Die Einwilligung
    regelt GTM selbst über den Consent Mode.
--}}
<script data-cookieconsent="ignore">
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'denied',
        functionality_storage: 'denied',
        personalization_storage: 'denied',
        security_storage: 'granted',
        wait_for_update: 500
    });
    gtag('set', 'ads_data_redaction', true);
    gtag('set', 'url_passthrough', false);
</script>
@if (config('services.tracking.gtm_id'))
    @if (config('services.tracking.cmp_via_gtm'))
    {{-- Signal an den GTM: Cookiebot und Meta-Pixel dürfen dort laufen. Ohne dieses Signal bleiben sie im GTM aus,
         damit nie beide Varianten gleichzeitig laden (Variable „Schalter Banner über GTM“, docs/tracking/GTM-ANLEITUNG.md). --}}
    <script data-cookieconsent="ignore">window.cmpViaGtm = true;</script>
    @endif
    <!-- Google Tag Manager -->
    <script data-cookieconsent="ignore">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',@json(config('services.tracking.gtm_id')));</script>
    <!-- End Google Tag Manager -->
@endif
