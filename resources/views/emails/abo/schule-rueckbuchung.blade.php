@extends('emails.email')

@section('content')
    <p>Eine Abbuchung für eine Club-Mitgliedschaft wurde <strong>zurückgebucht</strong>. Der Betrag fehlt, und die Bank berechnet
        meist eine Gebühr. Die Mitgliedschaft läuft weiter. Bitte melde dich bei der Kundin bzw. dem Kunden.</p>
    <ul>
        <li><strong>Betrag:</strong> {{ $betrag }}</li>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Telefon:</strong> {{ $m->kontakt_telefon ?: '–' }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
    </ul>
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a>
        @if ($m->stripeDashboardUrl()) · <a href="{{ $m->stripeDashboardUrl() }}">In Stripe ansehen</a>@endif</p>
@endsection
