<?php

namespace App\Livewire\Frontend\Abo;

use App\Models\Membership;
use App\Services\Abo\AboKurse;
use App\Services\Abo\AboTermine;
use App\Services\Abo\StripeAbo;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Schritt D: Seite nach der Rückkehr von Stripe. Zeigt NUR den Stand an.
 * Bestätigt wird ausschließlich per Webhook (Mitgliedschaften::bestaetigen) – Neuladen ändert nichts.
 */
class AboDanke extends Component
{
    #[Locked]
    public ?int $membershipId = null;

    /** bestaetigt | sepa | warte | unbekannt */
    public string $stand = 'unbekannt';

    public int $abfragen = 0;

    public ?array $trackingEvent = null;

    public function mount(): void
    {
        abort_unless(config('abo.enabled'), 404);

        $sessionId = (string) request()->query('session_id', '');
        $m = $sessionId !== '' ? Membership::where('stripe_checkout_session_id', $sessionId)->first() : null;

        if (!$m) {
            return;
        }

        $this->membershipId = $m->id;
        session()->forget('abo.entwurf');

        $this->stand = $this->ermittleStand($m, $sessionId);

        // Tracking (Teil A, 4.5) nur einmal pro Anmeldung und nur, wenn eingeschaltet. Keine personenbezogenen Daten.
        if (config('abo.tracking_enabled') && !session()->has("abo.getrackt.{$m->id}")) {
            session()->put("abo.getrackt.{$m->id}", true);
            $this->trackingEvent = [
                'event' => 'kurs_anmeldung',
                'transaction_id' => $m->nummer,
                'value' => $m->preis_cent / 100,
                'currency' => 'EUR',
                'tarif_laufzeit' => config('abo.laufzeiten')[$m->laufzeit_monate] ?? $m->laufzeit_monate,
                'tarif_umfang' => config('abo.umfaenge')[$m->umfang]['kurz'] ?? $m->umfang,
            ];
        }
    }

    private function ermittleStand(Membership $m, string $sessionId): string
    {
        if ($m->confirmed_at) {
            return 'bestaetigt';
        }

        try {
            $session = app(StripeAbo::class)->checkoutSession($sessionId);
            if (($session->payment_status ?? null) === 'unpaid') {
                return 'sepa';
            }
        } catch (\Throwable) {
            // Anzeige ist nur informativ
        }

        return 'warte';
    }

    /** Wird alle paar Sekunden aufgerufen, solange der Webhook noch nicht da war. */
    public function aktualisiere(): void
    {
        $this->abfragen++;
        $m = $this->membership();

        if ($m?->confirmed_at) {
            $this->stand = 'bestaetigt';
        }
    }

    private function membership(): ?Membership
    {
        return $this->membershipId ? Membership::with('kurse.location')->find($this->membershipId) : null;
    }

    public function render()
    {
        $m = $this->membership();

        return view('livewire.frontend.abo.abo-danke', [
            'm' => $m,
            'kurse' => $m ? $m->kurse->map(fn ($k) => AboKurse::terminText($k))->all() : [],
            'start' => $m ? AboTermine::datum($m->start_date) : null,
        ])->title('Anmeldung');
    }
}
