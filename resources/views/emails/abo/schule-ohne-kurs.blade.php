@extends('emails.email')

@section('content')
    <p>Diese Club-Mitglieder zahlen weiter, haben aber seit mindestens 7 Tagen keinen Kurs mehr. Bitte melde dich bei ihnen:</p>
    <ul>
        @foreach ($mitglieder as $e)
            <li><strong><a href="{{ url('/admin/memberships/' . $e['m']->id) }}">{{ $e['m']->customer?->full_name ?? $e['m']->kontakt_name }}</a></strong> ({{ $e['m']->nummer }})<br>
                {{ $e['m']->customer?->email ?? $e['m']->kontakt_email }}@if ($e['m']->kontakt_telefon), {{ $e['m']->kontakt_telefon }}@endif<br>
                Letzter Kurs: {{ $e['letzter']->name }}, bis {{ \App\Services\Abo\AboTermine::datum(\Carbon\Carbon::parse($e['letzter']->end_date)) }}</li>
        @endforeach
    </ul>
    <p>Du kannst ihnen im Admin selbst einen Kurs zuordnen.</p>
@endsection
