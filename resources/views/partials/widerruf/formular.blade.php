{{-- Gesetzliches Muster-Widerrufsformular (Anlage 2 EGBGB). Wortlaut nicht ändern. --}}
@php $anbieter = config('abo.anbieter'); @endphp
<p>(Wenn Sie den Vertrag widerrufen wollen, dann füllen Sie bitte dieses Formular aus und senden Sie es zurück.)</p>
<ul>
    <li>An {{ $anbieter['name'] }}, {{ $anbieter['anschrift'] }}, E-Mail: {{ $anbieter['email'] }}:</li>
    <li>Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*)/die Erbringung der folgenden Dienstleistung (*)</li>
    <li>Bestellt am (*)/erhalten am (*)</li>
    <li>Name des/der Verbraucher(s)</li>
    <li>Anschrift des/der Verbraucher(s)</li>
    <li>Unterschrift des/der Verbraucher(s) (nur bei Mitteilung auf Papier)</li>
    <li>Datum</li>
</ul>
<p>(*) Unzutreffendes streichen.</p>
