@extends('emails.email')

@section('content')
    <p>Hallo {{ strtok($anfrage['name'], ' ') }},</p>
    <p>deine Kündigung ist am <strong>{{ $anfrage['eingang'] }}</strong> bei uns eingegangen. Folgende Angaben haben wir erhalten:</p>
    <ul>
        <li><strong>Name:</strong> {{ $anfrage['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $anfrage['email'] }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $anfrage['nummer'] ?: '–' }}</li>
        <li><strong>Art der Kündigung:</strong> {{ $anfrage['art'] }}</li>
        @if (!empty($anfrage['grund']))
            <li><strong>Grund:</strong> {{ $anfrage['grund'] }}</li>
        @endif
        <li><strong>Kündigen zum:</strong> {{ $anfrage['zum'] }}</li>
        @if (!empty($anfrage['nachricht']))
            <li><strong>Deine Nachricht:</strong> {{ $anfrage['nachricht'] }}</li>
        @endif
    </ul>
    <p>Wir bearbeiten deine Kündigung und schicken dir anschließend eine Bestätigung mit dem Enddatum deiner Club-Mitgliedschaft.</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
