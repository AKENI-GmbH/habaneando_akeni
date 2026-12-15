@extends('emails.email')

@section('content')
    <p>Hallo {{ $m->customer?->first_name ?: strtok($m->kontakt_name, ' ') }},</p>
    <p>schön, dass du dabei bist! Deine Club-Mitgliedschaft bei Habaneando ist bestätigt.</p>

    @include('emails.abo._eckdaten', ['m' => $m])

    @php $ersteAmStart = $m->next_billing_at && $m->next_billing_at->isSameDay($m->start_date); @endphp
    <p>
        @if ($ersteAmStart)
            Die erste Abbuchung erfolgt am {{ \App\Services\Abo\AboTermine::datum($m->start_date) }}, danach monatlich.
        @else
            Der erste Monatsbeitrag wird mit deiner Anmeldung abgebucht, danach monatlich.
        @endif
        @if ($m->zahlungsart === 'sepa_debit')
            Bei einer SEPA-Lastschrift kann es ein paar Tage dauern, bis du die Abbuchung auf deinem Konto siehst.
        @endif
        Nach der Mindestlaufzeit verlängert sich deine Club-Mitgliedschaft automatisch monatlich zum gleichen Preis.
        Du kannst sie dann jederzeit zum Ende des laufenden Abrechnungsmonats kündigen – in deinem Konto über „Abo kündigen“
        oder per E-Mail an info@habaneando.com.</p>

    @if ($m->sofortbeginn_zugestimmt_at)
        <p>Du hast bei der Anmeldung ausdrücklich verlangt, dass deine Club-Mitgliedschaft vor Ablauf der 14-tägigen Widerrufsfrist
            beginnt. Widerrufst du, zahlst du die bis dahin erbrachten Leistungen anteilig.</p>
    @endif

    @if ($passwortLink)
        <p>Wir haben dir ein Kundenkonto angelegt. Dort siehst du deine Club-Mitgliedschaft und deine Kurse.
            Lege jetzt dein Passwort fest:</p>
        <p><a href="{{ $passwortLink }}" style="display:inline-block;padding:10px 20px;background-color:rgb(220,38,38);color:#ffffff;border-radius:4px;text-decoration:none;">Passwort festlegen</a></p>
        <p style="font-size:13px;color:#777;">Der Link ist 60 Minuten gültig. Danach kannst du auf der Anmeldeseite „Passwort vergessen“ nutzen.</p>
    @else
        <p><a href="{{ route('frontend.konto') }}">Zu deinem Konto</a></p>
    @endif

    <p>Wir freuen uns auf dich!<br>
        Dein Habaneando-Team</p>
@endsection
