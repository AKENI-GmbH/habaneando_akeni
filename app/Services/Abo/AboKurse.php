<?php

namespace App\Services\Abo;

use App\Models\Course;
use App\Models\Membership;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Welche Kurse sind im Abo wählbar? Serverseitige Prüfung (R-13, R-14) – nie dem Browser vertrauen.
 *
 * Wählbar: Kurs gehört zu einer der Unterkategorien aus config('abo.kurse'), ist aktiv (status),
 * beginnt heute oder später und ist nicht voll.
 * „Voll“ = bestehende Logik Course::is_sold_out (Häkchen „ausverkauft“ bzw. Einzelbuchungen ≥ max_participants)
 * ODER Einzelbuchungen + laufende/offene Abo-Mitgliedschaften ≥ max_participants.
 * Course::is_full selbst wird nicht verändert (gemeinsamer Buchungscode).
 */
class AboKurse
{
    /** @return array<int> erlaubte course_subcategories.id */
    public static function unterkategorien(): array
    {
        return array_map(fn ($k) => (int) $k['subcategory_id'], config('abo.kurse'));
    }

    /** @return Collection<int, Course> */
    public static function termine(int $subcategoryId): Collection
    {
        if (!in_array($subcategoryId, self::unterkategorien(), true)) {
            return collect();
        }

        return Course::with('location')
            ->where('subcategory_id', $subcategoryId)
            ->where('status', true)
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->get();
    }

    public static function istVoll(Course $kurs): bool
    {
        if ($kurs->is_sold_out) {
            return true;
        }

        if (!$kurs->max_participants) {
            return false;
        }

        return $kurs->subscriptions()->count() + self::aboTeilnehmer($kurs->id) >= $kurs->max_participants;
    }

    /** Anzahl Mitglieder, die diesen Kurs gewählt haben (laufend oder gerade in der Anmeldung). */
    public static function aboTeilnehmer(int $courseId): int
    {
        return DB::table('membership_courses')
            ->join('memberships', 'memberships.id', '=', 'membership_courses.membership_id')
            ->where('membership_courses.course_id', $courseId)
            ->whereNull('membership_courses.removed_at')
            ->whereIn('memberships.status', array_merge(Membership::LAUFEND, [Membership::PENDING]))
            ->count();
    }

    /**
     * Prüft eine Kursauswahl vollständig. Gibt die Kurse zurück oder wirft eine Fehlermeldung (Deutsch, für Kunden).
     *
     * @param array<int|string, int|string|null> $auswahl [subcategory_id => course_id]
     * @return Collection<int, Course>
     */
    public static function pruefeAuswahl(array $auswahl, string $umfang): Collection
    {
        $kurse = collect();

        foreach ($auswahl as $sid => $courseId) {
            if (!$courseId) {
                continue;
            }

            $kurs = Course::with('location')->find((int) $courseId);

            if (!$kurs
                || (int) $kurs->subcategory_id !== (int) $sid
                || !in_array((int) $kurs->subcategory_id, self::unterkategorien(), true)
                || !$kurs->status
                || Carbon::parse($kurs->start_date)->startOfDay()->lt(now()->startOfDay())) {
                throw new AboFehler('Einer der gewählten Termine ist nicht mehr buchbar. Bitte wähle neu.');
            }

            if (self::istVoll($kurs)) {
                throw new AboFehler("Der Termin für {$kurs->name} ist leider ausgebucht. Bitte wähle einen anderen.");
            }

            $kurse->push($kurs);
        }

        if ($kurse->isEmpty()) {
            throw new AboFehler('Bitte wähle mindestens einen Kurs und Termin.');
        }

        $limit = AboTarif::kursLimit($umfang);
        if ($limit !== null && $kurse->count() > $limit) {
            throw new AboFehler("Mit deinem Tarif kannst du {$limit} " . ($limit === 1 ? 'Kurs' : 'Kurse') . ' wählen.');
        }

        return $kurse->sortBy('start_date')->values();
    }

    /** z. B. "Fr 20–21 Uhr · ab 09.01." */
    public static function terminText(Course $c): string
    {
        $start = Carbon::parse($c->start_date)->format('d.m.');

        return "{$c->day_abbreviation} {$c->schedule_time_from}–{$c->schedule_time_to} Uhr · ab {$start}";
    }

    /** z. B. "Freitag, 20–21 Uhr, ab 09.01.2027, Studio, Brunckstraße 8, 67346 Speyer" (für Mails/Konto) */
    public static function terminLang(Course $c): string
    {
        $ort = $c->location
            ? trim("{$c->location->name}, {$c->location->address}, {$c->location->zip} {$c->location->city}", ', ')
            : 'Ort folgt';

        return "{$c->schedule_day}, {$c->schedule_time_from}–{$c->schedule_time_to} Uhr, ab "
            . Carbon::parse($c->start_date)->format('d.m.Y') . " · {$ort}";
    }
}
