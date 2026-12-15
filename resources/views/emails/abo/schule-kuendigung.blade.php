@extends('emails.email')

@section('content')
    <p>Eine Club-Mitgliedschaft wurde im Kundenkonto gekündigt (in Stripe bereits zum Enddatum eingetragen):</p>
    <ul>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Tarif:</strong> {{ $m->tarif_text }} ({{ $m->preis_euro }}/Monat)</li>
        <li><strong>Gekündigt am:</strong> {{ \App\Services\Abo\AboTermine::datum($m->cancel_requested_at) }}</li>
        <li><strong>Endet am:</strong> {{ \App\Services\Abo\AboTermine::datum($m->ends_at) }}</li>
    </ul>
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a></p>
@endsection
