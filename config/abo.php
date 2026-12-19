<?php

/*
|--------------------------------------------------------------------------
| Abomodell – Anmelde-Flow (Club-Mitgliedschaft)
|--------------------------------------------------------------------------
| Läuft nur, wenn ABO_FLOW_ENABLED=true gesetzt ist (Standard: aus).
| Zahlung über Stripe Checkout (Abo, Karte + SEPA-Lastschrift). Bestätigt wird
| ausschließlich per Stripe-Webhook. Keine IBAN in unserer Datenbank.
|
| Laufzeiten 3/12/24 Monate und Preise: verbindlich seit 14.12.2026
| (docs/01-abo.md). Diese Datei ist die EINZIGE Preisquelle im Code –
| `php artisan abo:stripe-sync` legt daraus die Stripe-Preise an.
*/

return [

    // Feature-Flag: Route /anmeldung-neu ist nur erreichbar, wenn true.
    'enabled' => (bool) env('ABO_FLOW_ENABLED', false),

    // Testphase: Abo-Seiten nur mit Passwort (Browser-Login, Benutzername beliebig) und mit noindex.
    // Ohne gesetztes Passwort bleibt in der Testphase alles gesperrt.
    'testphase' => (bool) env('ABO_TESTPHASE', false),
    'test_passwort' => env('ABO_TEST_PASSWORD'),

    // dataLayer-Event "kurs_anmeldung" in Schritt D. In der Demo AUS lassen,
    // sonst zählt Google Ads Test-Anmeldungen als echte Conversions.
    'tracking_enabled' => (bool) env('ABO_TRACKING_ENABLED', false),

    // Empfänger der Info-Mails an die Schule (neue Mitgliedschaft, Kündigung, Zahlungsproblem).
    'notify_email' => env('ABO_NOTIFY_EMAIL', 'info@habaneando.com'),

    // Stripe: ein Produkt, neun Monatspreise. Die Preise werden über lookup_key gefunden,
    // z. B. "abo_12m_2h" (siehe App\Services\Abo\AboTarif::lookupKey()).
    // Das Abo hat EIGENE Stripe-Keys (ABO_STRIPE_*). Kurse, Events und Probestunde nutzen weiter STRIPE_KEY/STRIPE_SECRET.
    // Fehlt einer der drei Werte, ist die Anmeldestrecke aus (App\Services\Abo\AboKonfiguration).
    'stripe' => [
        'key' => env('ABO_STRIPE_KEY'),
        'secret' => env('ABO_STRIPE_SECRET'),
        'webhook_secret' => env('ABO_STRIPE_WEBHOOK_SECRET'),
        'produkt_name' => 'Habaneando Club-Mitgliedschaft',
        'lookup_key_prefix' => 'abo',
        'waehrung' => 'eur',
        // Sicherung: Mit Live-Keys arbeitet der Abo-Code nur, wenn ABO_STRIPE_LIVE=true gesetzt ist (Livegang).
        'live_erlaubt' => (bool) env('ABO_STRIPE_LIVE', false),
    ],

    // Zeitzone für Startdatum, Mindestlaufzeit und Kündigungstermine.
    'zeitzone' => 'Europe/Berlin',

    // Gesetzliche Widerrufsfrist in Tagen ab Vertragsschluss. Beginnt der Kurs vorher, verlangen wir die ausdrückliche Zustimmung.
    'widerrufsfrist_tage' => 14,

    // Anbieterdaten für Widerrufsbelehrung und Muster-Widerrufsformular. Müssen mit dem Impressum übereinstimmen
    // (Admin → Seiten → Impressum). Ändert sich dort etwas, hier mit ändern.
    'anbieter' => [
        'name' => 'Salsa Tanzschule C&F eGbR',
        'anschrift' => 'Brunckstrasse 8, 67346 Speyer',
        'telefon' => '+49 176 2329 6739 oder +49 176 8220 1935',
        'email' => 'info@habaneando.com',
        'widerruf_url' => 'https://habaneando.com/vertrag-widerrufen',
    ],

    // Laufzeit in Monaten => Anzeigename
    'laufzeiten' => [
        3 => '3 Monate',
        12 => '12 Monate',
        24 => '24 Monate',
    ],

    // Umfang => Anzeigenamen + Anzahl wählbarer Kurse (null = beliebig viele)
    'umfaenge' => [
        '1h' => ['kopf' => '1 Std.', 'kopf_zusatz' => 'pro Woche', 'kurz' => '1 Std. pro Woche', 'lang' => '1 Stunde pro Woche', 'kurse' => 1],
        '2h' => ['kopf' => '2 Std.', 'kopf_zusatz' => 'pro Woche', 'kurz' => '2 Std. pro Woche', 'lang' => '2 Stunden pro Woche', 'kurse' => 2],
        'alle' => ['kopf' => 'Alle Kurse', 'kopf_zusatz' => null, 'kurz' => 'Alle Kurse', 'lang' => 'Alle Kurse', 'kurse' => null],
    ],

    // Preise pro Monat in Euro: [Laufzeit][Umfang]
    'preise' => [
        3 => ['1h' => 129, '2h' => 149, 'alle' => 199],
        12 => ['1h' => 99, '2h' => 119, 'alle' => 169],
        24 => ['1h' => 79, '2h' => 99, 'alle' => 149],
    ],

    // Preise geändert am 19.12.2026 (Jenny). Danach `php artisan abo:stripe-sync` ausführen.

    // Preisempfehlung (Markierung in Schritt A) und Vorauswahl beim Öffnen: 24 Monate, 2 Std. (Jenny 19.12.2026)
    'vorauswahl' => ['laufzeit' => 24, 'umfang' => '2h'],

    // Alle gewählten Kurse müssen innerhalb so vieler Wochen starten (Jenny 15.12.2026). Der volle Beitrag läuft ab dem
    // ersten Kurs, sonst zahlt man lange für einen Kurs, der noch nicht begonnen hat.
    'max_wochen_zwischen_starts' => 4,

    // Nächsten Kurs wählen (Konto und Admin): alles außer diesen Kategorien (course_categories.slug), Jenny 15.12.2026.
    // paar_kategorien: hier ist „Im Paarkurs tanze ich als Frau/Mann“ Pflicht, falls noch nicht angegeben.
    'kurswahl' => [
        'gesperrte_kategorien' => ['probestunde'],
        'paar_kategorien' => ['salsa', 'bachata', 'rueda-de-casino', 'son-cubano'],
    ],

    // Kurskarten in Schritt B. Termine kommen aus den vorhandenen Kursen dieser Unterkategorie
    // (course_subcategories.id), nur aktive Kurse mit Start ab heute.
    // paarkurs: „Im Paarkurs tanze ich als Frau/Mann“ ist Pflicht. standard_rolle: zählt immer so, egal was dort angegeben ist.
    'kurse' => [
        ['titel' => 'Salsa · Anfänger', 'kurz' => 'Salsa', 'subcategory_id' => 1, 'kategorie_slug' => 'salsa', 'paarkurs' => true],
        ['titel' => 'Bachata · Anfänger', 'kurz' => 'Bachata', 'subcategory_id' => 3, 'kategorie_slug' => 'bachata', 'paarkurs' => true],
        ['titel' => 'Lady Style · Anfängerin', 'kurz' => 'Lady Style', 'subcategory_id' => 48, 'kategorie_slug' => 'lady-style', 'paarkurs' => false, 'standard_rolle' => 'frau'],
    ],
];
