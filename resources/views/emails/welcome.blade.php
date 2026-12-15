@extends('emails.email')

@section('content')
    <p>Hallo {{ $customerName }},</p>
    <p>willkommen bei der Salsa Tanzschule Habaneando! Schön, dass du da bist.</p>
    <p>Danke für deine Anmeldung und viel Spaß beim Tanzen!</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
