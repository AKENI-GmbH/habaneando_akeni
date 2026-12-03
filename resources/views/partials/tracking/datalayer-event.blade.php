{{--
    Schickt genau ein dataLayer-Event an GTM.
    Aufruf: @include('partials.tracking.datalayer-event', ['payload' => ['event' => '…', …]])
    Nur nach erfolgreicher Buchung einbinden und nur beim ersten Aufruf
    (die Komponente entscheidet das). KEINE personenbezogenen Daten übergeben.
    Kein Cookiebot-Blocking nötig: ein dataLayer-Push setzt keine Cookies,
    GTM prüft die Einwilligung selbst (Consent Mode).
--}}
<script data-cookieconsent="ignore">
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(@json($payload));
</script>
