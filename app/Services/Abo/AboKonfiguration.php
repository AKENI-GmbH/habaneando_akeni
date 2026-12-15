<?php

namespace App\Services\Abo;

/**
 * Prüft die eigenen Stripe-Werte des Abomodells (ABO_STRIPE_* über config/abo.php).
 * Die Meldungen sind für Admin/Log/Artisan gedacht, nicht für Kunden, und enthalten nie einen Key.
 */
class AboKonfiguration
{
    public static function istTestmodus(): bool
    {
        return preg_match('/^(sk|rk)_test_/', (string) config('abo.stripe.secret')) === 1;
    }

    /** Was stimmt mit ABO_STRIPE_SECRET nicht? null = in Ordnung. */
    public static function secretProblem(): ?string
    {
        $secret = (string) config('abo.stripe.secret');

        if ($secret === '') {
            return 'Stripe fürs Abo ist nicht eingerichtet: ABO_STRIPE_SECRET fehlt in .env.';
        }

        if (preg_match('/^(sk|rk)_(test|live)_/', $secret) !== 1) {
            return 'ABO_STRIPE_SECRET ist kein geheimer Stripe-Key (erwartet: sk_… oder rk_…).';
        }

        // Schutz: Live-Keys nur, wenn ausdrücklich freigeschaltet (Livegang, siehe docs/abomodell/LIVEGANG.md).
        if (!self::istTestmodus() && !config('abo.stripe.live_erlaubt')) {
            return 'Stripe-Live-Key in ABO_STRIPE_SECRET erkannt, aber ABO_STRIPE_LIVE ist nicht gesetzt. Abbruch.';
        }

        return null;
    }

    /** Warum ist die Anmeldestrecke aus? null = alles da. */
    public static function problem(): ?string
    {
        foreach (['key' => 'ABO_STRIPE_KEY', 'webhook_secret' => 'ABO_STRIPE_WEBHOOK_SECRET'] as $wert => $variable) {
            if ((string) config("abo.stripe.{$wert}") === '') {
                return "Stripe fürs Abo ist nicht eingerichtet: {$variable} fehlt in .env.";
            }
        }

        return self::secretProblem();
    }
}
