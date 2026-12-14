<?php

namespace App\Services\Abo;

use App\Mail\Abo\AboBestaetigung;
use App\Mail\Abo\AboKuendigungBestaetigung;
use App\Mail\Abo\AboSchuleKuendigung;
use App\Mail\Abo\AboSchuleNeu;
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
    public function __construct(private StripeAbo $stripe)
    {
    }

    // ================================================================= Anmeldung (Schritt C)

    /**
     * Legt die Mitgliedschaft als `pending` an (bzw. aktualisiert eine offene) und startet Stripe Checkout.
     *
     * @param array{name:string, email:string, telefon:?string} $kontakt
     * @return string URL der Stripe-Bezahlseite
     */
    public function starteCheckout(int $laufzeit, string $umfang, array $auswahl, array $kontakt, ?Customer $kunde): string
    {
        if (!AboTarif::gibtEs($laufzeit, $umfang)) {
            throw new AboFehler('Bitte wähle einen Tarif.');
        }

        $kurse = AboKurse::pruefeAuswahl($auswahl, $umfang);
        $email = $kunde ? (string) $kunde->email : Str::lower(trim($kontakt['email']));

        if (!$kunde && Customer::whereRaw('lower(email) = ?', [$email])->exists()) {
            throw new AboKontoVorhanden('Zu dieser E-Mail-Adresse gibt es schon ein Konto. Bitte melde dich an, dann geht es hier weiter.');
        }

        if ($kunde && Membership::where('customer_id', $kunde->id)->laufend()->exists()) {
            throw new AboFehler('Du hast bereits eine laufende Mitgliedschaft. Du findest sie in deinem Konto.');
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

            [$m, $alteSession] = DB::transaction(function () use ($laufzeit, $umfang, $kurse, $kontakt, $kunde, $email, $start, $preisCent) {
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

    private function checkoutParameter(Membership $m, CarbonImmutable $start): array
    {
        $subscriptionData = [
            'description' => 'Club-Mitgliedschaft ' . $m->tarif_text . ' · Start ' . $start->format('d.m.Y') . ' · ' . $m->nummer,
            'metadata' => ['membership_id' => (string) $m->id, 'mitgliedsnummer' => $m->nummer],
        ];

        if ($trialEnde = AboTermine::trialEnde($start)) {
            $subscriptionData['trial_end'] = $trialEnde;
        }

        $parameter = [
            'mode' => 'subscription',
            'payment_method_types' => ['card', 'sepa_debit'],
            'line_items' => [['price' => $this->stripe->preisId($m->laufzeit_monate, $m->umfang), 'quantity' => 1]],
            'client_reference_id' => (string) $m->id,
            'metadata' => ['membership_id' => (string) $m->id],
            'subscription_data' => $subscriptionData,
            'locale' => 'de',
            'expires_at' => now()->addMinutes(60)->getTimestamp(),
            'success_url' => route('frontend.abo.danke') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('frontend.abo.anmeldung') . '?abgebrochen=1',
        ];

        if ($m->stripe_customer_id) {
            $parameter['customer'] = $m->stripe_customer_id;
        } else {
            $parameter['customer_email'] = $m->kontakt_email;
        }

        return $parameter;
    }

    // ================================================================= Webhook-Verarbeitung

    /** checkout.session.completed / async_payment_succeeded / async_payment_failed */
    public function checkoutEreignis(object $session, string $typ): void
    {
        $m = $this->findeZuCheckout($session);
        if (!$m) {
            Log::warning('Abo-Webhook: keine Mitgliedschaft zur Checkout-Session', ['session' => $session->id ?? null, 'typ' => $typ]);
            return;
        }

        $m->forceFill(array_filter([
            'stripe_checkout_session_id' => $session->id ?? null,
            'stripe_customer_id' => is_string($session->customer ?? null) ? $session->customer : ($session->customer->id ?? null),
            'stripe_subscription_id' => is_string($session->subscription ?? null) ? $session->subscription : ($session->subscription->id ?? null),
        ]))->save();

        match ($typ) {
            'checkout.session.completed' => in_array($session->payment_status ?? null, ['paid', 'no_payment_required'], true)
                ? $this->bestaetigen($m)
                : $this->synchronisiere($m), // SEPA: Zahlung läuft noch → bleibt "pending"
            'checkout.session.async_payment_succeeded' => $this->bestaetigen($m),
            'checkout.session.async_payment_failed' => $this->zahlungFehlgeschlagen($m),
            default => null,
        };
    }

    /** customer.subscription.created / updated / deleted */
    public function subscriptionEreignis(object $sub): void
    {
        $m = Membership::where('stripe_subscription_id', $sub->id)->first();

        if (!$m && ($id = $sub->metadata->membership_id ?? null)) {
            $m = Membership::find((int) $id);
            $m?->forceFill(['stripe_subscription_id' => $sub->id])->save();
        }

        if (!$m) {
            Log::info('Abo-Webhook: Subscription gehört zu keiner Mitgliedschaft', ['subscription' => $sub->id]);
            return;
        }

        $this->synchronisiere($m);
    }

    /** invoice.paid / invoice.payment_failed */
    public function rechnungsEreignis(object $invoice, string $typ): void
    {
        $subId = $invoice->subscription
            ?? ($invoice->parent->subscription_details->subscription ?? null);
        $subId = is_string($subId) ? $subId : ($subId->id ?? null);

        $m = $subId ? Membership::where('stripe_subscription_id', $subId)->first() : null;

        // Reihenfolge der Events ist bei Stripe nicht garantiert: ggf. über die Metadaten der Subscription zuordnen.
        if (!$m && $subId) {
            $id = $this->stripe->subscription($subId)->metadata->membership_id ?? null;
            $m = $id ? Membership::find((int) $id) : null;
            $m?->forceFill(['stripe_subscription_id' => $subId])->save();
        }

        if (!$m) {
            Log::info('Abo-Webhook: Rechnung gehört zu keiner Mitgliedschaft', ['invoice' => $invoice->id ?? null]);
            return;
        }

        if ($typ === 'invoice.paid') {
            $m->confirmed_at ? $this->synchronisiere($m) : $this->bestaetigen($m);
        } else {
            $this->zahlungFehlgeschlagen($m);
        }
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
            $this->synchronisiere($m);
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
            $m->ends_at ??= CarbonImmutable::createFromTimestamp($ende)->setTimezone(AboTermine::zone())->toDateString();
        } elseif (!$m->confirmed_at) {
            $m->status = Membership::PENDING;
        } elseif (in_array($sub->status, ['past_due', 'unpaid'], true)) {
            $m->status = Membership::PAST_DUE;
        } elseif ($cancelAt) {
            $m->status = Membership::CANCELLED;
            $m->ends_at = CarbonImmutable::createFromTimestamp($cancelAt)->setTimezone(AboTermine::zone())->subDay()->toDateString();
        } elseif ($sub->status === 'trialing') {
            $m->status = Membership::SCHEDULED;
        } elseif ($sub->status === 'active') {
            $m->status = now()->startOfDay()->gt($m->min_term_end) ? Membership::ROLLING : Membership::ACTIVE;
            $m->ends_at = null;
            $m->cancel_requested_at = null;
        }

        $m->save();
    }

    public function zahlungFehlgeschlagen(Membership $m): void
    {
        $schonGemeldet = $m->status === Membership::PAST_DUE;

        if ($m->stripe_subscription_id) {
            $this->synchronisiere($m);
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
            throw new AboFehler('Diese Mitgliedschaft kann nicht online gekündigt werden. Bitte schreib uns an info@habaneando.com.');
        }

        $termin = AboTermine::kuendigungsTermin($m);

        try {
            $sub = $this->stripe->kuendigeZum($m->stripe_subscription_id, $termin['cancel_at']->getTimestamp());
        } catch (ApiErrorException $e) {
            Log::error('Abo: Kündigung in Stripe fehlgeschlagen', ['membership_id' => $m->id, 'stripe_code' => $e->getStripeCode()]);
            throw new AboFehler('Die Kündigung konnte gerade nicht gespeichert werden. Bitte versuche es später noch einmal oder schreib uns an info@habaneando.com.');
        }

        DB::transaction(function () use ($m, $sub, $termin) {
            $m->cancel_requested_at = now();
            $this->synchronisiere($m, $sub);
            $m->forceFill([
                'status' => Membership::CANCELLED,
                'ends_at' => $termin['letzter_tag']->toDateString(),
            ])->save();
        });

        $m->refresh();
        $this->sendeMails($m, 'gekuendigt');

        return $m;
    }

    // ================================================================= Mails

    private function sendeMails(Membership $m, string $anlass): void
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
                case 'gekuendigt':
                    Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new AboKuendigungBestaetigung($m));
                    Mail::to($schule)->send(new AboSchuleKuendigung($m));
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
