@extends('emails.email')

@section('content')
    <p>Bei einer Club-Mitgliedschaft ist eine Zahlung fehlgeschlagen.
        @if ($m->status === \App\Models\Membership::ENDED)
            Stripe hat das Abo deshalb beendet. Die Kundin bzw. der Kunde wurde per Mail informiert.
        @else
            Die Mitgliedschaft läuft weiter, der Beitrag ist offen. Von der Website geht keine Mail an die Kundin bzw. den Kunden.
        @endif
        Bitte in Stripe prüfen und bei Bedarf nachfassen.</p>
    <ul>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Telefon:</strong> {{ $m->kontakt_telefon ?: '–' }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Tarif:</strong> {{ $m->tarif_text }} ({{ $m->preis_euro }}/Monat)</li>
        <li><strong>Status:</strong> {{ $m->status_text }}</li>
    </ul>
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a>
        @if ($m->stripeDashboardUrl()) · <a href="{{ $m->stripeDashboardUrl() }}">In Stripe ansehen</a>@endif</p>
@endsection
