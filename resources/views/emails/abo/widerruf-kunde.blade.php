@extends('emails.email')

@section('content')
    <p>Hallo {{ strtok($widerruf['name'], ' ') }},</p>
    <p>dein Widerruf ist am <strong>{{ $widerruf['eingang'] }}</strong> bei uns eingegangen:</p>
    <ul>
        <li><strong>Eingang:</strong> {{ $widerruf['eingang'] }}</li>
        <li><strong>Name:</strong> {{ $widerruf['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $widerruf['email'] }}</li>
        <li><strong>Vertrag:</strong> {{ $widerruf['vertrag'] }}</li>
        <li><strong>Erklärung:</strong> Hiermit widerrufe ich den oben genannten Vertrag.</li>
    </ul>
    <p>Wir bearbeiten ihn und melden uns bei dir.</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
