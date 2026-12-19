@extends('emails.email')

@section('content')
    <p>Hallo {{ strtok($anfrage['name'], ' ') }},</p>
    <p>schön, dass du uns kennenlernen möchtest! Deine Anfrage ist bei uns angekommen. <strong>Wir melden uns bei dir</strong> und
        vereinbaren einen passenden Termin für deine Probestunde.</p>
    <p>Das hast du uns geschickt:</p>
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
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
