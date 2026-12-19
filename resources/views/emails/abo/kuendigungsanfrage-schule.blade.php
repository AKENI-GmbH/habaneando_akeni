@extends('emails.email')

@section('content')
    <p>Über die Seite „Verträge hier kündigen“ ist eine Kündigung eingegangen. <strong>Sie wurde nicht automatisch in Stripe
        eingetragen</strong> (Identität nicht geprüft) – bitte prüfen und die Club-Mitgliedschaft in Stripe zum richtigen Termin kündigen.</p>
    <ul>
        <li><strong>Eingang:</strong> {{ $anfrage['eingang'] }}</li>
        <li><strong>Name:</strong> {{ $anfrage['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $anfrage['email'] }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $anfrage['nummer'] ?: '–' }}</li>
        <li><strong>Art der Kündigung:</strong> {{ $anfrage['art'] }}</li>
        @if (!empty($anfrage['grund']))
            <li><strong>Grund:</strong> {{ $anfrage['grund'] }}</li>
        @endif
        <li><strong>Kündigen zum:</strong> {{ $anfrage['zum'] }}</li>
        @if (!empty($anfrage['nachricht']))
            <li><strong>Nachricht:</strong> {{ $anfrage['nachricht'] }}</li>
        @endif
    </ul>
    <p><a href="{{ url('/admin/memberships') }}">Club-Mitgliedschaften im Admin</a></p>
@endsection
