<?php

namespace App\Services\Abo;

use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\StripeClient;
use Stripe\Subscription;

/**
 * Schmale Hülle um die Stripe-API fürs Abomodell. In Tests wird diese Klasse ersetzt.
 * Keys kommen nur aus config('abo.stripe.*') (ABO_STRIPE_*), nie aus den Keys der Einmalzahlungen.
 */
class StripeAbo
{
    private ?StripeClient $client = null;

    public function client(): StripeClient
    {
        if ($this->client) {
            return $this->client;
        }

        if ($problem = AboKonfiguration::secretProblem()) {
            throw new RuntimeException($problem);
        }

        return $this->client = new StripeClient((string) config('abo.stripe.secret'));
    }

    public function istTestmodus(): bool
    {
        return AboKonfiguration::istTestmodus();
    }

    /** Cache-Schlüssel je Stripe-Konto: Nach einem Wechsel Sandbox → Live gelten sofort die richtigen Preis-IDs. */
    private static function preisCacheKey(int $laufzeit, string $umfang): string
    {
        $konto = substr(sha1((string) config('abo.stripe.secret')), 0, 10);

        return 'abo:stripe-price:' . $konto . ':' . AboTarif::lookupKey($laufzeit, $umfang) . ':' . AboTarif::preisCent($laufzeit, $umfang);
    }

    /** Stripe-Preis-ID zu einem Tarif (über lookup_key, 10 Min. zwischengespeichert). */
    public function preisId(int $laufzeit, string $umfang): string
    {
        $key = AboTarif::lookupKey($laufzeit, $umfang);

        return Cache::remember(self::preisCacheKey($laufzeit, $umfang), 600, function () use ($key, $laufzeit, $umfang) {
            $preis = $this->client()->prices->all(['lookup_keys' => [$key], 'active' => true, 'limit' => 1])->data[0] ?? null;

            if (!$preis) {
                throw new RuntimeException("Stripe-Preis {$key} fehlt – bitte `php artisan abo:stripe-sync` ausführen.");
            }

            if ((int) $preis->unit_amount !== AboTarif::preisCent($laufzeit, $umfang)) {
                throw new RuntimeException("Stripe-Preis {$key} passt nicht zu config/abo.php – bitte `php artisan abo:stripe-sync` ausführen.");
            }

            return $preis->id;
        });
    }

    public function erstelleCheckout(array $parameter, string $idempotencyKey): Session
    {
        return $this->client()->checkout->sessions->create($parameter, ['idempotency_key' => $idempotencyKey]);
    }

    public function checkoutAblaufenLassen(string $sessionId): void
    {
        try {
            $this->client()->checkout->sessions->expire($sessionId);
        } catch (\Throwable) {
            // bereits abgeschlossen oder abgelaufen – egal
        }
    }

    public function checkoutSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve($sessionId);
    }

    public function subscription(string $subscriptionId): Subscription
    {
        return $this->client()->subscriptions->retrieve($subscriptionId);
    }

    /**
     * Legt das Abo an, nachdem der Kunde bei Stripe nur sein Zahlungsmittel hinterlegt hat (Checkout im Modus „setup“).
     * Erste Abbuchung zum Zeitstempel $abbuchungAb; liegt er schon in der Vergangenheit, sofort.
     * Mehrfacher Aufruf (Stripe wiederholt Webhooks) legt kein zweites Abo an.
     */
    public function legeAboAn(string $setupIntentId, string $preisId, int $abbuchungAb, string $beschreibung, array $metadata): Subscription
    {
        $setup = $this->client()->setupIntents->retrieve($setupIntentId);

        foreach ($this->client()->subscriptions->all(['customer' => $setup->customer, 'status' => 'all', 'limit' => 100])->data as $vorhanden) {
            if (($vorhanden->metadata['membership_id'] ?? null) === $metadata['membership_id']) {
                return $vorhanden;
            }
        }

        $parameter = [
            'customer' => $setup->customer,
            'items' => [['price' => $preisId]],
            'default_payment_method' => $setup->payment_method,
            'off_session' => true,
            'description' => $beschreibung,
            'metadata' => $metadata,
        ];

        if ($abbuchungAb > time()) {
            $parameter['trial_end'] = $abbuchungAb; // nur intern, Kunden sehen bei Stripe keinen Testzeitraum
        }

        return $this->client()->subscriptions->create($parameter, ['idempotency_key' => 'abo-sub-' . $setupIntentId . '-' . ($abbuchungAb > time() ? 'spaeter' : 'sofort')]);
    }

    /** "card", "sepa_debit", … – nur die Art des Zahlungsmittels. */
    public function zahlungsart(string $subscriptionId): ?string
    {
        $sub = $this->client()->subscriptions->retrieve($subscriptionId, ['expand' => ['default_payment_method']]);

        return $sub->default_payment_method->type ?? null;
    }

    /** Stripe-Kundennummer zu einer Zahlung (für Rückbuchungen). */
    public function kundeZurZahlung(string $chargeId): ?string
    {
        $kunde = $this->client()->charges->retrieve($chargeId)->customer;

        return is_string($kunde) ? $kunde : ($kunde->id ?? null);
    }

    /** Kündigung zu einem festen Zeitpunkt, ohne anteilige Gutschrift. */
    public function kuendigeZum(string $subscriptionId, int $timestamp): Subscription
    {
        return $this->client()->subscriptions->update($subscriptionId, [
            'cancel_at' => $timestamp,
            'proration_behavior' => 'none',
        ]);
    }

    /** Upgrade: neuer Monatspreis ab der nächsten Abbuchung, ohne anteilige Nachberechnung. Abbuchungstag bleibt gleich. */
    public function wechslePreis(string $subscriptionId, string $preisId): Subscription
    {
        $position = $this->subscription($subscriptionId)->items->data[0]->id;

        return $this->client()->subscriptions->update($subscriptionId, [
            'items' => [['id' => $position, 'price' => $preisId]],
            'proration_behavior' => 'none',
        ]);
    }

    // ------------------------------------------------------------ abo:stripe-sync

    /**
     * Legt Produkt und 9 Monatspreise an bzw. gleicht sie mit config/abo.php ab. Idempotent.
     *
     * @return array<int, array{lookup_key:string, betrag:string, aktion:string}>
     */
    public function synchronisierePreise(bool $nurPruefen = false): array
    {
        $produkt = $this->produkt($nurPruefen);
        $waehrung = (string) config('abo.stripe.waehrung', 'eur');
        $ergebnis = [];

        foreach (AboTarif::alle() as $t) {
            $key = AboTarif::lookupKey($t['laufzeit'], $t['umfang']);
            $cent = AboTarif::preisCent($t['laufzeit'], $t['umfang']);
            $vorhanden = $this->client()->prices->all(['lookup_keys' => [$key], 'limit' => 1])->data[0] ?? null;

            $passt = $vorhanden
                && $vorhanden->active
                && (int) $vorhanden->unit_amount === $cent
                && $vorhanden->currency === $waehrung
                && ($vorhanden->recurring->interval ?? null) === 'month'
                && (int) ($vorhanden->recurring->interval_count ?? 0) === 1
                && $produkt && $vorhanden->product === $produkt->id;

            if ($passt) {
                $aktion = 'unverändert';
            } elseif ($nurPruefen) {
                $aktion = $vorhanden ? 'würde ersetzt' : 'würde angelegt';
            } else {
                $this->client()->prices->create([
                    'product' => $produkt->id,
                    'currency' => $waehrung,
                    'unit_amount' => $cent,
                    'recurring' => ['interval' => 'month', 'interval_count' => 1],
                    'lookup_key' => $key,
                    'transfer_lookup_key' => true,
                    'nickname' => AboTarif::text($t['laufzeit'], $t['umfang']),
                    'metadata' => ['abo_laufzeit_monate' => $t['laufzeit'], 'abo_umfang' => $t['umfang']],
                ], ['idempotency_key' => "abo-price-{$key}-{$cent}-" . ($produkt->id)]);

                if ($vorhanden && $vorhanden->active) {
                    $this->client()->prices->update($vorhanden->id, ['active' => false]);
                }

                $aktion = $vorhanden ? 'ersetzt' : 'angelegt';
            }

            $ergebnis[] = ['lookup_key' => $key, 'betrag' => AboTarif::euro($cent), 'aktion' => $aktion];
        }

        // zwischengespeicherte Preis-IDs verwerfen
        foreach (AboTarif::alle() as $t) {
            Cache::forget(self::preisCacheKey($t['laufzeit'], $t['umfang']));
        }

        return $ergebnis;
    }

    private function produkt(bool $nurPruefen): ?\Stripe\Product
    {
        $name = (string) config('abo.stripe.produkt_name');

        foreach ($this->client()->products->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $p) {
            if (($p->metadata['abo'] ?? null) === 'club-mitgliedschaft') {
                return $p;
            }
        }

        if ($nurPruefen) {
            return null;
        }

        return $this->client()->products->create([
            'name' => $name,
            'metadata' => ['abo' => 'club-mitgliedschaft'],
        ], ['idempotency_key' => 'abo-product-club-mitgliedschaft']);
    }
}
