@extends('emails.email')

@section('content')
    <p>Ein Club-Mitglied hat im Konto {{ $alt ? 'einen Kurs getauscht' : 'einen Kurs gewählt' }}. Es steht schon in der Teilnehmerliste.</p>
    <ul>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Neuer Kurs:</strong> {{ $kurs->name }}, {{ \App\Services\Abo\AboKurse::terminText($kurs) }}</li>
        @if ($alt)
            <li><strong>Statt:</strong> {{ $alt->name }}, {{ \App\Services\Abo\AboKurse::terminText($alt) }}</li>
        @endif
    </ul>
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a></p>
@endsection
