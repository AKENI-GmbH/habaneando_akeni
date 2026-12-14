@extends('emails.email')

@section('content')
    <p>Neue Club-Mitgliedschaft über die Website:</p>
    <ul>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Telefon:</strong> {{ $m->kontakt_telefon ?: '–' }}</li>
    </ul>
    @include('emails.abo._eckdaten', ['m' => $m])
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a></p>
@endsection
