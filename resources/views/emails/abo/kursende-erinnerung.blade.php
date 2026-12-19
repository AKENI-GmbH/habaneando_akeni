@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>dein Kurs <strong>{{ $kurs->name }}</strong> endet am <strong>{{ \App\Services\Abo\AboTermine::datum(\Carbon\Carbon::parse($kurs->end_date)) }}</strong>.</p>
    @if ($folgekurs)
        <p>Du hast schon einen nächsten Kurs gewählt und musst nichts weiter tun:</p>
        <ul>
            <li><strong>{{ $folgekurs->name }}</strong><br>{{ \App\Services\Abo\AboKurse::terminLang($folgekurs) }}</li>
        </ul>
    @else
        <p>Deine Club-Mitgliedschaft läuft weiter. Wähle deshalb jetzt deinen nächsten Kurs, damit du ohne Pause weitertanzen kannst.</p>
        @if ($vorschlaege->isNotEmpty())
            <p><strong>Diese Kurse starten bald:</strong></p>
            <ul>
                @foreach ($vorschlaege as $v)
                    <li><strong>{{ $v->name }}</strong><br>{{ \App\Services\Abo\AboKurse::terminLang($v) }}</li>
                @endforeach
            </ul>
        @endif
        @include('emails._button', ['link' => route('frontend.konto', ['tab' => 'mitgliedschaft']), 'text' => 'Nächsten Kurs wählen'])
        <p>Du bist unsicher, welcher Kurs passt? Schreib uns an info@habaneando.com.</p>
    @endif
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
