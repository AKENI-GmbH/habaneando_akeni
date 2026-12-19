<?php

namespace App\Livewire\Frontend\Abo;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Services\Abo\AboFehler;
use App\Services\Abo\AboKontoVorhanden;
use App\Services\Abo\AboKurse;
use App\Services\Abo\AboTarif;
use App\Services\Abo\AboTermine;
use App\Services\Abo\Mitgliedschaften;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use App\Traits\Formularschutz;
use Livewire\Component;

/**
 * Anmelde-Flow fürs Abomodell (A Tarif → B Kurse → C Zahlung → D Bestätigung), docs/01-abo.md 1.2.
 *
 * - Preise/Tarife nur aus config/abo.php (AboTarif), Kurswahl wird serverseitig geprüft (AboKurse).
 * - „Zahlungspflichtig bestellen“ legt die Mitgliedschaft als `pending` an und leitet zu Stripe Checkout
 *   (Karte oder SEPA-Lastschrift). Keine IBAN auf unserer Seite.
 * - Schritt D ist die Seite AboDanke (nach der Rückkehr von Stripe). Bestätigt wird nur per Webhook.
 * - Route nur aktiv mit ABO_FLOW_ENABLED=true.
 */
class AboAnmeldung extends Component
{
    use Formularschutz;

    public const SCHRITTE = ['A' => 'Tarif', 'B' => 'Kurse', 'C' => 'Zahlung', 'D' => 'Bestätigung'];

    private const ENTWURF = 'abo.entwurf';

    public string $schritt = 'A';

    public int $laufzeit;

    public string $umfang;

    /** Gewählte Termine: [subcategory_id => course_id|null] */
    public array $auswahl = [];

    public string $name = '';

    public string $email = '';

    public string $telefon = '';

    /** "frau" | "mann" – Pflicht, sobald ein Paarkurs gewählt ist (zählt in der Kursansicht). */
    public string $tanzrolle = '';

    public bool $agb = false;

    /** Zustimmung zum Beginn vor Ablauf der Widerrufsfrist (nur nötig, wenn der Kurs vorher startet). */
    public bool $sofortbeginn = false;

    /** E-Mail gehört zu einem bestehenden Konto → Login-Hinweis zeigen. */
    public bool $kontoVorhanden = false;

    /** Kunde kommt von Stripe zurück, ohne bezahlt zu haben. */
    public bool $abgebrochen = false;

    /** Interner Merker für das Scrollen nach Schrittwechsel (nicht an den Browser gesendet). */
    protected ?string $schrittVorher = null;

    public function mount(): void
    {
        abort_unless(config('abo.enabled'), 404);

        $this->laufzeit = (int) config('abo.vorauswahl.laufzeit');
        $this->umfang = (string) config('abo.vorauswahl.umfang');

        foreach (config('abo.kurse') as $kurs) {
            $this->auswahl[$kurs['subcategory_id']] = null;
        }

        $this->ladeEntwurf();

        if ($kunde = $this->kunde()) {
            $this->name = trim($kunde->full_name);
            $this->email = (string) $kunde->email;
            $this->telefon = $this->telefon ?: (string) $kunde->phone;
        }

        if (request()->boolean('abgebrochen')) {
            $this->abgebrochen = true;
            $this->schritt = $this->anzahlGewaehlt() > 0 ? 'C' : 'A';
        }
    }

    protected function kunde(): ?\App\Models\Customer
    {
        return auth()->guard('customer')->user();
    }

    // ---------------------------------------------------------------- Schritt A

    public function waehleTarif(int $laufzeit, string $umfang): void
    {
        if (!AboTarif::gibtEs($laufzeit, $umfang)) {
            return;
        }

        $this->laufzeit = $laufzeit;
        $this->umfang = $umfang;
        $this->kuerzeAuswahlAufLimit();
    }

    /** Tarif direkt im Browser manipuliert (z. B. Laufzeit 6)? Dann ignorieren und Vorauswahl nehmen. */
    public function updated(string $feld): void
    {
        if (in_array($feld, ['laufzeit', 'umfang'], true) && !AboTarif::gibtEs($this->laufzeit, $this->umfang)) {
            $this->laufzeit = (int) config('abo.vorauswahl.laufzeit');
            $this->umfang = (string) config('abo.vorauswahl.umfang');
        }

        if (in_array($feld, ['laufzeit', 'umfang'], true)) {
            $this->kuerzeAuswahlAufLimit();
        }
    }

    public function getPreisProperty(): int
    {
        return (int) config('abo.preise')[$this->laufzeit][$this->umfang];
    }

    public function getKursLimitProperty(): ?int
    {
        return AboTarif::kursLimit($this->umfang);
    }

    public function getTarifTextProperty(): string
    {
        return AboTarif::text($this->laufzeit, $this->umfang);
    }

    // ---------------------------------------------------------------- Schritt B

    public function updatedAuswahl($value, $key): void
    {
        $sid = (int) $key;

        // Nur bekannte Kurskarten; alles andere ignorieren (manipulierte Anfrage).
        if (!in_array($sid, AboKurse::unterkategorien(), true)) {
            unset($this->auswahl[$key]);
            return;
        }

        $courseId = $value === '' || $value === null ? null : (int) $value;

        if ($courseId !== null) {
            $kurs = AboKurse::termine($sid)->firstWhere('id', $courseId);

            if (!$kurs || AboKurse::istVoll($kurs)) {
                $this->auswahl[$sid] = null;
                $this->addError('auswahl', 'Dieser Termin ist nicht buchbar. Bitte wähle einen anderen.');
                return;
            }

            $andere = $this->gewaehlteModelle()->where('subcategory_id', '!=', $sid);

            if (AboKurse::startetZuWeitEntfernt($kurs, $andere)) {
                $this->auswahl[$sid] = null;
                $this->addError('auswahl', AboKurse::startAbstandText());
                return;
            }

            if ($anderer = AboKurse::ueberschneidung($kurs, $andere)) {
                $this->auswahl[$sid] = null;
                $this->addError('auswahl', AboKurse::ueberschneidungText($kurs, $anderer));
                return;
            }
        }

        $this->auswahl[$sid] = $courseId;

        $limit = $this->kursLimit;
        if ($limit !== null && $this->anzahlGewaehlt() > $limit) {
            // Zuletzt gewählten Kurs wieder abwählen und Hinweis zeigen
            $this->auswahl[$sid] = null;
            $this->addError('auswahl', "Mit deinem Tarif kannst du {$limit} " . ($limit === 1 ? 'Kurs' : 'Kurse') . ' wählen.');
            return;
        }

        $this->resetErrorBag('auswahl');
    }

    public function anzahlGewaehlt(): int
    {
        return count(array_filter($this->auswahl));
    }

    private function kuerzeAuswahlAufLimit(): void
    {
        $limit = $this->kursLimit;
        if ($limit === null) {
            return;
        }

        $behalten = 0;
        foreach ($this->auswahl as $sid => $courseId) {
            if ($courseId) {
                $behalten < $limit ? $behalten++ : $this->auswahl[$sid] = null;
            }
        }
    }

    /**
     * Kurskarten mit Bild und kommenden Terminen aus den vorhandenen Kursdaten.
     */
    public function kursKarten(): array
    {
        $karten = [];
        $gewaehlt = $this->gewaehlteModelle();

        foreach (config('abo.kurse') as $kurs) {
            $termine = AboKurse::termine((int) $kurs['subcategory_id'])
                ->map(function (Course $c) use ($gewaehlt) {
                    $andere = $gewaehlt->where('subcategory_id', '!=', $c->subcategory_id);
                    $gleichzeitig = AboKurse::ueberschneidung($c, $andere);

                    return [
                        'id' => $c->id,
                        'text' => AboKurse::terminText($c),
                        // Warum der Termin nicht wählbar ist (null = wählbar)
                        'gesperrt' => match (true) {
                            AboKurse::istVoll($c) => 'ausgebucht',
                            $gleichzeitig !== null => 'gleichzeitig mit ' . $gleichzeitig->name,
                            AboKurse::startetZuWeitEntfernt($c, $andere) => 'startet zu weit entfernt',
                            default => null,
                        },
                    ];
                })
                ->all();

            $karten[] = $kurs + ['termine' => $termine, 'bild' => $this->kategorieBild($kurs['kategorie_slug'])];
        }

        return $karten;
    }

    private function kategorieBild(string $slug): string
    {
        static $cache = [];

        if (!isset($cache[$slug])) {
            try {
                $kategorie = CourseCategory::with('header')->where('slug', $slug)->first();
                $cache[$slug] = $kategorie?->header?->cover ? $kategorie->header_image : asset('images/default.jpg');
            } catch (\Throwable) {
                $cache[$slug] = asset('images/default.jpg');
            }
        }

        return $cache[$slug];
    }

    /** Gewählte Kurse mit Termin, sortiert nach Startdatum. */
    public function gewaehlteKurse(): array
    {
        return Course::whereIn('id', array_filter($this->auswahl))
            ->whereIn('subcategory_id', AboKurse::unterkategorien())
            ->orderBy('start_date')
            ->get()
            ->map(fn (Course $c) => [
                'name' => $c->name,
                'termin' => AboKurse::terminText($c),
                'start' => Carbon::parse($c->start_date),
            ])
            ->all();
    }

    private function gewaehlteModelle(): \Illuminate\Support\Collection
    {
        return Course::whereIn('id', array_filter($this->auswahl))->get();
    }

    /** Startdatum, erste Abbuchung, Mindestlaufzeit – für die Hinweisbox in Schritt C. */
    public function eckdaten(): ?array
    {
        $kurse = $this->gewaehlteModelle();
        if ($kurse->isEmpty()) {
            return null;
        }

        $start = AboTermine::startDatum($kurse);

        return [
            'start' => $start->format('d.m.Y'),
            'erste_abbuchung' => AboTermine::abbuchungsStart($start) ? $start->format('d.m.Y') : 'bei Abschluss (heute)',
            'paarkurs' => AboKurse::enthaeltPaarkurs($kurse),
            'kursende' => AboKurse::kursendeText($kurse),
            'start_in_widerrufsfrist' => AboTermine::startInWiderrufsfrist($start),
            'mindestlaufzeit_bis' => AboTermine::mindestlaufzeitEnde($start, $this->laufzeit)->format('d.m.Y'),
        ];
    }

    // ---------------------------------------------------------------- Navigation

    public function weiter(): void
    {
        if ($this->schritt === 'A') {
            $this->schritt = 'B';
        } elseif ($this->schritt === 'B') {
            if ($this->pruefeKurse()) {
                $this->schritt = 'C';
            }
        } elseif ($this->schritt === 'C') {
            $this->buchen();
        }
    }

    public function zurueck(): void
    {
        $this->schritt = match ($this->schritt) {
            'B' => 'A',
            'C' => 'B',
            default => $this->schritt,
        };
    }

    /** Klick auf einen erledigten Schritt in der Fortschrittsanzeige. */
    public function geheZu(string $schritt): void
    {
        $reihenfolge = array_keys(self::SCHRITTE);

        if ($this->schritt !== 'D' && array_search($schritt, $reihenfolge) < array_search($this->schritt, $reihenfolge)) {
            $this->schritt = $schritt;
        }
    }

    private function pruefeKurse(): bool
    {
        $anzahl = $this->anzahlGewaehlt();
        $limit = $this->kursLimit;

        if ($anzahl === 0) {
            $this->addError('auswahl', 'Bitte wähle mindestens einen Kurs und Termin.');
            return false;
        }

        if ($limit !== null && $anzahl < $limit) {
            $this->addError('auswahl', "Mit deinem Tarif kannst du {$limit} Kurse wählen – bitte wähle noch " . ($limit - $anzahl) . ' weiteren.');
            return false;
        }

        try {
            AboKurse::pruefeAuswahl($this->auswahl, $this->umfang);
        } catch (AboFehler $e) {
            $this->addError('auswahl', $e->getMessage());
            return false;
        }

        return true;
    }

    // ---------------------------------------------------------------- Schritt C

    private function buchen(): void
    {
        $this->kontoVorhanden = false;
        $kunde = $this->kunde();

        if ($kunde) {
            $this->email = (string) $kunde->email; // eingeloggt: immer die Konto-Adresse
        }

        $eckdaten = $this->eckdaten();

        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'telefon' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\/\-]*$/'],
            'tanzrolle' => ($eckdaten['paarkurs'] ?? false) ? 'required|in:frau,mann' : 'nullable|in:frau,mann',
            'agb' => 'accepted',
            'sofortbeginn' => ($eckdaten['start_in_widerrufsfrist'] ?? false) ? 'accepted' : 'boolean',
        ], [
            'name.required' => 'Bitte gib deinen Namen ein.',
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'telefon.regex' => 'Bitte gib eine gültige Telefonnummer ein.',
            'tanzrolle.*' => 'Bitte wähle, ob du als Frau oder als Mann tanzt.',
            'sofortbeginn.accepted' => 'Bitte stimme zu, damit du vor Ablauf der Widerrufsfrist starten kannst.',
            'agb.accepted' => 'Bitte bestätige, dass du die AGB gelesen hast.',
        ]);

        if (!$this->pruefeKurse()) {
            $this->schritt = 'B';
            return;
        }

        if ($fehler = $this->formularFehler('abo-anmeldung')) {
            $this->addError('zahlung', $fehler);
            return;
        }

        $schluessel = 'abo-checkout:' . request()->ip();
        if (RateLimiter::tooManyAttempts($schluessel, 10)) {
            $this->addError('zahlung', 'Zu viele Versuche. Bitte warte ein paar Minuten.');
            return;
        }
        RateLimiter::hit($schluessel, 600);

        try {
            $url = app(Mitgliedschaften::class)->starteCheckout(
                $this->laufzeit,
                $this->umfang,
                $this->auswahl,
                ['name' => $this->name, 'email' => $this->email, 'telefon' => $this->telefon ?: null, 'tanzrolle' => $this->tanzrolle ?: null, 'sofortbeginn' => $this->sofortbeginn],
                $kunde,
            );
        } catch (AboKontoVorhanden $e) {
            $this->kontoVorhanden = true;
            $this->addError('email', $e->getMessage());
            return;
        } catch (AboFehler $e) {
            $this->addError('zahlung', $e->getMessage());
            return;
        }

        $this->redirect($url);
    }

    // ---------------------------------------------------------------- Entwurf in der Sitzung

    /** Auswahl überlebt Login und Rückkehr von Stripe. Keine Bank- oder Zahlungsdaten. */
    private function ladeEntwurf(): void
    {
        $e = session(self::ENTWURF);
        if (!is_array($e)) {
            return;
        }

        if (AboTarif::gibtEs((int) ($e['laufzeit'] ?? 0), (string) ($e['umfang'] ?? ''))) {
            $this->laufzeit = (int) $e['laufzeit'];
            $this->umfang = (string) $e['umfang'];
        }

        foreach ((array) ($e['auswahl'] ?? []) as $sid => $courseId) {
            if (array_key_exists((int) $sid, $this->auswahl) && $courseId) {
                $kurs = AboKurse::termine((int) $sid)->firstWhere('id', (int) $courseId);
                $this->auswahl[(int) $sid] = $kurs ? $kurs->id : null;
            }
        }
        $this->kuerzeAuswahlAufLimit();

        $this->name = (string) ($e['name'] ?? '');
        $this->email = (string) ($e['email'] ?? '');
        $this->telefon = (string) ($e['telefon'] ?? '');
        $this->tanzrolle = in_array($e['tanzrolle'] ?? '', ['frau', 'mann'], true) ? $e['tanzrolle'] : '';
        if (in_array($e['schritt'] ?? 'A', ['A', 'B', 'C'], true)) {
            $this->schritt = $e['schritt'];
        }
        if ($this->schritt === 'C' && $this->anzahlGewaehlt() === 0) {
            $this->schritt = 'B';
        }
    }

    private function speichereEntwurf(): void
    {
        session()->put(self::ENTWURF, [
            'laufzeit' => $this->laufzeit,
            'umfang' => $this->umfang,
            'auswahl' => $this->auswahl,
            'name' => $this->name,
            'email' => $this->email,
            'telefon' => $this->telefon,
            'tanzrolle' => $this->tanzrolle,
            'schritt' => $this->schritt,
        ]);
    }

    /** Nach jedem Schrittwechsel im Browser nach oben zur Fortschrittsanzeige scrollen. */
    public function dehydrate(): void
    {
        if ($this->schrittVorher !== null && $this->schrittVorher !== $this->schritt) {
            $this->dispatch('abo-schritt');
        }

        $this->speichereEntwurf();
    }

    public function hydrate(): void
    {
        $this->schrittVorher = $this->schritt;
    }

    public function render()
    {
        return view('livewire.frontend.abo.abo-anmeldung', [
            'karten' => $this->schritt === 'B' ? $this->kursKarten() : [],
            'gewaehlt' => $this->schritt === 'C' ? $this->gewaehlteKurse() : [],
            'eckdaten' => $this->schritt === 'C' ? $this->eckdaten() : null,
            'eingeloggt' => $this->kunde() !== null,
        ])->title('Anmeldung');
    }
}
