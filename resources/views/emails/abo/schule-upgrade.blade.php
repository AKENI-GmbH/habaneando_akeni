@extends('emails.email')

@section('content')
    <p>Ein Club-Mitglied hat im Konto auf die nächste Stufe hochgestuft. Der neue Preis ist in Stripe schon eingetragen.</p>
    <ul>
        <li><strong>Name:</strong> {{ $m->customer?->full_name ?? $m->kontakt_name }}</li>
        <li><strong>E-Mail:</strong> {{ $m->customer?->email ?? $m->kontakt_email }}</li>
        <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
        <li><strong>Neuer Tarif:</strong> {{ $m->tarif_text }}</li>
        <li><strong>Beitrag:</strong> {{ $upgrade->von_preis }} → {{ $upgrade->nach_preis }} ab {{ \App\Services\Abo\AboTermine::datum($upgrade->gilt_ab) }}</li>
    </ul>
    <p><a href="{{ url('/admin/memberships/' . $m->id) }}">Im Admin ansehen</a></p>
@endsection
