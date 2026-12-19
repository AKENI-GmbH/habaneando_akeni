<?php

namespace App\Services\Abo;

use App\Mail\Abo\AboSchuleUpgrade;
use App\Mail\Abo\AboUpgradeBestaetigung;
use App\Models\Membership;
use App\Models\MembershipUpgrade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Upgrade um eine Stufe: 1 Std. → 2 Std. → Alle Kurse (Regel Jenny 15.12.2026, docs/01-abo.md Paket 2 Nr. 3).
 * Neuer Preis derselben Laufzeit ab der nächsten Abbuchung, keine anteilige Nachberechnung, Mindestlaufzeit bleibt.
 * Der zusätzliche Kurs kann sofort gewählt werden.
 */
class Upgrade
{
    public function __construct(private StripeAbo $stripe, private Mitgliedschaften $mitgliedschaften)
    {
    }

    /** @return array{umfang:string, tarif:string, preis:string, preis_cent:int, gilt_ab:string}|null */
    public static function angebot(Membership $m): ?array
    {
        $stufen = array_keys(config('abo.umfaenge'));
        $ziel = $stufen[array_search($m->umfang, $stufen, true) + 1] ?? null;

        $moeglich = $ziel
            && in_array($m->status, [Membership::SCHEDULED, Membership::ACTIVE, Membership::ROLLING, Membership::CANCELLED], true)
            && $m->stripe_subscription_id
            && $m->next_billing_at?->isFuture() // ohne weitere Abbuchung wäre das Upgrade kostenlos
            && AboTarif::gibtEs($m->laufzeit_monate, $ziel);

        return $moeglich ? [
            'umfang' => $ziel,
            'tarif' => AboTarif::text($m->laufzeit_monate, $ziel),
            'preis' => AboTarif::euro(AboTarif::preisCent($m->laufzeit_monate, $ziel)),
            'preis_cent' => AboTarif::preisCent($m->laufzeit_monate, $ziel),
            'gilt_ab' => AboTermine::datum($m->next_billing_at),
        ] : null;
    }

    /** @param string $umfang Stufe, die der Kunde bestätigt hat – schützt beim Doppelklick vor zwei Stufen auf einmal */
    public function ausfuehren(Membership $m, string $umfang): MembershipUpgrade
    {
        $lock = Cache::lock("abo-upgrade:{$m->id}", 30);

        if (!$lock->get()) {
            throw new AboFehler('Dein Upgrade wird gerade schon verarbeitet. Bitte einen Moment Geduld.');
        }

        try {
            $m->refresh();
            $angebot = self::angebot($m);

            if (!$angebot || $angebot['umfang'] !== $umfang) {
                throw new AboFehler('Dieses Upgrade ist nicht möglich. Bitte lade die Seite neu oder schreib uns an info@habaneando.com.');
            }

            try {
                $sub = $this->stripe->wechslePreis($m->stripe_subscription_id, $this->stripe->preisId($m->laufzeit_monate, $umfang));
            } catch (\Throwable $e) {
                Log::error('Abo: Upgrade in Stripe fehlgeschlagen', ['membership_id' => $m->id, 'fehler' => class_basename($e)]);
                throw new AboFehler('Das Upgrade konnte gerade nicht gespeichert werden. Bitte versuche es später noch einmal oder schreib uns an info@habaneando.com.');
            }

            $upgrade = DB::transaction(function () use ($m, $angebot, $sub) {
                $m = Membership::whereKey($m->id)->lockForUpdate()->firstOrFail();
                $vorher = [$m->umfang, $m->preis_cent];

                $m->fill(['umfang' => $angebot['umfang'], 'preis_cent' => $angebot['preis_cent']]);
                $this->mitgliedschaften->synchronisiere($m, $sub); // speichert, inkl. nächster Abbuchung

                return MembershipUpgrade::create([
                    'membership_id' => $m->id,
                    'von_umfang' => $vorher[0],
                    'von_preis_cent' => $vorher[1],
                    'nach_umfang' => $m->umfang,
                    'nach_preis_cent' => $m->preis_cent,
                    'gilt_ab' => ($m->next_billing_at ?? now())->copy()->setTimezone(AboTermine::zone())->toDateString(),
                ]);
            });
        } finally {
            $lock->release();
        }

        $m->refresh()->loadMissing('customer');

        try {
            Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new AboUpgradeBestaetigung($m, $upgrade));
            Mail::to((string) config('abo.notify_email'))->send(new AboSchuleUpgrade($m, $upgrade));
        } catch (\Throwable $e) {
            Log::error('Abo: Mail zum Upgrade konnte nicht gesendet werden', ['membership_id' => $m->id, 'fehler' => class_basename($e)]);
        }

        return $upgrade;
    }
}
