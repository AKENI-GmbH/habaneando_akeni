@extends('emails.email')

@section('content')
    <p>Diese Kurse enden in den nächsten 14 Tagen. So sieht es bei den Club-Mitgliedern aus:</p>
    @foreach ($kurse as $zeile)
        <p><strong>{{ $zeile['kurs']->name }}</strong><br>
            {{ \App\Services\Abo\AboKurse::zeitraum($zeile['kurs']) }}</p>
        <ul>
            @foreach ($zeile['mitglieder'] as $e)
                <li>{{ $e['m']->customer?->full_name ?? $e['m']->kontakt_name }} ({{ $e['m']->nummer }}):
                    @if ($e['folgekurs'])
                        weiter mit {{ $e['folgekurs']->name }}, {{ \App\Services\Abo\AboKurse::terminText($e['folgekurs']) }}
                    @elseif (!\App\Services\Abo\Kurswahl::laeuftDanachWeiter($e['m'], $zeile['kurs']))
                        Mitgliedschaft endet am {{ \App\Services\Abo\AboTermine::datum($e['m']->ends_at) }}
                    @else
                        <strong>noch kein nächster Kurs</strong>
                    @endif
                </li>
            @endforeach
        </ul>
    @endforeach
    <p>Die Mitglieder bekommen 14 und 3 Tage vor Kursende automatisch eine Erinnerung.</p>
    <p><a href="{{ url('/admin/memberships') }}">Club-Mitgliedschaften im Admin</a></p>
@endsection
