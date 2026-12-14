<?php

namespace App\Livewire\Frontend\Abo;

use App\Models\Course;
use App\Models\CourseCategory;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * DEMO: Neuer Anmelde-Flow fürs Abomodell (A Tarif → B Kurse → C Zahlung → D Bestätigung).
 *
 * Es wird NICHTS gespeichert: keine Datenbankeinträge, keine Zahlung, keine IBAN.
 * Route nur aktiv mit ABO_FLOW_ENABLED=true (config/abo.php).
 *
 * TODO vor dem Livegang (siehe docs/abomodell/ABOMODELL.md und Briefing C.3):
 *  - Laufzeiten klären (Entwurf 27.11.: 3/12/24, ABOMODELL R-01: 1/6/12)
 *  - Zahlung über Stripe statt IBAN-Feld? (ABOMODELL R-22) bzw. SEPA-Mandatstext inkl.
 *    Gläubiger-ID und Mandatsreferenz
 *  - Widerrufsbelehrung, Link zur Datenschutzerklärung im Zahlungsschritt
 *  - Kündigungsbutton nach § 312k BGB („Verträge hier kündigen“)
 *  - Bestätigungsmail nach Schritt D
 *  - Speichern der Mitgliedschaft + gewählten Kurse (Admin), Kundenkonto ja/nein
 */
class AboAnmeldung extends Component
{
    public const SCHRITTE = ['A' => 'Tarif', 'B' => 'Kurse', 'C' => 'Zahlung', 'D' => 'Bestätigung'];

    public string $schritt = 'A';

    public int $laufzeit;

    public string $umfang;

    /** Gewählte Termine: [subcategory_id => course_id|null] */
    public array $auswahl = [];

    public string $name = '';

    public string $email = '';

    /** Wird nur geprüft, nie gespeichert; nach dem Buchen sofort geleert. */
    public string $iban = '';

    public bool $agb = false;

    /** Interner Merker für das Scrollen nach Schrittwechsel (nicht an den Browser gesendet). */
    protected ?string $schrittVorher = null;

    /** Demo-Buchungsnummer für Schritt D (keine echte Buchung). */
    public ?string $demoId = null;

    public function mount(): void
    {
        abort_unless(config('abo.enabled'), 404);

        $this->laufzeit = (int) config('abo.vorauswahl.laufzeit');
        $this->umfang = (string) config('abo.vorauswahl.umfang');

        foreach (config('abo.kurse') as $kurs) {
            $this->auswahl[$kurs['subcategory_id']] = null;
        }
    }

    // ---------------------------------------------------------------- Schritt A

    public function waehleTarif(int $laufzeit, string $umfang): void
    {
        if (!isset(config('abo.preise')[$laufzeit][$umfang])) {
            return;
        }

        $this->laufzeit = $laufzeit;
        $this->umfang = $umfang;
        $this->kuerzeAuswahlAufLimit();
    }

    public function getPreisProperty(): int
    {
        return (int) config('abo.preise')[$this->laufzeit][$this->umfang];
    }

    public function getKursLimitProperty(): ?int
    {
        return config('abo.umfaenge')[$this->umfang]['kurse'];
    }

    public function getTarifTextProperty(): string
    {
        return config('abo.laufzeiten')[$this->laufzeit] . ' · ' . config('abo.umfaenge')[$this->umfang]['kurz'];
    }

    // ---------------------------------------------------------------- Schritt B

    public function updatedAuswahl($value, $key): void
    {
        $this->auswahl[$key] = $value === '' || $value === null ? null : (int) $value;

        $limit = $this->kursLimit;
        if ($limit !== null && $this->anzahlGewaehlt() > $limit) {
            // Zuletzt gewählten Kurs wieder abwählen und Hinweis zeigen
            $this->auswahl[$key] = null;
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

        foreach (config('abo.kurse') as $kurs) {
            $termine = Course::where('subcategory_id', $kurs['subcategory_id'])
                ->where('status', true)
                ->whereDate('start_date', '>=', now()->toDateString())
                ->orderBy('start_date')
                ->get()
                ->map(fn (Course $c) => [
                    'id' => $c->id,
                    'text' => $this->terminText($c),
                    'ausgebucht' => (bool) $c->is_sold_out,
                ])
                ->all();

            $karten[] = $kurs + ['termine' => $termine, 'bild' => $this->kategorieBild($kurs['kategorie_slug'])];
        }

        return $karten;
    }

    private function terminText(Course $c): string
    {
        $start = Carbon::parse($c->start_date)->format('d.m.');

        return "{$c->day_abbreviation} {$c->schedule_time_from}–{$c->schedule_time_to} Uhr · ab {$start}";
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
        $titel = collect(config('abo.kurse'))->keyBy('subcategory_id');

        return Course::whereIn('id', array_filter($this->auswahl))
            ->orderBy('start_date')
            ->get()
            ->map(fn (Course $c) => [
                'kurz' => $titel[$c->subcategory_id]['kurz'] ?? $c->name,
                'termin' => $this->terminText($c),
                'start' => Carbon::parse($c->start_date),
            ])
            ->all();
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

        return true;
    }

    // ---------------------------------------------------------------- Schritt C

    private function buchen(): void
    {
        $this->iban = strtoupper(preg_replace('/\s+/', '', $this->iban));

        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'iban' => ['required', function ($attr, $value, $fail) {
                if (!self::istGueltigeIban($value)) {
                    $fail('Bitte gib eine gültige IBAN ein.');
                }
            }],
            'agb' => 'accepted',
        ], [
            'name.required' => 'Bitte gib deinen Namen ein.',
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'iban.required' => 'Bitte gib deine IBAN ein.',
            'agb.accepted' => 'Bitte bestätige, dass du die AGB gelesen hast.',
        ]);

        // DEMO: Hier würde später die Mitgliedschaft angelegt (Stripe / SEPA-Mandat).
        // Die IBAN wird nicht gespeichert und sofort verworfen.
        $this->iban = '';
        $this->demoId = 'DEMO-' . Str::upper(Str::random(8));
        $this->schritt = 'D';
    }

    /** IBAN-Prüfung nach ISO 13616 (Prüfziffer Mod 97). */
    public static function istGueltigeIban(string $iban): bool
    {
        $iban = strtoupper(preg_replace('/\s+/', '', $iban));

        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        if (str_starts_with($iban, 'DE') && strlen($iban) !== 22) {
            return false;
        }

        $umgestellt = substr($iban, 4) . substr($iban, 0, 4);
        $zahl = preg_replace_callback('/[A-Z]/', fn ($m) => (string) (ord($m[0]) - 55), $umgestellt);

        $rest = 0;
        foreach (str_split($zahl, 7) as $teil) {
            $rest = (int) (($rest . $teil) % 97);
        }

        return $rest === 1;
    }

    // ---------------------------------------------------------------- Schritt D

    /** dataLayer-Payload für GTM (Teil A, 4.5). Keine personenbezogenen Daten. */
    public function trackingPayload(): array
    {
        return [
            'event' => 'kurs_anmeldung',
            'transaction_id' => $this->demoId,
            'value' => $this->preis,
            'currency' => 'EUR',
            'tarif_laufzeit' => config('abo.laufzeiten')[$this->laufzeit],
            'tarif_umfang' => config('abo.umfaenge')[$this->umfang]['kurz'],
        ];
    }

    /** Nach jedem Schrittwechsel im Browser nach oben zur Fortschrittsanzeige scrollen. */
    public function dehydrate(): void
    {
        if ($this->schrittVorher !== null && $this->schrittVorher !== $this->schritt) {
            $this->dispatch('abo-schritt');
        }
    }

    public function hydrate(): void
    {
        $this->schrittVorher = $this->schritt;
    }

    public function render()
    {
        return view('livewire.frontend.abo.abo-anmeldung', [
            'karten' => $this->schritt === 'B' ? $this->kursKarten() : [],
            'gewaehlt' => in_array($this->schritt, ['C', 'D']) ? $this->gewaehlteKurse() : [],
        ])->title('Anmeldung');
    }
}
