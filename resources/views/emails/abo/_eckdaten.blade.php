{{-- Tarif, Beitrag, Termine und Kurse einer Club-Mitgliedschaft (für Kunden- und Schul-Mails) --}}
<ul>
    <li><strong>Mitgliedsnummer:</strong> {{ $m->nummer }}</li>
    <li><strong>Tarif:</strong> {{ $m->tarif_text }}</li>
    <li><strong>Monatsbeitrag:</strong> {{ $m->preis_euro }}</li>
    <li><strong>Start:</strong> {{ \App\Services\Abo\AboTermine::datum($m->start_date) }}</li>
    <li><strong>Mindestlaufzeit bis:</strong> {{ \App\Services\Abo\AboTermine::datum($m->min_term_end) }}</li>
    @if ($m->zahlungsart_text)
        <li><strong>Zahlungsart:</strong> {{ $m->zahlungsart_text }}</li>
    @endif
    @if ($m->next_billing_at)
        <li><strong>Nächste Abbuchung:</strong> {{ \App\Services\Abo\AboTermine::datum($m->next_billing_at) }}</li>
    @endif
</ul>
<p><strong>{{ $m->kurse->count() === 1 ? 'Gewählter Kurs' : 'Gewählte Kurse' }}:</strong></p>
<ul>
    @foreach ($m->kurse as $kurs)
        <li><strong>{{ $kurs->name }}</strong><br>{{ \App\Services\Abo\AboKurse::terminLang($kurs) }}</li>
    @endforeach
</ul>
