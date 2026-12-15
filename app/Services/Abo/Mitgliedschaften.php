<?php

namespace App\Services\Abo;

use App\Mail\Abo\AboAnmeldungEingegangen;
use App\Mail\Abo\AboBeendetDurchSchule;
use App\Mail\Abo\AboBestaetigung;
use App\Mail\Abo\AboKuendigungBestaetigung;
use App\Mail\Abo\AboSchuleKuendigung;
use App\Mail\Abo\AboSchuleNeu;
use App\Mail\Abo\AboSchuleRueckbuchung;
use App\Mail\Abo\AboSchuleZahlungFehlgeschlagen;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\MembershipCourse;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\Subscription;

/**
 * Ablauf einer Abo-Mitgliedschaft: Anmeldung → Stripe Checkout → Bestätigung per Webhook → Kündigung.
 *
 * Grundsätze (AGENTS.md „Sicherheit“):
 * - Preise nur aus config/abo.php (AboTarif), nie aus dem Request.
 * - Bestätigt wird ausschließlich durch verifizierte Webhooks, nie durch die Danke-Seite.
 * - Keine IBAN/Kontodaten bei uns – das erfasst Stripe.
 * - Logs ohne personenbezogene Daten (nur IDs).
 */
class Mitgliedschaften
{
    public function __construct(private StripeAbo $stripe, private Kursplaetze $kursplaetze)
    {
    }

    // ================================================================= Anmeldung (Schritt C)

    /**
     * Legt die Mitgliedschaft als `pending` an (bzw. aktualisiert eine offene) und startet Stripe Checkout.
     *
     * @param array{name:string, email:string, telefon:?string, tanzrolle?:?string, sofortbeginn?:bool} $kontakt
     * @return string URL der Stripe-Bezahlseite
     */
    public function starteCheckout(int $laufzeit, string $umfang, array $auswahl, array $kontakt, ?Customer $kunde): string
    {
        if (!AboTarif::gibtEs($laufzeit, $umfang)) {
            throw new AboFehler('Bitte wähle einen Tarif.');
        }

        $kurse = AboKurse::pruefeAuswahl($auswahl, $umfang);
        $tanzrolle = in_array($kontakt['tanzrolle'] ?? null, ['frau', 'mann'], true) ? $kontakt['tanzrolle'] : null;

        if (!$tanzrolle && AboKurse::enthaeltPaarkurs($kurse)) {
            throw new AboFehler('Bitte wähle, ob du als Frau oder als Mann tanzt.');
        }

        $sofortbeginn = AboTermine::startInWiderrufsfrist(AboTermine::startDatum($kurse));

        if ($sofortbeginn && empty($kontakt['sofortbeginn'])) {
            throw new AboFehler('Dein Kurs beginnt vor Ablauf der Widerrufsfrist. Bitte stimme dem Beginn vorher zu.');
        }

        $email = $kunde ? (string) $kunde->email : Str::lower(trim($kontakt['email']));

        if (!$kunde && Customer::whereRaw('lower(email) = ?', [$email])->exists()) {
            throw new AboKontoVorhanden('Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte melde dich an, dann geht es hier weiter.');
        }

        if ($kunde && Membership::where('customer_id', $kunde->id)->laufend()->exists()) {
            throw new AboFehler('Du hast bereits eine laufende Club-Mitgliedschaft. Du findest sie in deinem Konto.');
        }

        $lock = Cache::lock('abo-checkout:' . sha1($email), 30);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            throw new AboFehler('Deine Anmeldung wird gerade schon verarbeitet. Bitte einen Moment Geduld.');
        }

        try {
            $start = AboTermine::startDatum($kurse);
            $preisCent = AboTarif::preisCent($laufzeit, $umfang);

            [$m, $alteSession] = DB::transaction(function () use ($laufzeit, $umfang, $kurse, $kontakt, $kunde, $email, $start, $preisCent, $tanzrolle, $sofortbeginn) {
                // Offene Anmeldung derselben Person wiederverwenden (Doppelklick, Zurück-Button, erneuter Versuch).
                $m = Membership::where('status', Membership::PENDING)
                    ->where('created_at', '>=', now()->subDays(2))
                    ->when($kunde, fn ($q) => $q->where('customer_id', $kunde->id), fn ($q) => $q->whereNull('customer_id')->where('kontakt_email', $email))
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                $alteSession = $m?->stripe_checkout_session_id;

                $daten = [
                    'customer_id' => $kunde?->id,
                    'laufzeit_monate' => $laufzeit,
                    'umfang' => $umfang,
                    'preis_cent' => $preisCent,
                    'status' => Membership::PENDING,
                    'start_date' => $start->toDateString(),
                    'min_term_end' => AboTermine::mindestlaufzeitEnde($start, $laufzeit)->toDateString(),
                    'kontakt_name' => $kunde ? $kunde->full_name : trim($kontakt['name']),
                    'kontakt_email' => $email,
                    'kontakt_telefon' => ($kontakt['telefon'] ?? null) ?: ($kunde?->phone),
                    'tanzrolle' => $tanzrolle,
                    'sofortbeginn_zugestimmt_at' => $sofortbeginn ? now() : null,
                    'stripe_customer_id' => $kunde
                        ? Membership::where('customer_id', $kunde->id)->whereNotNull('stripe_customer_id')->latest('id')->value('stripe_customer_id')
                        : null,
                    'stripe_checkout_session_id' => null,
                ];

                $m ? $m->update($daten) : $m = Membership::create($daten);

                $m->membershipCourses()->delete();
                foreach ($kurse as $kurs) {
                    MembershipCourse::create(['membership_id' => $m->id, 'course_id' => $kurs->id, 'added_at' => now()]);
                }

                return [$m, $alteSession];
            });

            if ($alteSession) {
                $this->stripe->checkoutAblaufenLassen($alteSession);
            }

            $session = $this->stripe->erstelleCheckout(
                $this->checkoutParameter($m, $start),
                'abo-checkout-' . $m->id . '-' . sha1(json_encode([$laufzeit, $umfang, $kurse->pluck('id'), $email, $m->updated_at?->timestamp]))
            );

            $m->update(['stripe_checkout_session_id' => $session->id]);

            return (string) $session->url;
        } catch (ApiErrorException $e) {
            Log::error('Abo: Stripe Checkout konnte nicht erstellt werden', ['membership_id' => $m->id ?? null, 'stripe_code' => $e->getStripeCode(), 'http_status' => $e->getHttpStatus()]);
            throw new AboFehler('Die Zahlung kann gerade nicht gestartet werden. Bitte versuche es in ein paar Minuten noch einmal.');
        } catch (\RuntimeException $e) {
            if ($e instanceof AboFehler) {
                throw $e;
            }
            Log::error('Abo: Checkout-Fehler', ['membership_id' => $m->id ?? null, 'fehler' => $e->getMessage()]);
            throw new AboFehler('Die Zahlung kann gerade nicht gestartet werden. Bitte versuche es in ein paar Minuten noch einmal.');
        } finally {
            $lock->release();
        }
    }

    /**
     * Zwei Wege (docs/04-abo-korrekturen.md A3, freigegeben von Jenny 15.12.2026):
     * - Start heute: Checkout „subscription“, Stripe zeigt den Monatspreis und bucht sofort ab.
     * - Start später: Checkout „setup“, der Kunde hinterlegt nur Karte bzw. SEPA-Mandat. Das Abo legt der Webhook an
     *   (aboAnlegen). So erscheint bei Stripe kein „x Tage kostenlos“.
     */
    private function checkoutParameter(Membership $m, CarbonImmutable $start): array
    {
        $metadata = ['membership_id' => (string) $m->id, 'mitgliedsnummer' => $m->nummer];

        $parameter = [
            'payment_method_types' => ['card', 'sepa_debit'],
            'client_reference_id' => (string) $m->id,
            'metadata' => $metadata,
            'locale' => 'de',
            'expires_at' => now()->addMinutes(60)->getTimestamp(),
            'success_url' => route('frontend.abo.danke') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('frontend.abo.anmeldung') . '?abgebrochen=1',
        ];

        if (AboTermine::abbuchungsStart($start)) {
            $parameter += [
                'mode' => 'setup',
                'currency' => (string) config('abo.stripe.waehrung', 'eur'),
                'setup_intent_data' => ['description' => $this->stripeBeschreibung($m), 'metadata' => $metadata],
                'custom_text' => ['submit' => ['message' => "Club-Mitgliedschaft {$m->tarif_text}: {$m->preis_euro}/Monat, erste Abbuchung am "
                    . $start->format('d.m.Y') . ', danach monatlich. Heute wird nichts abgebucht.']],
            ];
        } else {
            $parameter += [
                'mode' => 'subscription',
                'line_items' => [['price' => $this->stripe->preisId($m->laufzeit_monate, $m->umfang), 'quantity' => 1]],
                'subscription_data' => ['description' => $this->stripeBeschreibung($m), 'metadata' => $metadata],
            ];
        }

        if ($m->stripe_customer_id) {
            $parameter['customer'] = $m->stripe_customer_id;
        } else {
            $parameter['customer_email'] = $m->kontakt_email;
            if ($parameter['mode'] === 'setup') {
                $parameter['customer_creation'] = 'always';
            }
        }

        return $parameter;
    }

    private function stripeBeschreibung(Membership $m): string
    {
        return 'Club-Mitgliedschaft ' . $m->tarif_text . ' · Start ' . $m->start_date->format('d.m.Y') . ' · ' . $m->nummer;
    }

    // ================================================================= Webhook-Verarbeitung

    /** checkout.session.completed / async_payment_succeeded / async_payment_failed */
    public function checkoutEreignis(object $session, string $typ): void
    {
        $m = $this->sperren($this->findeZuCheckout($session));
        if (!$m) {
            Log::warning('Abo-Webhook: keine Mitgliedschaft zur Checkout-Session', ['session' => $session->id ?? null, 'typ' => $typ]);
            return;
        }

        $m->forceFill(array_filter([
            'stripe_checkout_session_id' => $session->id ?? null,
            'stripe_customer_id' => is_string($session->customer ?? null) ? $session->customer : ($session->customer->id ?? null),
            'stripe_subscription_id' => is_string($session->subscription ?? null) ? $session->subscription : ($session->subscription->id ?? null),
        ]))->save();

        if ($typ === 'checkout.session.completed' && ($session->mode ?? null) === 'setup' && !$m->stripe_subscription_id && !$this->aboAnlegen($m, $session)) {
            return;
        }

        match ($typ) {
            // Karte hinterlegt bzw. SEPA-Mandat erteilt = bestätigt (Entscheidung Jenny 15.12.2026), auch wenn die
            // SEPA-Abbuchung noch läuft (payment_status "unpaid"). Schlägt sie fehl → past_due + Info an die Schule.
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $this->bestaetigen($m),
            'checkout.session.async_payment_failed' => $this->zahlungFehlgeschlagen($m),
            default => null,
        };
    }

    /** Zahlungsmittel ist hinterlegt → Abo mit erster Abbuchung am Startdatum in Stripe anlegen. */
    private function aboAnlegen(Membership $m, object $session): bool
    {
        // Vor dem Anlegen prüfen, sonst würde bei einer doppelten Anmeldung doppelt abgebucht.
        $doppelt = Membership::laufend()->where('id', '!=', $m->id)
            ->where(fn ($q) => $q->whereRaw('lower(kontakt_email) = ?', [Str::lower($m->kontakt_email)])
                ->when($m->customer_id, fn ($q) => $q->orWhere('customer_id', $m->customer_id)))
            ->exists();

        if ($doppelt) {
            Log::error('Abo: Person hat bereits eine laufende Mitgliedschaft – kein zweites Stripe-Abo angelegt, bitte prüfen', ['membership_id' => $m->id]);
            return false;
        }

        $setupIntent = is_string($session->setup_intent) ? $session->setup_intent : $session->setup_intent->id;
        $start = CarbonImmutable::parse($m->start_date->format('Y-m-d'), AboTermine::zone());

        $sub = $this->stripe->legeAboAn(
            $setupIntent,
            $this->stripe->preisId($m->laufzeit_monate, $m->umfang),
            AboTermine::abrechnungsAnker($start)->getTimestamp(),
            $this->stripeBeschreibung($m),
            ['membership_id' => (string) $m->id, 'mitgliedsnummer' => $m->nummer],
        );

        $m->forceFill(['stripe_subscription_id' => $sub->id])->save();

        return true;
    }

    /**
     * charge.dispute.created: Kunde hat zurückgebucht (bei SEPA 8 Wochen lang möglich). Nur Info an die Schule;
     * Einzelkurse/Events im selben Stripe-Konto haben keine Mitgliedschaft und werden ignoriert.
     */
    public function rueckbuchungsEreignis(object $dispute): void
    {
        $charge = is_string($dispute->charge) ? $dispute->charge : $dispute->charge->id;
        $kunde = $this->stripe->kundeZurZahlung($charge);
        $m = $kunde ? Membership::where('stripe_customer_id', $kunde)->whereNotNull('confirmed_at')->latest('id')->first() : null;

        if ($m) {
            $betrag = AboTarif::euro((int) $dispute->amount);
            DB::afterCommit(fn () => $this->sendeMails($m, 'rueckbuchung', $betrag));
        }
    }

    /** customer.subscription.created / updated / deleted */
    public function subscriptionEreignis(object $sub): void
    {
        $m = $this->sperren(Membership::where('stripe_subscription_id', $sub->id)->first());

        if (!$m && ($id = $sub->metadata->membership_id ?? null)) {
            $m = $this->sperren(Membership::find((int) $id));
            $m?->forceFill(['stripe_subscription_id' => $sub->id])->save();
        }

        if (!$m) {
            Log::info('Abo-Webhook: Subscription gehört zu keiner Mitgliedschaft', ['subscription' => $sub->id]);
            return;
        }

        $this->uebernehmeAusStripe($m);
    }

    /**
     * Stand aus Stripe übernehmen und ein neues Enddatum melden. Für ALLE Webhooks nutzen: Stripe garantiert keine
     * Reihenfolge, auch ein Rechnungs-Event kann als erstes von einer Kündigung durch die Schule erfahren.
     */
    private function uebernehmeAusStripe(Membership $m): void
    {
        $endeVorher = $m->ends_at?->toDateString();
        $selbstGekuendigt = $m->cancel_requested_at !== null;

        $sub = $m->stripe_subscription_id ? $this->stripe->subscription($m->stripe_subscription_id) : null;
        $wegenZahlung = ($sub->cancellation_details->reason ?? null) === 'payment_failed';

        $this->synchronisiere($m, $sub);
        $this->meldeKuendigungDurchSchule($m, $endeVorher, $selbstGekuendigt, $wegenZahlung);
    }

    /**
     * Katy hat in Stripe gekündigt bzw. das Enddatum geändert → Mail an den Kunden. Kündigt der Kunde selbst im Konto,
     * verschickt kuendigen() die Mails; der Webhook danach ändert das Enddatum nicht mehr.
     */
    private function meldeKuendigungDurchSchule(Membership $m, ?string $endeVorher, bool $selbstGekuendigt, bool $wegenZahlung = false): void
    {
        $ende = $m->ends_at?->toDateString();

        if (!$m->confirmed_at || !$ende || $ende === $endeVorher || ($endeVorher === null && $selbstGekuendigt)) {
            return;
        }

        $m->forceFill(['cancel_requested_at' => $m->cancel_requested_at ?? now()])->save();
        DB::afterCommit(fn () => $this->sendeMails($m, $wegenZahlung ? 'wegen_zahlung_beendet' : 'durch_schule_beendet'));
    }

    /** invoice.paid / invoice.payment_failed */
    public function rechnungsEreignis(object $invoice, string $typ): void
    {
        $subId = $invoice->subscription
            ?? ($invoice->parent->subscription_details->subscription ?? null);
        $subId = is_string($subId) ? $subId : ($subId->id ?? null);

        $m = $subId ? $this->sperren(Membership::where('stripe_subscription_id', $subId)->first()) : null;

        // Reihenfolge der Events ist bei Stripe nicht garantiert: ggf. über die Metadaten der Subscription zuordnen.
        if (!$m && $subId) {
            $id = $this->stripe->subscription($subId)->metadata->membership_id ?? null;
            $m = $id ? $this->sperren(Membership::find((int) $id)) : null;
            $m?->forceFill(['stripe_subscription_id' => $subId])->save();
        }

        if (!$m) {
            Log::info('Abo-Webhook: Rechnung gehört zu keiner Mitgliedschaft', ['invoice' => $invoice->id ?? null]);
            return;
        }

        if ($typ === 'invoice.paid') {
            $m->confirmed_at ? $this->uebernehmeAusStripe($m) : $this->bestaetigen($m);
        } else {
            $this->zahlungFehlgeschlagen($m);
        }
    }

    /**
     * Stripe schickt beim Abschluss mehrere Events gleichzeitig. Ohne Sperre sehen alle die Mitgliedschaft noch als
     * unbestätigt und verschicken die Mails doppelt. Die Sperre gilt bis zum Ende der Webhook-Transaktion; wer wartet,
     * bekommt danach den aktuellen Stand.
     */
    private function sperren(?Membership $m): ?Membership
    {
        return $m ? Membership::whereKey($m->id)->lockForUpdate()->first() : null;
    }

    private function findeZuCheckout(object $session): ?Membership
    {
        $id = $session->metadata->membership_id ?? $session->client_reference_id ?? null;

        return ($id ? Membership::find((int) $id) : null)
            ?? Membership::where('stripe_checkout_session_id', $session->id ?? '')->first();
    }

    /** Bestätigung: Konto zuordnen bzw. anlegen, Status aus Stripe übernehmen, Mails verschicken (einmalig). */
    public function bestaetigen(Membership $m): void
    {
        if ($m->confirmed_at) {
            $this->uebernehmeAusStripe($m);
            return;
        }

        $neuesKonto = false;

        if (!$m->customer_id) {
            $kunde = Customer::whereRaw('lower(email) = ?', [Str::lower($m->kontakt_email)])->first();

            if ($kunde) {
                // Sehr selten: Konto wurde zwischen Anmeldung und Zahlung angelegt. Stripe hat die Adresse bestätigt.
                Log::notice('Abo: Mitgliedschaft einem inzwischen angelegten Konto zugeordnet', ['membership_id' => $m->id, 'customer_id' => $kunde->id]);
            } else {
                [$vor, $nach] = $this->teileName($m->kontakt_name);
                $kunde = Customer::create([
                    'first_name' => $vor,
                    'last_name' => $nach,
                    'email' => $m->kontakt_email,
                    'phone' => $m->kontakt_telefon,
                    'gender' => '',
                ]);
                $neuesKonto = true;
            }

            $m->customer_id = $kunde->id;
        }

        // Nur eine laufende Mitgliedschaft pro Kunde (Unique-Index). Sollte durch die Prüfung bei der
        // Anmeldung nie passieren – falls doch: nicht abstürzen (Stripe würde endlos wiederholen), sondern melden.
        if (Membership::where('customer_id', $m->customer_id)->where('id', '!=', $m->id)->laufend()->exists()) {
            Log::error('Abo: Kunde hat bereits eine laufende Mitgliedschaft – Bestätigung zurückgestellt, bitte im Admin prüfen', ['membership_id' => $m->id, 'customer_id' => $m->customer_id]);
            $m->save();
            return;
        }

        $m->confirmed_at = now();
        $this->synchronisiere($m); // speichert

        if ($m->stripe_subscription_id) {
            try {
                $m->forceFill(['zahlungsart' => $this->stripe->zahlungsart($m->stripe_subscription_id)])->save();
            } catch (ApiErrorException) {
                // nur Anzeige
            }
        }

        $this->kursplaetze->belegen($m);

        $m->refresh();
        DB::afterCommit(fn () => $this->sendeMails($m, $neuesKonto ? 'neu_mit_konto' : 'neu'));
    }

    /** Status, nächste Abbuchung und Enddatum aus der Stripe-Subscription übernehmen. */
    public function synchronisiere(Membership $m, ?Subscription $sub = null): void
    {
        if (!$m->stripe_subscription_id) {
            $m->save();
            return;
        }

        $sub ??= $this->stripe->subscription($m->stripe_subscription_id);

        $m->billing_anchor_at = isset($sub->billing_cycle_anchor) ? CarbonImmutable::createFromTimestamp($sub->billing_cycle_anchor) : $m->billing_anchor_at;

        $periodeEnde = $sub->current_period_end ?? ($sub->items->data[0]->current_period_end ?? null);
        $naechste = $sub->status === 'trialing' && $sub->trial_end ? $sub->trial_end : $periodeEnde;
        $cancelAt = $sub->cancel_at ?? (($sub->cancel_at_period_end ?? false) ? $periodeEnde : null);

        $m->next_billing_at = $naechste && (!$cancelAt || $naechste < $cancelAt) && $sub->status !== 'canceled'
            ? CarbonImmutable::createFromTimestamp($naechste)
            : null;

        if ($sub->status === 'canceled' || $sub->status === 'incomplete_expired') {
            $m->status = Membership::ENDED;
            $ende = $sub->ended_at ?? $sub->canceled_at ?? time();
            $beendetAm = CarbonImmutable::createFromTimestamp($ende)->setTimezone(AboTermine::zone())->toDateString();
            // Früher beendet als vorgemerkt (Katy kündigt sofort) → tatsächliches Datum übernehmen.
            if (!$m->ends_at || $beendetAm < $m->ends_at->toDateString()) {
                $m->ends_at = $beendetAm;
            }
        } elseif (!$m->confirmed_at) {
            $m->status = Membership::PENDING;
        } elseif (in_array($sub->status, ['past_due', 'unpaid'], true)) {
            $m->status = Membership::PAST_DUE;
            $m->ends_at = $cancelAt ? CarbonImmutable::createFromTimestamp($cancelAt)->setTimezone(AboTermine::zone())->subDay()->toDateString() : null;
        } elseif ($cancelAt) {
            $m->status = Membership::CANCELLED;
            $m->ends_at = CarbonImmutable::createFromTimestamp($cancelAt)->setTimezone(AboTermine::zone())->subDay()->toDateString();
        } elseif ($sub->status === 'trialing') {
            $m->status = Membership::SCHEDULED;
            $m->ends_at = null;
            $m->cancel_requested_at = null;
        } elseif (in_array($sub->status, ['active', 'incomplete'], true)) { // incomplete: erste Abbuchung läuft noch
            $m->status = now()->startOfDay()->gt($m->min_term_end) ? Membership::ROLLING : Membership::ACTIVE;
            $m->ends_at = null;
            $m->cancel_requested_at = null;
        }

        $m->save();

        if ($m->wasChanged('ends_at')) {
            $this->kursplaetze->anEndeAnpassen($m);
        }
    }

    public function zahlungFehlgeschlagen(Membership $m): void
    {
        $schonGemeldet = $m->status === Membership::PAST_DUE;

        if ($m->stripe_subscription_id) {
            $this->uebernehmeAusStripe($m);
        }

        // Auch bei einer noch nicht bestätigten Anmeldung (SEPA-Erstzahlung abgelehnt) als offen markieren.
        if ($m->status !== Membership::ENDED) {
            $m->forceFill(['status' => Membership::PAST_DUE])->save();
        }

        if (!$schonGemeldet) {
            DB::afterCommit(fn () => $this->sendeMails($m->fresh(), 'zahlung_fehlgeschlagen'));
        }
    }

    // ================================================================= Kündigung (Konto)

    /** @return array{cancel_at: CarbonImmutable, letzter_tag: CarbonImmutable} */
    public function kuendigungsTermin(Membership $m): array
    {
        return AboTermine::kuendigungsTermin($m);
    }

    public function kuendigen(Membership $m): Membership
    {
        if (!$m->kannGekuendigtWerden()) {
            throw new AboFehler('Diese Club-Mitgliedschaft kann nicht online gekündigt werden. Bitte schreib uns an info@habaneando.com.');
        }

        $termin = AboTermine::kuendigungsTermin($m);

        // Vor dem Stripe-Aufruf merken: Der Webhook kann schneller sein und soll keine Mail „durch die Schule beendet“ schicken.
        $m->forceFill(['cancel_requested_at' => now()])->save();

        try {
            $sub = $this->stripe->kuendigeZum($m->stripe_subscription_id, $termin['cancel_at']->getTimestamp());
        } catch (ApiErrorException|\RuntimeException $e) {
            $m->forceFill(['cancel_requested_at' => null])->save();
            Log::error('Abo: Kündigung in Stripe fehlgeschlagen', ['membership_id' => $m->id, 'stripe_code' => $e instanceof ApiErrorException ? $e->getStripeCode() : 'nicht eingerichtet']);
            throw new AboFehler('Die Kündigung konnte gerade nicht gespeichert werden. Bitte versuche es später noch einmal oder schreib uns an info@habaneando.com.');
        }

        DB::transaction(function () use ($m, $sub, $termin) {
            $m->cancel_requested_at = now();
            $this->synchronisiere($m, $sub);
            $m->forceFill([
                'status' => Membership::CANCELLED,
                'ends_at' => $termin['letzter_tag']->toDateString(),
            ])->save();
            $this->kursplaetze->anEndeAnpassen($m);
        });

        $m->refresh();
        $this->sendeMails($m, 'gekuendigt');

        return $m;
    }

    // ================================================================= Mails

    /**
     * Kurze Eingangsbestätigung, falls der Webhook auf sich warten lässt (Aufruf von der Danke-Seite).
     * Bestätigt nichts. Nur wenn Stripe die Anmeldung als abgeschlossen führt, und nur einmal pro Anmeldung.
     */
    public function meldeEingang(Membership $m): void
    {
        $merker = "abo:eingang-gemeldet:{$m->id}";

        if ($m->confirmed_at || !$m->stripe_checkout_session_id || Cache::has($merker)) {
            return;
        }

        try {
            $fertig = ($this->stripe->checkoutSession($m->stripe_checkout_session_id)->status ?? null) === 'complete';
        } catch (\Throwable) {
            return; // nächster Aufruf versucht es erneut
        }

        if ($fertig && Cache::add($merker, true, now()->addDays(30))) {
            $this->sendeMails($m, 'eingegangen');
        }
    }

    private function sendeMails(Membership $m, string $anlass, ?string $betrag = null): void
    {
        $m->loadMissing(['customer', 'kurse.location']);
        $schule = (string) config('abo.notify_email');

        try {
            switch ($anlass) {
                case 'neu':
                case 'neu_mit_konto':
                    $link = $anlass === 'neu_mit_konto' && $m->customer
                        ? route('password.reset', ['token' => Password::broker('customers')->createToken($m->customer), 'email' => $m->customer->email])
                        : null;
                    Mail::to($m->kontakt_email)->send(new AboBestaetigung($m, $link));
                    Mail::to($schule)->send(new AboSchuleNeu($m));
                    break;
                case 'eingegangen':
                    Mail::to($m->kontakt_email)->send(new AboAnmeldungEingegangen($m));
                    break;
                case 'gekuendigt':
                    Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new AboKuendigungBestaetigung($m));
                    Mail::to($schule)->send(new AboSchuleKuendigung($m));
                    break;
                case 'durch_schule_beendet':
                    Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new AboBeendetDurchSchule($m));
                    break;
                case 'wegen_zahlung_beendet':
                    Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new AboBeendetDurchSchule($m, wegenZahlung: true));
                    break;
                case 'rueckbuchung':
                    Mail::to($schule)->send(new AboSchuleRueckbuchung($m, (string) $betrag));
                    break;
                case 'zahlung_fehlgeschlagen':
                    Mail::to($schule)->send(new AboSchuleZahlungFehlgeschlagen($m));
                    break;
            }
        } catch (\Throwable $e) {
            // Mail-Problem darf die Verarbeitung nicht abbrechen (Stripe würde sonst endlos wiederholen).
            Log::error('Abo: Mail konnte nicht gesendet werden', ['membership_id' => $m->id, 'anlass' => $anlass, 'fehler' => class_basename($e)]);
        }
    }

    /** @return array{0:string, 1:string} */
    private function teileName(string $name): array
    {
        $teile = preg_split('/\s+/', trim($name)) ?: [];
        if (count($teile) < 2) {
            return [$teile[0] ?? '', ''];
        }
        $nach = array_pop($teile);

        return [implode(' ', $teile), $nach];
    }
}
