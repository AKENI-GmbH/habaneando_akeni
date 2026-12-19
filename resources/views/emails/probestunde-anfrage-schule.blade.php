@extends('emails.email')

@section('content')
    <p>Über die Website möchte jemand einen <strong>flexiblen Termin für eine Probestunde</strong> vereinbaren. Bitte zurückmelden.</p>
    <ul>
        <li><strong>Name:</strong> {{ $anfrage['name'] }}</li>
        <li><strong>Telefon:</strong> {{ $anfrage['telefon'] }}</li>
        <li><strong>E-Mail:</strong> {{ $anfrage['email'] ?? '–' }}</li>
        <li><strong>Tanzstil:</strong> {{ $anfrage['tanzstil'] }}</li>
        <li><strong>Alleine oder zu zweit:</strong> {{ $anfrage['personen'] }}</li>
        <li><strong>Bevorzugter Termin:</strong> {{ $anfrage['termin'] ?? '–' }}</li>
        @if ($anfrage['nachricht'])
            <li><strong>Nachricht:</strong> {{ $anfrage['nachricht'] }}</li>
        @endif
    </ul>
    @if ($anfrage['email'])
        <p>Du kannst direkt auf diese Mail antworten. Die Antwort geht an {{ $anfrage['email'] }}.</p>
    @else
        <p>Es wurde keine E-Mail-Adresse angegeben, bitte anrufen.</p>
    @endif
    <p><a href="{{ url('/admin/contact-messages') }}">Alle Nachrichten im Admin</a></p>
@endsection
