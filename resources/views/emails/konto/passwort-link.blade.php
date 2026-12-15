@extends('emails.email')

@section('content')
    <p>Hallo {{ $vorname }},</p>
    <p>du möchtest ein neues Passwort für dein Kundenkonto bei Habaneando festlegen. Klicke dazu auf den Button:</p>
    @include('emails._button', ['link' => $link, 'text' => 'Passwort festlegen'])
    <p class="klein">Der Link ist {{ $minuten }} Minuten gültig. Danach kannst du auf der Anmeldeseite über „Passwort vergessen?“ einen neuen anfordern.</p>
    <p>Du hast das nicht angefordert? Dann musst du nichts tun, dein bisheriges Passwort bleibt gültig.</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
