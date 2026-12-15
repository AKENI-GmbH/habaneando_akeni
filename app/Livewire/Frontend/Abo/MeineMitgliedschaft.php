<?php

namespace App\Livewire\Frontend\Abo;

use App\Models\Membership;
use App\Services\Abo\AboFehler;
use App\Services\Abo\AboKurse;
use App\Services\Abo\AboTarif;
use App\Services\Abo\AboTermine;
use App\Services\Abo\Kurswahl;
use App\Services\Abo\Mitgliedschaften;
use App\Services\Abo\Upgrade;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * „Meine Mitgliedschaft“ im Kundenkonto (/konto), docs/01-abo.md 1.5.
 * Zeigt ausschließlich Mitgliedschaften des eingeloggten Kunden – die ID kommt nie aus dem Browser.
 */
class MeineMitgliedschaft extends Component
{
    public ?string $meldung = null;

    public ?string $fehler = null;

    /** Kursauswahl aufgeklappt? */
    public bool $wahlOffen = false;

    /** Kurs, der getauscht werden soll (null = zusätzlicher bzw. nächster Kurs). */
    public ?int $stattKurs = null;

    public ?string $neuerKurs = null;

    /** "frau" | "mann" – nur nötig, wenn ein Paarkurs gewählt wird und es noch nicht bekannt ist. */
    public string $tanzrolle = '';

    private function membership(): ?Membership
    {
        $kunde = auth()->guard('customer')->user();
        if (!$kunde) {
            return null;
        }

        // Laufende zuerst, sonst die zuletzt bestätigte/beendete (keine abgebrochenen Anmeldungen).
        return Membership::with(['kurse.location', 'kurse.subcategory.category'])
            ->where('customer_id', $kunde->id)
            ->where(fn ($q) => $q->whereIn('status', Membership::LAUFEND)->orWhereNotNull('confirmed_at'))
            ->orderByRaw("CASE WHEN status IN ('scheduled','active','rolling','cancelled','past_due') THEN 0 ELSE 1 END")
            ->latest('id')
            ->first();
    }

    // ---------------------------------------------------------------- Kurs wählen und tauschen (R-27)

    public function oeffneWahl(?int $stattKurs = null): void
    {
        $this->reset('meldung', 'fehler', 'neuerKurs');
        $this->stattKurs = $stattKurs;
        $this->wahlOffen = true;
    }

    public function schliesseWahl(): void
    {
        $this->reset('fehler', 'neuerKurs', 'stattKurs', 'wahlOffen');
    }

    public function kursWaehlen(Kurswahl $kurswahl): void
    {
        $this->reset('meldung', 'fehler');
        $m = $this->membership();

        if (!$m || !$this->darfAendern($m)) {
            return;
        }

        if (!$this->neuerKurs) {
            $this->fehler = 'Bitte wähle einen Kurs.';
            return;
        }

        try {
            $kurs = $kurswahl->waehlen($m, (int) $this->neuerKurs, $this->tanzrolle ?: null, $this->stattKurs);
            $this->schliesseWahl();
            $this->meldung = "{$kurs->name} ist eingetragen. Eine Bestätigung haben wir dir per E-Mail geschickt.";
        } catch (AboFehler $e) {
            $this->fehler = $e->getMessage();
        }
    }

    // ---------------------------------------------------------------- Upgrade (R-28)

    /** $umfang ist die im Dialog angezeigte Stufe. Preis und erlaubte Stufe bestimmt der Server. */
    public function hochstufen(string $umfang, Upgrade $upgrade): void
    {
        $this->reset('meldung', 'fehler');
        $m = $this->membership();

        if (!$m || !$this->darfAendern($m)) {
            return;
        }

        try {
            $u = $upgrade->ausfuehren($m, $umfang);
            $this->meldung = "Dein Upgrade ist bestätigt. Ab der Abbuchung am {$u->gilt_ab->format('d.m.Y')} zahlst du {$u->nach_preis} im Monat. Deinen weiteren Kurs kannst du sofort wählen.";
        } catch (AboFehler $e) {
            $this->fehler = $e->getMessage();
        }
    }

    private function darfAendern(Membership $m): bool
    {
        if (RateLimiter::attempt("abo-konto:{$m->id}", 20, fn () => true, 600)) {
            return true;
        }

        $this->fehler = 'Das waren viele Änderungen in kurzer Zeit. Bitte versuche es in ein paar Minuten noch einmal.';

        return false;
    }

    // ---------------------------------------------------------------- Kündigung

    public function kuendigen(Mitgliedschaften $mitgliedschaften): void
    {
        $this->fehler = null;
        $m = $this->membership();

        if (!$m || !$m->kannGekuendigtWerden()) {
            $this->fehler = 'Diese Club-Mitgliedschaft kann nicht online gekündigt werden. Bitte schreib uns an info@habaneando.com.';
            return;
        }

        try {
            $m = $mitgliedschaften->kuendigen($m);
            $this->meldung = 'Deine Kündigung ist eingegangen. Deine Club-Mitgliedschaft endet am ' . AboTermine::datum($m->ends_at) . '. Eine Bestätigung haben wir dir per E-Mail geschickt.';
        } catch (AboFehler $e) {
            $this->fehler = $e->getMessage();
        }
    }

    public function render()
    {
        $m = $this->membership();

        return view('livewire.frontend.abo.meine-mitgliedschaft', [
            'm' => $m,
            'kurse' => $m ? $m->kurse->map(fn ($k) => [
                'id' => $k->id,
                'name' => $k->name,
                'termin' => AboKurse::terminLang($k),
                'zeitraum' => AboKurse::zeitraum($k),
                'status' => Kurswahl::status($k),
            ])->all() : [],
            'upgrade' => $m ? Upgrade::angebot($m) : null,
        ] + $this->wahlDaten($m) + [
            'kuendigungsEnde' => $m && $m->kannGekuendigtWerden() ? AboTermine::datum(AboTermine::kuendigungsTermin($m)['letzter_tag']) : null,
        ]);
    }

    private function wahlDaten(?Membership $m): array
    {
        if (!$m || !$m->istLaufend()) {
            return ['limit' => null, 'belegt' => 0, 'kannWaehlen' => false, 'brauchtFolgekurs' => collect(), 'optionen' => collect(), 'rolleNoetig' => false, 'stattName' => null];
        }

        $optionen = $this->wahlOffen ? Kurswahl::optionen($m, $this->stattKurs) : collect();
        $gewaehlt = $optionen->first(fn ($o) => (string) $o['kurs']->id === (string) $this->neuerKurs)['kurs'] ?? null;

        return [
            'limit' => AboTarif::kursLimit($m->umfang),
            'belegt' => Kurswahl::belegt($m->kurse),
            'kannWaehlen' => true,
            'brauchtFolgekurs' => Kurswahl::ohneFolgekurs($m),
            'optionen' => $optionen,
            'rolleNoetig' => $gewaehlt && !$m->tanzrolle && AboKurse::enthaeltPaarkurs([$gewaehlt]),
            'stattName' => $m->kurse->firstWhere('id', $this->stattKurs)?->name,
        ];
    }
}
