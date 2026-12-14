@extends('emails.email')

@section('content')
    <p>Über die Seite „Verträge hier kündigen“ ist eine Kündigung eingegangen. <strong>Sie wurde nicht automatisch in Stripe
        eingetragen</strong> (Identität nicht geprüft) – bitte prüfen und die Mitgliedschaft in Stripe zum richtigen Termin kündigen.</p>
    <ul>
        <li><strong>Eingang:</strong> {{ $anfrage['eingang'] }}</li>
        <li><strong>Name:</strong> {{ $anfrage['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $anfrage['email'] }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $anfrage['nummer'] ?: '–' }}</li>
        @if (!empty($anfrage['nachricht']))
            <li><strong>Nachricht:</strong> {{ $anfrage['nachricht'] }}</li>
        @endif
    </ul>
    <p><a href="{{ url('/admin/memberships') }}">Mitgliedschaften im Admin</a></p>
@endsection
