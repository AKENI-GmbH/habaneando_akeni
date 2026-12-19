<?php

namespace App\Services\Abo;

use App\Models\Course;
use App\Models\Membership;
use App\Support\Termin;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Welche Kurse sind im Abo wählbar? Serverseitige Prüfung (R-13, R-14) – nie dem Browser vertrauen.
 *
 * Wählbar: Kurs gehört zu einer der Unterkategorien aus config('abo.kurse'), ist aktiv (status),
 * beginnt heute oder später und ist nicht voll.
 * „Voll“ = bestehende Logik Course::is_sold_out (Häkchen „ausverkauft“ bzw. Einzelbuchungen ≥ max_participants)
 * ODER Teilnehmerliste (inkl. bestätigter Mitglieder) + gerade laufende Anmeldungen ≥ max_participants.
 * Course::is_full selbst wird nicht verändert (gemeinsamer Buchungscode).
 */
class AboKurse
{
    /** @return array<int> erlaubte course_subcategories.id */
    public static function unterkategorien(): array
    {
        return array_map(fn ($k) => (int) $k['subcategory_id'], config('abo.kurse'));
    }

    private static function karte(int $subcategoryId): ?array
    {
        return collect(config('abo.kurse'))->firstWhere('subcategory_id', $subcategoryId);
    }

    /** Ist ein Paarkurs dabei? Dann ist „Im Paarkurs tanze ich als: Frau/Mann“ Pflicht. */
    public static function enthaeltPaarkurs(iterable $kurse): bool
    {
        return collect($kurse)->contains(fn (Course $k) => (bool) (self::karte((int) $k->subcategory_id)['paarkurs']
            ?? in_array($k->subcategory?->category?->slug, config('abo.kurswahl.paar_kategorien'), true)));
    }

    /** Lady Style zählt immer als Frau, auch in Kursen, die es nur im Konto gibt. */
    public static function standardRolle(Course $k): ?string
    {
        return self::karte((int) $k->subcategory_id)['standard_rolle']
            ?? ($k->subcategory?->category?->slug === 'lady-style' ? 'frau' : null);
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

    /**
     * Plätze, die gerade jemand in der Anmeldung hat. Bestätigte Mitglieder stehen schon in course_subscriptions.
     * Abgebrochene Anmeldungen geben den Platz nach 2 Stunden frei (die Stripe-Seite läuft nach 60 Minuten ab).
     */
    public static function aboTeilnehmer(int $courseId): int
    {
        return DB::table('membership_courses')
            ->join('memberships', 'memberships.id', '=', 'membership_courses.membership_id')
            ->where('membership_courses.course_id', $courseId)
            ->whereNull('membership_courses.removed_at')
            ->where('memberships.status', Membership::PENDING)
            ->where('memberships.updated_at', '>=', now()->subHours(2))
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

        foreach ($kurse as $i => $kurs) {
            if ($anderer = self::ueberschneidung($kurs, $kurse->slice($i + 1))) {
                throw new AboFehler(self::ueberschneidungText($kurs, $anderer));
            }
            if (self::startetZuWeitEntfernt($kurs, $kurse)) {
                throw new AboFehler(self::startAbstandText());
            }
        }

        return $kurse->sortBy('start_date')->values();
    }

    /**
     * Erster Kurs aus $andere, der am selben Wochentag zur selben Zeit läuft, solange beide Kurse stattfinden.
     * Direkt aneinander (18-19 und 19-20 Uhr) ist erlaubt. Wochentag wie in der Anzeige aus dem Startdatum.
     *
     * @param iterable<Course> $andere
     */
    public static function ueberschneidung(Course $kurs, iterable $andere): ?Course
    {
        $daten = function (Course $c): array {
            $start = Carbon::parse($c->start_date)->startOfDay();

            return [
                $start->dayOfWeek,
                $start->toDateString(),
                $c->end_date ? Carbon::parse($c->end_date)->toDateString() : '9999-12-31',
                Carbon::parse($c->getAttributes()['schedule_time_from'])->format('H:i'),
                Carbon::parse($c->getAttributes()['schedule_time_to'])->format('H:i'),
            ];
        };

        [$tag, $start, $ende, $von, $bis] = $daten($kurs);

        foreach ($andere as $c) {
            [$tag2, $start2, $ende2, $von2, $bis2] = $daten($c);

            if ($c->id !== $kurs->id && $tag === $tag2 && $start <= $ende2 && $start2 <= $ende && $von < $bis2 && $von2 < $bis) {
                return $c;
            }
        }

        return null;
    }

    /** Liegen die Starttermine zu weit auseinander (config abo.max_wochen_zwischen_starts)? */
    public static function startetZuWeitEntfernt(Course $kurs, iterable $andere): bool
    {
        $start = Carbon::parse($kurs->start_date)->startOfDay();
        $wochen = (int) config('abo.max_wochen_zwischen_starts');

        return collect($andere)->contains(function (Course $c) use ($start, $wochen) {
            $s = Carbon::parse($c->start_date)->startOfDay();

            return $s->gt($start->copy()->addWeeks($wochen)) || $s->lt($start->copy()->subWeeks($wochen));
        });
    }

    public static function startAbstandText(): string
    {
        return 'Deine Kurse müssen innerhalb von ' . config('abo.max_wochen_zwischen_starts') . ' Wochen starten. Bitte wähle einen anderen Termin.';
    }

    public static function ueberschneidungText(Course $a, Course $b): string
    {
        return "{$a->name} und {$b->name} finden zur selben Zeit statt. Bitte wähle einen anderen Termin.";
    }

    /**
     * Einheitliche Anzeige eines Kurstermins in Strecke, Mails, Konto und Admin: "Mo, 18.01.2027 · 18-19 Uhr".
     * Der Wochentag kommt aus dem Datum, damit beides immer zusammenpasst.
     */
    public static function terminText(Course $c): string
    {
        // Rohwerte, weil das Kurs-Modell die Minuten abschneidet.
        $roh = $c->getAttributes();

        return Termin::text($c->start_date, $roh['schedule_time_from'], $roh['schedule_time_to']);
    }

    /** Wie terminText, mit Ort: "Mo, 18.01.2027 · 18-19 Uhr · Studio, Brunckstraße 8, 67346 Speyer" (Mails, Konto, Admin). */
    public static function terminLang(Course $c): string
    {
        $ort = $c->location
            ? trim("{$c->location->name}, {$c->location->address}, {$c->location->zip} {$c->location->city}", ', ')
            : 'Ort folgt';

        return self::terminText($c) . " · {$ort}";
    }

    /** "18.01.2027 bis 22.02.2027" */
    public static function zeitraum(Course $c): string
    {
        return Carbon::parse($c->start_date)->format('d.m.Y') . ($c->end_date ? ' bis ' . Carbon::parse($c->end_date)->format('d.m.Y') : ' (ohne festes Ende)');
    }

    /** Hinweis in Schritt C und in der Bestätigungsmail (docs/04 B1). */
    public static function kursendeText(iterable $kurse): ?string
    {
        $mitEnde = collect($kurse)->filter(fn (Course $k) => $k->end_date)->values();

        if ($mitEnde->isEmpty()) {
            return null;
        }

        $enden = $mitEnde->map(fn (Course $k) => ($mitEnde->count() > 1 ? "{$k->name} " : '') . 'bis ' . Carbon::parse($k->end_date)->format('d.m.Y'));

        return ($mitEnde->count() > 1 ? 'Deine Kurse laufen: ' : 'Dein Kurs läuft ') . $enden->join(', ', ' und ')
            . '. Danach wählst du in deinem Konto deinen nächsten Kurs – deine Club-Mitgliedschaft läuft weiter.';
    }
}
