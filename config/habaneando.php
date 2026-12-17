<?php

/*
| Inhalte der Website, die nicht im Admin gepflegt werden (docs/05-startseite-probestunde.md).
*/
return [

    /*
    | Social-Media-Links im Footer. Adresse eintragen, dann erscheint das Symbol. Leer (null) = wird nicht angezeigt.
    */
    'social' => [
        'instagram' => 'https://www.instagram.com/salsa.tanzschule/',
        'facebook' => 'https://www.facebook.com/salsahabaneando',
        'whatsapp' => 'https://wa.me/4917682201935',
        'youtube' => null,
    ],

    /*
    | Kacheln „Unsere Tanzkurse“ auf der Startseite. kategorie = Kurzname (Slug) der Kategorie im Admin, von dort kommt das Titelbild.
    | ersatz = Seite, auf die die Kachel führt, solange es die Kategorie nicht gibt oder sie ausgeschaltet ist.
    */
    'tanzkurse' => [
        ['name' => 'Salsa Cubana', 'kategorie' => 'salsa'],
        ['name' => 'Bachata', 'kategorie' => 'bachata'],
        ['name' => 'Lady Style', 'kategorie' => 'lady-style'],
        ['name' => 'Rueda de Casino', 'kategorie' => 'rueda-de-casino'],
        ['name' => 'Flamenco', 'kategorie' => 'flamenco', 'ersatz' => 'solo-tanz'],
    ],

    /*
    | Probestunden-Seite: Reihenfolge und Beschriftung der Tanzstile. Ein Termin aus dem Admin gehört zum ersten Stil,
    | dessen Wörter (passt) alle im Kursnamen vorkommen. Termine, die zu keinem Stil passen, erscheinen unter ihrem eigenen Namen.
    | Stile ohne Termin zeigen „Termin folgt – jetzt anfragen“.
    */
    'probestunde' => [
        'kategorie' => 'probestunde',
        'stile' => [
            ['name' => 'Salsa Cubana', 'zusatz' => 'Paartanz für Anfänger', 'passt' => ['salsa', 'paar'], 'bild' => 'salsa'],
            ['name' => 'Bachata', 'zusatz' => 'Paartanz für Anfänger', 'passt' => ['bachata', 'paar'], 'bild' => 'bachata'],
            ['name' => 'Salsa Lady Style', 'zusatz' => 'nur für Frauen', 'passt' => ['salsa', 'lady'], 'bild' => 'lady-style'],
            ['name' => 'Bachata Lady Style', 'zusatz' => 'nur für Frauen', 'passt' => ['bachata', 'lady'], 'bild' => 'lady-style'],
            ['name' => 'Flamenco', 'zusatz' => 'für alle Levels', 'passt' => ['flamenco'], 'bild' => 'flamenco'],
        ],
    ],
];
