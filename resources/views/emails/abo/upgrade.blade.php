@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>dein Upgrade ist bestätigt. Du kannst ab sofort {{ $m->umfang === 'alle' ? 'alle Kurse besuchen' : 'einen weiteren Kurs wählen' }}.</p>
    <ul>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Neuer Tarif:</strong> {{ $m->tarif_text }}</li>
        <li><strong>Neuer Monatsbeitrag:</strong> {{ $upgrade->nach_preis }} statt {{ $upgrade->von_preis }}, ab der Abbuchung am {{ \App\Services\Abo\AboTermine::datum($upgrade->gilt_ab) }}</li>
        <li><strong>Mindestlaufzeit:</strong> bleibt bis {{ \App\Services\Abo\AboTermine::datum($m->min_term_end) }}</li>
    </ul>
    <p>Für den laufenden Monat wird nichts nachberechnet.</p>
    @include('emails._button', ['link' => route('frontend.konto', ['tab' => 'mitgliedschaft']), 'text' => 'Kurs wählen'])
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
