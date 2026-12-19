@extends('emails.email')

@section('content')
    <p>Über das <strong>Kontaktformular</strong> auf der Website ist eine Nachricht eingegangen.</p>
    <ul>
        <li><strong>Name:</strong> {{ $nachricht['name'] }}</li>
        <li><strong>E-Mail:</strong> {{ $nachricht['email'] }}</li>
        <li><strong>Betreff:</strong> {{ $nachricht['subject'] }}</li>
    </ul>
    <p><strong>Nachricht:</strong><br>{!! nl2br(e($nachricht['message'])) !!}</p>
    <p>Du kannst direkt auf diese Mail antworten. Die Antwort geht an {{ $nachricht['email'] }}.</p>
    <p><a href="{{ url('/admin/contact-messages') }}">Alle Nachrichten im Admin</a></p>
@endsection
