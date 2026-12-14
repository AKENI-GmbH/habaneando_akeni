<?php

namespace App\Services\Abo;

use App\Models\Membership;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Datumsregeln des Abomodells.
 *
 * - Startdatum = frühester Beginn der gewählten Kurse (R-23).
 * - Erste Abbuchung am Startdatum, danach monatlich am selben Tag (Stripe: trial_end = Startdatum,
 *   Entscheidung Jenny 14.12.2026). Abrechnungszeitpunkt ist 12:00 Uhr deutscher Zeit, damit
 *   Sommer-/Winterzeit den Tag nicht verschiebt.
 * - Mindestlaufzeit endet am Tag vor „Start + Laufzeit“ (3 Monate ab 10.01. → bis 09.04.).
 * - Kündigung (R-25, docs/01-abo.md 1.5): innerhalb der Mindestlaufzeit → zum Ende der Mindestlaufzeit,
 *   danach → zum Ende des Folgemonats (Ende der Abrechnungsperiode nach der laufenden).
 */
class AboTermine
{
    /** Stripe Checkout verlangt, dass trial_end mindestens 48 Std. in der Zukunft liegt. */
    public const TRIAL_MINDESTVORLAUF_STUNDEN = 49;

    public static function zone(): string
    {
        return (string) config('abo.zeitzone', 'Europe/Berlin');
    }

    /** @param Collection<int, \App\Models\Course> $kurse */
    public static function startDatum(Collection $kurse): CarbonImmutable
    {
        $frueheste = $kurse->map(fn ($k) => CarbonImmutable::parse($k->start_date, self::zone())->startOfDay())->sort()->first();

        $heute = CarbonImmutable::now(self::zone())->startOfDay();

        return $frueheste && $frueheste->greaterThan($heute) ? $frueheste : $heute;
    }

    /** Letzter Tag der Mindestlaufzeit. */
    public static function mindestlaufzeitEnde(CarbonImmutable $start, int $monate): CarbonImmutable
    {
        return $start->addMonthsNoOverflow($monate)->subDay();
    }

    /** Abrechnungszeitpunkt am Startdatum (12:00 deutscher Zeit). */
    public static function abrechnungsAnker(CarbonImmutable $start): CarbonImmutable
    {
        return CarbonImmutable::create($start->year, $start->month, $start->day, 12, 0, 0, self::zone());
    }

    /**
     * Unix-Zeitstempel für Stripe `trial_end` oder null, wenn sofort abgebucht wird
     * (Start heute oder in weniger als 48 Std.).
     */
    public static function trialEnde(CarbonImmutable $start, ?CarbonImmutable $jetzt = null): ?int
    {
        $jetzt ??= CarbonImmutable::now();
        $anker = self::abrechnungsAnker($start);

        return $anker->greaterThan($jetzt->addHours(self::TRIAL_MINDESTVORLAUF_STUNDEN))
            ? $anker->getTimestamp()
            : null;
    }

    /**
     * Wann endet die Mitgliedschaft, wenn jetzt gekündigt wird?
     *
     * @return array{cancel_at: CarbonImmutable, letzter_tag: CarbonImmutable}
     */
    public static function kuendigungsTermin(Membership $m, ?CarbonImmutable $jetzt = null): array
    {
        $jetzt ??= CarbonImmutable::now();
        $anker = $m->billing_anchor_at
            ? CarbonImmutable::parse($m->billing_anchor_at)->setTimezone(self::zone())
            : self::abrechnungsAnker(CarbonImmutable::parse($m->start_date->format('Y-m-d'), self::zone()));

        $grenze = fn (int $k) => $anker->addMonthsNoOverflow($k);

        $mindestEnde = $grenze($m->laufzeit_monate);

        if ($jetzt->lessThan($mindestEnde)) {
            $cancelAt = $mindestEnde;
        } else {
            // Ende der laufenden Periode suchen, dann eine Periode weiter (Folgemonat).
            $k = $m->laufzeit_monate;
            while ($grenze($k)->lessThanOrEqualTo($jetzt)) {
                $k++;
            }
            $cancelAt = $grenze($k + 1);
        }

        return [
            'cancel_at' => $cancelAt,
            'letzter_tag' => $cancelAt->setTimezone(self::zone())->subDay()->startOfDay(),
        ];
    }

    public static function datum(?\DateTimeInterface $d): string
    {
        return $d ? Carbon::instance($d)->setTimezone(self::zone())->format('d.m.Y') : '–';
    }
}
