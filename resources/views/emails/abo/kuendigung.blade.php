@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>deine Kündigung ist am {{ \App\Services\Abo\AboTermine::datum($m->cancel_requested_at) }} bei uns eingegangen.</p>
    <ul>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Tarif:</strong> {{ $m->tarif_text }}</li>
        <li><strong>Deine Club-Mitgliedschaft endet am:</strong> {{ \App\Services\Abo\AboTermine::datum($m->ends_at) }}</li>
    </ul>
    <p>Bis dahin kannst du weiter wie gewohnt zu deinen Kursen kommen. Danach wird nichts mehr abgebucht.</p>
    <p>Schade, dass du gehst – du bist jederzeit wieder willkommen!<br>
        Dein Habaneando-Team</p>
@endsection
