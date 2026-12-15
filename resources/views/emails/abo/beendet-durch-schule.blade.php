@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    @if ($wegenZahlung)
        <p>dein Beitrag konnte leider nicht abgebucht werden. Deshalb ist deine Club-Mitgliedschaft beendet:</p>
    @else
        <p>wir haben deine Club-Mitgliedschaft beendet bzw. das Enddatum angepasst:</p>
    @endif
    <ul>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Tarif:</strong> {{ $m->tarif_text }}</li>
        <li><strong>Endet am:</strong> {{ \App\Services\Abo\AboTermine::datum($m->ends_at) }}</li>
    </ul>
    @if ($wegenZahlung)
        <p>Möchtest du weiter dabei sein oder ist das ein Versehen? Schreib uns an info@habaneando.com, dann finden wir eine Lösung.</p>
    @else
        <p>Für die Zeit danach wird kein Beitrag mehr abgebucht. Hast du Fragen dazu, schreib uns an info@habaneando.com.</p>
    @endif
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
