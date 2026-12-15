@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>danke, deine Anmeldung zur Club-Mitgliedschaft ist bei uns eingegangen. Wir prüfen sie gerade.
        Sobald sie bestätigt ist, bekommst du eine weitere E-Mail mit allen Details.</p>
    <ul>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Tarif:</strong> {{ $m->tarif_text }} · {{ $m->preis_euro }} / Monat</li>
        @foreach ($m->kurse as $kurs)
            <li><strong>{{ $kurs->name }}:</strong> {{ \App\Services\Abo\AboKurse::terminText($kurs) }}</li>
        @endforeach
    </ul>
    <p>Du musst nichts weiter tun. Bei Fragen erreichst du uns unter info@habaneando.com.</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
