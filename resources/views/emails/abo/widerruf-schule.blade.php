@extends('emails.email')

@section('content')
    <p>Über die Seite „Vertrag widerrufen“ ist ein Widerruf eingegangen. <strong>In Stripe ist noch nichts passiert.</strong></p>
    <ul>
        <li><strong>Eingang:</strong> {{ $widerruf['eingang'] }}</li>
        <li><strong>Name:</strong> {{ $widerruf['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $widerruf['email'] }}</li>
        <li><strong>Vertrag:</strong> {{ $widerruf['vertrag'] }}</li>
        <li><strong>Erklärung:</strong> Hiermit widerrufe ich den oben genannten Vertrag.</li>
    </ul>
    <p>Bitte prüfen: Liegt der Vertragsschluss höchstens 14 Tage zurück? Dann in Stripe das Abo <strong>sofort</strong> kündigen und
        die Zahlung erstatten (innerhalb von 14 Tagen). Bereits besuchte Stunden dürfen nur anteilig berechnet werden, wenn die Person
        bei der Anmeldung dem früheren Beginn zugestimmt hat.</p>
    <p><a href="{{ url('/admin/memberships') }}">Club-Mitgliedschaften im Admin</a></p>
@endsection
