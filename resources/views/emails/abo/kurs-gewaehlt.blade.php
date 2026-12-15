@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>{{ $durchSchule ? 'wir haben dir einen neuen Kurs eingetragen' : 'dein neuer Kurs ist eingetragen' }}:</p>
    <ul>
        <li><strong>Kurs:</strong> {{ $kurs->name }}</li>
        <li><strong>Erster Termin:</strong> {{ \App\Services\Abo\AboKurse::terminText($kurs) }}</li>
        <li><strong>Zeitraum:</strong> {{ \App\Services\Abo\AboKurse::zeitraum($kurs) }}</li>
        @if ($ort = $kurs->location)
            <li><strong>Ort:</strong> {{ $ort->name }}, {{ $ort->address }}, {{ $ort->zip }} {{ $ort->city }}</li>
        @endif
        @if ($alt)
            <li><strong>Ersetzt:</strong> {{ $alt->name }} ({{ \App\Services\Abo\AboKurse::terminText($alt) }})</li>
        @endif
    </ul>
    <p>An deinem Tarif und deinem Beitrag ändert sich dadurch nichts.</p>
    <p>Wir freuen uns auf dich!<br>Dein Habaneando-Team</p>
@endsection
