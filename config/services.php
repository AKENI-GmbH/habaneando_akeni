<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailjet' => [
        'key' => env('MAILJET_APIKEY'),
        'secret' => env('MAILJET_APISECRET'),
    ],
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.eu.mailgun.net '),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    /*
    | Stripe für Einmalzahlungen (Kurse, Events, Probestunde). Das Abomodell nutzt eigene
    | Keys: config('abo.stripe.*') mit ABO_STRIPE_KEY/_SECRET/_WEBHOOK_SECRET.
    */
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | Google reCAPTCHA v3 für Formulare. Ohne Keys ist die Prüfung aus. Lädt im Browser erst nach der Marketing-Zustimmung
    | (Cookiebot); ohne Zustimmung schützen Fangfeld und Begrenzung der Versuche (App\Traits\Formularschutz).
    | schwelle: 0.0 = sicher ein Bot, 1.0 = sicher ein Mensch. Anfragen darunter werden abgelehnt.
    */
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret' => env('RECAPTCHA_SECRET_KEY'),
        'schwelle' => (float) env('RECAPTCHA_SCHWELLE', 0.3),
    ],

    /*
    | Tracking (Google Tag Manager / Google Ads)
    | gtm_id:      GTM-Container; leer setzen (GTM_ID=) schaltet GTM ab.
    | legacy_gtag: Altes, direkt eingebautes gtag (AW-18587260157) inkl. der
    |              bestehenden Probestunden-Conversion. Erst auf false setzen,
    |              wenn das Google-Ads-Tag in GTM eingerichtet und getestet ist,
    |              sonst wird doppelt gezählt bzw. gar nicht gemessen.
    | cmp_via_gtm: Cookie-Banner (Cookiebot), Meta-Pixel und Google Ads kommen aus dem GTM statt aus dem Code.
    |              Erst auf true setzen, wenn der GTM-Container fertig und veröffentlicht ist
    |              (docs/tracking/GTM-ANLEITUNG.md). Braucht gtm_id, sonst bleibt alles im Code.
    */
    'tracking' => [
        'gtm_id' => env('GTM_ID', 'GTM-TBVND5MR'),
        'legacy_gtag' => (bool) env('TRACKING_LEGACY_GTAG', true),
        'cmp_via_gtm' => (bool) env('TRACKING_CMP_VIA_GTM', false),
        'google_ads_id' => 'AW-18587260157',
    ],

];
