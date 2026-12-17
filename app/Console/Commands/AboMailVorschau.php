<?php

namespace App\Console\Commands;

use App\Mail\Abo\AboAnmeldungEingegangen;
use App\Mail\Abo\AboBeendetDurchSchule;
use App\Mail\Abo\AboBestaetigung;
use App\Mail\Abo\AboKuendigungBestaetigung;
use App\Mail\Abo\AboSchuleKuendigung;
use App\Mail\Abo\AboSchuleNeu;
use App\Mail\Abo\AboSchuleRueckbuchung;
use App\Mail\Abo\AboSchuleUpgrade;
use App\Mail\Abo\AboSchuleZahlungFehlgeschlagen;
use App\Mail\Abo\AboUpgradeBestaetigung;
use App\Mail\Abo\KursendeErinnerung;
use App\Mail\Abo\KursGewaehlt;
use App\Mail\Abo\KuendigungsanfrageKunde;
use App\Mail\Abo\KuendigungsanfrageSchule;
use App\Mail\Abo\SchuleKursGewaehlt;
use App\Mail\Abo\SchuleOhneKurs;
use App\Mail\Abo\SchuleWochenuebersicht;
use App\Mail\Abo\WiderrufKunde;
use App\Mail\Abo\WiderrufSchule;
use App\Mail\KontaktNachrichtSchule;
use App\Mail\ProbestundeAnfrageKunde;
use App\Mail\ProbestundeAnfrageSchule;
use App\Models\Course;
use App\Models\Location;
use App\Models\Membership;
use App\Models\MembershipUpgrade;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

/**
 * Schickt jede Abo-Mail einmal mit Beispieldaten an eine Testadresse (Mailpit), docs/04-abo-korrekturen.md A7.
 * Nur lokal/Testing, nur Mailpit oder log. Schreibt nichts in die Datenbank.
 *
 * Neue Abo-Mail? Hier in mails() ergänzen – tests/Agents prüft, dass keine Klasse aus app/Mail/Abo fehlt.
 */
class AboMailVorschau extends Command
{
    protected $signature = 'abo:mail-vorschau {adresse=test@habaneando.local : Empfänger aller Vorschau-Mails}';

    protected $description = 'Abomodell: jede Abo-Mail einmal mit Beispieldaten an Mailpit schicken (nur lokal)';

    private const LOKALE_MAILSERVER = ['mailpit', 'localhost', '127.0.0.1', 'host.docker.internal'];

    private bool $vorschauLaeuft = false;

    public function handle(): int
    {
        if (!app()->environment('local', 'testing')) {
            $this->error('abo:mail-vorschau läuft nur lokal, nicht in der Umgebung „' . app()->environment() . '“.');
            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $lokalerSmtp = $mailer === 'smtp' && in_array(config('mail.mailers.smtp.host'), self::LOKALE_MAILSERVER, true);

        if (!$lokalerSmtp && !in_array($mailer, ['log', 'array'], true)) {
            $this->error("Mailer „{$mailer}“ ist kein Mailpit und kein log. Abbruch, damit nichts wirklich verschickt wird.");
            return self::FAILURE;
        }

        $adresse = (string) $this->argument('adresse');

        Event::listen(MessageSending::class, function (MessageSending $event) {
            if ($this->vorschauLaeuft) {
                $event->message->subject('[VORSCHAU] ' . $event->message->getSubject());
            }
        });

        $this->vorschauLaeuft = true;
        $zeilen = [];

        try {
            foreach ($this->mails() as [$fall, $empfaenger, $mail]) {
                Mail::to($adresse)->send($mail);
                $zeilen[] = [count($zeilen) + 1, $fall, $empfaenger, $mail->subject];
            }
        } finally {
            $this->vorschauLaeuft = false;
        }

        $this->table(['Nr.', 'Fall', 'geht im Betrieb an', 'Betreff'], $zeilen);
        $this->info(count($zeilen) . " Mails an {$adresse} geschickt." . ($lokalerSmtp ? ' Ansehen: http://localhost:8025' : ''));

        return self::SUCCESS;
    }

    /** @return array<int, array{0:string, 1:string, 2:\Illuminate\Mail\Mailable}> */
    private function mails(): array
    {
        $zukunft = $this->beispiel(Membership::SCHEDULED);
        $heute = $this->beispiel(Membership::ACTIVE, ['zahlungsart' => 'sepa_debit', 'sofortbeginn_zugestimmt_at' => now()], startHeute: true);
        $gekuendigt = $this->beispiel(Membership::CANCELLED, [
            'cancel_requested_at' => now(),
            'ends_at' => $zukunft->min_term_end,
            'next_billing_at' => null,
        ]);
        $anfrage = [
            'name' => 'Maria Beispiel',
            'email' => 'maria.beispiel@example.org',
            'nummer' => $zukunft->nummer,
            'nachricht' => null,
            'art' => 'außerordentliche Kündigung',
            'grund' => 'Ich darf laut Attest längere Zeit nicht tanzen.',
            'zum' => 'nächstmöglicher Zeitpunkt',
            'eingang' => now('Europe/Berlin')->format('d.m.Y, H:i') . ' Uhr',
        ];

        $widerruf = ['name' => $anfrage['name'], 'email' => $anfrage['email'], 'vertrag' => 'Club-Mitgliedschaft ' . $zukunft->nummer, 'eingang' => $anfrage['eingang']];

        // Teil B: Kursende, nächster Kurs, Upgrade
        $heuteTag = CarbonImmutable::today('Europe/Berlin');
        $laufend = $this->beispiel(Membership::ACTIVE);
        $alt = $this->kurs('Salsa A1', $heuteTag->subDays(28), '18:00:00', '19:00:00');
        $naechster = $this->kurs('Salsa A2', $heuteTag->addDays(21), '20:00:00', '21:00:00');
        $bachata = $this->kurs('Bachata A1', $heuteTag->addDays(16), '19:00:00', '20:00:00');
        $vorschlaege = collect([$naechster, $bachata]);
        $beendet = $this->kurs('Salsa A1', $heuteTag->subDays(50), '18:00:00', '19:00:00');
        $hoch = $this->beispiel(Membership::ACTIVE, ['umfang' => 'alle', 'preis_cent' => 13900]);
        $upgrade = new MembershipUpgrade(['von_umfang' => '2h', 'nach_umfang' => 'alle', 'von_preis_cent' => 9900, 'nach_preis_cent' => 13900, 'gilt_ab' => $hoch->next_billing_at]);

        $probestunde = ['name' => $anfrage['name'], 'telefon' => '0176 12345678', 'email' => $anfrage['email'], 'tanzstil' => 'Salsa Cubana', 'personen' => 'zu zweit', 'termin' => 'Di oder Do ab 19 Uhr', 'nachricht' => 'Wir haben noch nie getanzt.'];

        return [
            ['Anmeldung eingegangen (Bestätigung dauert)', 'Kunde', new AboAnmeldungEingegangen($this->beispiel(Membership::PENDING))],
            ['Bestätigung Karte, Start später, neues Konto + Passwort festlegen', 'Kunde', new AboBestaetigung($zukunft, url('/reset-password/beispiel-token?konto=12345'))],
            ['Bestätigung SEPA, Start heute, bestehendes Konto', 'Kunde', new AboBestaetigung($heute)],
            ['Neue Club-Mitgliedschaft', 'Schule', new AboSchuleNeu($zukunft)],
            ['Kündigung im Konto', 'Kunde', new AboKuendigungBestaetigung($gekuendigt)],
            ['Kündigung im Konto', 'Schule', new AboSchuleKuendigung($gekuendigt)],
            ['Schule kündigt in Stripe', 'Kunde', new AboBeendetDurchSchule($gekuendigt)],
            ['Stripe beendet das Abo nach Fehlzahlung', 'Kunde', new AboBeendetDurchSchule($gekuendigt, wegenZahlung: true)],
            ['Kündigungsanfrage ohne Login', 'Kunde', new KuendigungsanfrageKunde($anfrage)],
            ['Kündigungsanfrage ohne Login', 'Schule', new KuendigungsanfrageSchule($anfrage)],
            ['Zahlung fehlgeschlagen', 'Schule', new AboSchuleZahlungFehlgeschlagen($this->beispiel(Membership::PAST_DUE, startHeute: true))],
            ['Rückbuchung durch den Kunden', 'Schule', new AboSchuleRueckbuchung($heute, '99 €')],
            ['Widerruf über die Website', 'Kunde', new WiderrufKunde($widerruf)],
            ['Widerruf über die Website', 'Schule', new WiderrufSchule($widerruf)],
            ['Nächster Kurs gewählt', 'Kunde', new KursGewaehlt($laufend, $naechster)],
            ['Kurs getauscht', 'Kunde', new KursGewaehlt($laufend, $bachata, $naechster)],
            ['Kurs von der Schule zugeordnet', 'Kunde', new KursGewaehlt($laufend, $naechster, null, true)],
            ['Nächster Kurs gewählt', 'Schule', new SchuleKursGewaehlt($laufend, $naechster)],
            ['Kurs getauscht', 'Schule', new SchuleKursGewaehlt($laufend, $bachata, $naechster)],
            ['14 Tage vor Kursende, noch kein nächster Kurs', 'Kunde', new KursendeErinnerung($laufend, $alt, null, $vorschlaege)],
            ['14 Tage vor Kursende, nächster Kurs schon gewählt', 'Kunde', new KursendeErinnerung($laufend, $alt, $naechster, collect())],
            ['3 Tage vor Kursende, noch kein nächster Kurs', 'Kunde', new KursendeErinnerung($laufend, $alt, null, $vorschlaege, letzte: true)],
            ['Montags: Kurse, die in 14 Tagen enden', 'Schule', new SchuleWochenuebersicht([['kurs' => $alt, 'mitglieder' => [
                ['m' => $laufend, 'folgekurs' => $naechster], ['m' => $heute, 'folgekurs' => null],
            ]]])],
            ['7 Tage nach Kursende: Mitglieder ohne Kurs', 'Schule', new SchuleOhneKurs([['m' => $laufend, 'letzter' => $beendet]])],
            ['Upgrade im Konto', 'Kunde', new AboUpgradeBestaetigung($hoch, $upgrade)],
            ['Upgrade im Konto', 'Schule', new AboSchuleUpgrade($hoch, $upgrade)],
            ['Website: flexible Probestunde angefragt', 'Kunde', new ProbestundeAnfrageKunde($probestunde)],
            ['Website: flexible Probestunde angefragt', 'Schule', new ProbestundeAnfrageSchule($probestunde)],
            ['Website: Nachricht über das Kontaktformular', 'Schule', new KontaktNachrichtSchule(['name' => $anfrage['name'], 'email' => $anfrage['email'], 'subject' => 'Frage zu Salsa A1', 'message' => "Hallo,\nist im nächsten Kurs noch Platz?"])],
        ];
    }

    /** Beispiel-Mitgliedschaft nur im Speicher, nie in der Datenbank. */
    private function beispiel(string $status, array $extra = [], bool $startHeute = false): Membership
    {
        $start = CarbonImmutable::today('Europe/Berlin')->addDays($startHeute ? 0 : 34);

        $m = (new Membership())->forceFill($extra + [
            'id' => 99999,
            'laufzeit_monate' => 12,
            'umfang' => '2h',
            'preis_cent' => 9900,
            'status' => $status,
            'start_date' => $start->toDateString(),
            'min_term_end' => $start->addMonthsNoOverflow(12)->subDay()->toDateString(),
            'next_billing_at' => ($startHeute ? $start->addMonthNoOverflow() : $start)->setTime(12, 0),
            'confirmed_at' => $status === Membership::PENDING ? null : now(),
            'kontakt_name' => 'Maria Beispiel',
            'kontakt_email' => 'maria.beispiel@example.org',
            'kontakt_telefon' => '06232 123456',
            'zahlungsart' => 'card',
        ]);

        return $m->setRelation('customer', null)->setRelation('kurse', $m->newCollection([
            $this->kurs('Salsa A1', $start, '18:00:00', '19:00:00'),
            $this->kurs('Bachata A1', $start->addDays(3), '20:00:00', '21:00:00'),
        ]));
    }

    private function kurs(string $name, CarbonImmutable $beginn, string $von, string $bis): Course
    {
        $ort = (new Location())->forceFill(['name' => 'Tanzstudio', 'address' => 'Brunckstraße 8', 'zip' => '67346', 'city' => 'Speyer']);

        return (new Course())->forceFill([
            'name' => $name,
            'start_date' => $beginn->toDateString(),
            'end_date' => $beginn->addWeeks(6)->subDays(7)->toDateString(), // sechs Termine
            'schedule_time_from' => $von,
            'schedule_time_to' => $bis,
        ])->setRelation('location', $ort);
    }
}
