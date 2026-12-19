<?php

namespace App\Services\Abo;

/**
 * Tarife des Abomodells. Einzige Quelle: config/abo.php (Preise in Euro pro Monat).
 * Preise kommen nie aus Formularwerten – immer über diese Klasse.
 */
class AboTarif
{
    public static function gibtEs(int $laufzeit, string $umfang): bool
    {
        return isset(config('abo.preise')[$laufzeit][$umfang]);
    }

    /** @return array<int, array{laufzeit:int, umfang:string}> alle 9 Tarife */
    public static function alle(): array
    {
        $tarife = [];
        foreach (config('abo.preise') as $laufzeit => $umfaenge) {
            foreach (array_keys($umfaenge) as $umfang) {
                $tarife[] = ['laufzeit' => (int) $laufzeit, 'umfang' => (string) $umfang];
            }
        }

        return $tarife;
    }

    public static function preisCent(int $laufzeit, string $umfang): int
    {
        if (!self::gibtEs($laufzeit, $umfang)) {
            throw new \InvalidArgumentException("Unbekannter Tarif {$laufzeit}/{$umfang}");
        }

        return (int) round(config('abo.preise')[$laufzeit][$umfang] * 100);
    }

    /** Anzahl wählbarer Kurse, null = beliebig viele (R-13). */
    public static function kursLimit(string $umfang): ?int
    {
        return config('abo.umfaenge')[$umfang]['kurse'] ?? null;
    }

    /** z. B. "abo_12m_2h" – stabiler Schlüssel für den Stripe-Preis (Sandbox und Live gleich). */
    public static function lookupKey(int $laufzeit, string $umfang): string
    {
        return config('abo.stripe.lookup_key_prefix', 'abo') . "_{$laufzeit}m_{$umfang}";
    }

    public static function text(int $laufzeit, string $umfang): string
    {
        $l = config('abo.laufzeiten')[$laufzeit] ?? "{$laufzeit} Monate";
        $u = config('abo.umfaenge')[$umfang]['kurz'] ?? $umfang;

        return "{$l} · {$u}";
    }

    public static function euro(int $cent): string
    {
        return $cent % 100 === 0
            ? number_format($cent / 100, 0, ',', '.') . ' €'
            : number_format($cent / 100, 2, ',', '.') . ' €';
    }
}
