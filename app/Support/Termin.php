<?php

namespace App\Support;

use App\Models\Event;
use Carbon\Carbon;

/** Einheitliche Anzeige von Terminen: "Mo, 18.01.2027 · 18-19 Uhr". Der Wochentag kommt immer aus dem Datum. */
class Termin
{
    public static function text($datum, $von, $bis): string
    {
        return self::tag($datum) . ' · ' . self::uhrzeit($von) . '-' . self::uhrzeit($bis) . ' Uhr';
    }

    /** Mehrtägige Events: "Fr, 22.01.2027, 18 Uhr bis So, 24.01.2027, 16 Uhr". */
    public static function event(Event $e): string
    {
        if (Carbon::parse($e->date_from)->isSameDay(Carbon::parse($e->date_to))) {
            return self::text($e->date_from, $e->time_from, $e->time_to);
        }

        return self::tag($e->date_from) . ', ' . self::uhrzeit($e->time_from) . ' Uhr bis '
            . self::tag($e->date_to) . ', ' . self::uhrzeit($e->time_to) . ' Uhr';
    }

    private static function tag($datum): string
    {
        $d = Carbon::parse($datum);

        return ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][$d->dayOfWeek] . ', ' . $d->format('d.m.Y');
    }

    /** "18" bzw. "18:30". */
    private static function uhrzeit($zeit): string
    {
        $z = Carbon::parse($zeit);

        return $z->format($z->minute === 0 ? 'G' : 'G:i');
    }
}
