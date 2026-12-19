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
 * - Erste Abbuchung am Startdatum, danach monatlich am selben Tag. Abrechnungszeitpunkt ist 12:00 Uhr deutscher Zeit, damit
 *   Sommer-/Winterzeit den Tag nicht verschiebt.
 * - Mindestlaufzeit endet am Tag vor „Start + Laufzeit“ (3 Monate ab 10.01. → bis 09.04.).
 * - Kündigung (R-25, docs/01-abo.md 1.5): innerhalb der Mindestlaufzeit → zum Ende der Mindestlaufzeit,
 *   danach → zum Ende des laufenden Abrechnungsmonats (Jenny 15.12.2026; § 309 Nr. 9 BGB: höchstens ein Monat Frist).
 */
class AboTermine
{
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

    /** Zeitstempel der ersten Abbuchung, wenn der Start in der Zukunft liegt. null = Start heute, sofort abbuchen. */
    public static function abbuchungsStart(CarbonImmutable $start, ?CarbonImmutable $jetzt = null): ?int
    {
        $heute = ($jetzt ?? CarbonImmutable::now())->setTimezone(self::zone())->toDateString();

        return $start->toDateString() > $heute ? self::abrechnungsAnker($start)->getTimestamp() : null;
    }

    /** Beginnt die Mitgliedschaft, bevor die Widerrufsfrist (ab heute) abgelaufen ist? */
    public static function startInWiderrufsfrist(CarbonImmutable $start): bool
    {
        $fristEnde = CarbonImmutable::now(self::zone())->addDays((int) config('abo.widerrufsfrist_tage', 14))->toDateString();

        return $start->toDateString() <= $fristEnde;
    }

    /**
     * Letzter Tag der Widerrufsfrist. Der Tag des Abschlusses zählt nicht mit. Fällt das Ende auf ein Wochenende, gilt der
     * nächste Montag (§ 193 BGB). Feiertage sind nicht berücksichtigt, der Widerruf über den Footer geht aber immer.
     */
    public static function widerrufsfristEnde(Membership $m): ?CarbonImmutable
    {
        if (!$m->confirmed_at) {
            return null;
        }

        $ende = CarbonImmutable::instance($m->confirmed_at)->setTimezone(self::zone())->startOfDay()->addDays((int) config('abo.widerrufsfrist_tage', 14));

        return $ende->isWeekend() ? $ende->next(Carbon::MONDAY) : $ende;
    }

    /** Läuft die Widerrufsfrist noch? */
    public static function kannWiderrufen(Membership $m): bool
    {
        $ende = self::widerrufsfristEnde($m);

        return $ende !== null && $m->istLaufend() && CarbonImmutable::now(self::zone())->toDateString() <= $ende->toDateString();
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
            // Ende des laufenden Abrechnungsmonats suchen.
            $k = $m->laufzeit_monate;
            while ($grenze($k)->lessThanOrEqualTo($jetzt)) {
                $k++;
            }
            $cancelAt = $grenze($k);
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
