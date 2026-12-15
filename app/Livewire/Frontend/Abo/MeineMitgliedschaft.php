<?php

namespace App\Livewire\Frontend\Abo;

use App\Models\Membership;
use App\Services\Abo\AboFehler;
use App\Services\Abo\AboKurse;
use App\Services\Abo\AboTermine;
use App\Services\Abo\Mitgliedschaften;
use Livewire\Component;

/**
 * „Meine Mitgliedschaft“ im Kundenkonto (/konto), docs/01-abo.md 1.5.
 * Zeigt ausschließlich Mitgliedschaften des eingeloggten Kunden – die ID kommt nie aus dem Browser.
 */
class MeineMitgliedschaft extends Component
{
    public ?string $meldung = null;

    public ?string $fehler = null;

    private function membership(): ?Membership
    {
        $kunde = auth()->guard('customer')->user();
        if (!$kunde) {
            return null;
        }

        // Laufende zuerst, sonst die zuletzt bestätigte/beendete (keine abgebrochenen Anmeldungen).
        return Membership::with('kurse.location')
            ->where('customer_id', $kunde->id)
            ->where(fn ($q) => $q->whereIn('status', Membership::LAUFEND)->orWhereNotNull('confirmed_at'))
            ->orderByRaw("CASE WHEN status IN ('scheduled','active','rolling','cancelled','past_due') THEN 0 ELSE 1 END")
            ->latest('id')
            ->first();
    }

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
            'kurse' => $m ? $m->kurse->map(fn ($k) => ['name' => $k->name, 'termin' => AboKurse::terminLang($k)])->all() : [],
            'kuendigungsEnde' => $m && $m->kannGekuendigtWerden() ? AboTermine::datum(AboTermine::kuendigungsTermin($m)['letzter_tag']) : null,
        ]);
    }
}
