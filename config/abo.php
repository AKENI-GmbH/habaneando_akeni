<?php

/*
|--------------------------------------------------------------------------
| Abomodell – neuer Anmelde-Flow (DEMO)
|--------------------------------------------------------------------------
| Stand: Demo für den Kundentermin am 04.12.2026, nach Katys Entwurf vom 27.11.
| Läuft nur, wenn ABO_FLOW_ENABLED=true gesetzt ist (Standard: aus).
| Es werden keine Verträge angelegt, keine Zahlungen ausgelöst und keine IBANs gespeichert.
|
| ⚠ Laufzeiten 3/12/24 Monate laut Entwurf 27.11. – docs/abomodell/ABOMODELL.md (R-01)
|   nennt 1/6/12 Monate. Vor dem Livegang klären.
*/

return [

    // Feature-Flag: Route /anmeldung-neu ist nur erreichbar, wenn true.
    'enabled' => (bool) env('ABO_FLOW_ENABLED', false),

    // dataLayer-Event "kurs_anmeldung" in Schritt D. In der Demo AUS lassen,
    // sonst zählt Google Ads Test-Anmeldungen als echte Conversions.
    'tracking_enabled' => (bool) env('ABO_TRACKING_ENABLED', false),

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
        3 => ['1h' => 99, '2h' => 129, 'alle' => 159],
        12 => ['1h' => 79, '2h' => 99, 'alle' => 139],
        24 => ['1h' => 59, '2h' => 79, 'alle' => 129],
    ],

    // Vorauswahl beim Öffnen (wie im Entwurf: 12 Monate, 2 Std.)
    'vorauswahl' => ['laufzeit' => 12, 'umfang' => '2h'],

    // Kurskarten in Schritt B. Termine kommen aus den vorhandenen Kursen dieser Unterkategorie
    // (course_subcategories.id), nur aktive Kurse mit Start ab heute.
    'kurse' => [
        ['titel' => 'Salsa · Anfänger', 'kurz' => 'Salsa', 'subcategory_id' => 1, 'kategorie_slug' => 'salsa'],
        ['titel' => 'Bachata · Anfänger', 'kurz' => 'Bachata', 'subcategory_id' => 3, 'kategorie_slug' => 'bachata'],
        ['titel' => 'Lady Style · Anfängerin', 'kurz' => 'Lady Style', 'subcategory_id' => 48, 'kategorie_slug' => 'lady-style'],
    ],
];
