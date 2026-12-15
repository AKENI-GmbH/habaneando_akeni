@extends('emails.email')

@section('content')
    <p>Hallo {{ $subscription->customer->first_name }},</p>
    <p>vielen Dank für deine Buchung bei Habaneando! Hier sind die Details:</p>
    <ul>
        <li><strong>Name:</strong> {{ $subscription->customer->full_name }}</li>
        <li><strong>Event:</strong> {{ $subscription->event->name }}</li>
        <li><strong>Termin:</strong> {{ \App\Support\Termin::event($subscription->event) }}</li>
        @if ($ort = $subscription->event->location)
            <li><strong>Ort:</strong> {{ $ort->address }}, {{ $ort->zip }} {{ $ort->city }}</li>
        @endif
        <li><strong>Preis:</strong> {{ number_format($subscription->amount, 2) }}€</li>
    </ul>
    <p>Wir freuen uns auf dich! Wenn du Fragen hast, melde dich gerne bei uns.</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
