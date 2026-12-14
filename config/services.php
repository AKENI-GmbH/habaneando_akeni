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
    | Stripe. Neuer Code liest die Keys nur hierüber (config('services.stripe.*')),
    | nie per env() – sonst funktioniert es nach `php artisan config:cache` nicht mehr.
    | Lokal: Sandbox-Keys (pk_test_/sk_test_), Webhook-Secret aus `stripe listen`.
    */
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | Tracking (Google Tag Manager / Google Ads)
    | gtm_id:      GTM-Container; leer setzen (GTM_ID=) schaltet GTM ab.
    | legacy_gtag: Altes, direkt eingebautes gtag (AW-18587260157) inkl. der
    |              bestehenden Probestunden-Conversion. Erst auf false setzen,
    |              wenn das Google-Ads-Tag in GTM eingerichtet und getestet ist,
    |              sonst wird doppelt gezählt bzw. gar nicht gemessen.
    */
    'tracking' => [
        'gtm_id' => env('GTM_ID', 'GTM-TBVND5MR'),
        'legacy_gtag' => (bool) env('TRACKING_LEGACY_GTAG', true),
        'google_ads_id' => 'AW-18587260157',
    ],

];
