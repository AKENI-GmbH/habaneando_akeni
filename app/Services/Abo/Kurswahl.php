<?php

namespace App\Services\Abo;

use App\Mail\Abo\KursGewaehlt;
use App\Mail\Abo\SchuleKursGewaehlt;
use App\Models\Course;
use App\Models\Membership;
use App\Models\MembershipCourse;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Nächster Kurs und Kurstausch für laufende Club-Mitgliedschaften (R-27, docs/04-abo-korrekturen.md B1).
 * Konto und Admin nutzen dieselben Prüfungen.
 *
 * Entscheidungen Jenny 15.12.2026:
 * - Wählbar sind alle aktiven Kurse mit Start ab heute, außer Probestunden.
 * - Mitglieder tauschen nur Kurse, die noch nicht begonnen haben. Aus laufenden Kursen nimmt nur Katy jemanden heraus.
 * - Ein Kurs zählt ab seinem Enddatum nicht mehr zum Limit, der nächste kann schon vorher gewählt werden.
 */
class Kurswahl
{
    /** So viele Tage vor Kursende gilt ein Kurs als „endet bald“. */
    public const BALD_TAGE = 14;

    public function __construct(private Kursplaetze $kursplaetze)
    {
    }

    // ================================================================= Anzeige

    /** @return Collection<int, Course> */
    public static function waehlbareKurse(): Collection
    {
        return Course::with(['location', 'subcategory.category'])
            ->where('status', true)
            ->whereDate('start_date', '>=', now()->toDateString())
            ->whereHas('subcategory.category', fn ($q) => $q->whereNotIn('slug', config('abo.kurswahl.gesperrte_kategorien')))
            ->orderBy('start_date')
            ->get();
    }

    /** "startet" | "laeuft" | "endet_bald" | "beendet" */
    public static function status(Course $k): string
    {
        $heute = now()->toDateString();
        $ende = self::ende($k);

        return match (true) {
            $ende !== null && $ende < $heute => 'beendet',
            self::start($k) > $heute => 'startet',
            $ende !== null && $ende <= now()->addDays(self::BALD_TAGE)->toDateString() => 'endet_bald',
            default => 'laeuft',
        };
    }

    /** Wie viele Plätze des Tarifs sind belegt? Höchststand gleichzeitiger Kurse ab heute. */
    public static function belegt(Collection $kurse): int
    {
        return self::hoechststand($kurse, now()->toDateString(), null);
    }

    /**
     * Welcher gewählte Kurs schließt an welchen an? Jeder Folgekurs zählt nur einmal. Zusammen gebuchte Kurse sind keine
     * Folgekurse füreinander, auch wenn der zweite erst nach dem Ende des ersten beginnt.
     *
     * @return array<int, Course|null> [course_id => Folgekurs]
     */
    public static function folgekurse(Collection $kurse): array
    {
        $frei = $kurse->sortBy(fn (Course $k) => self::start($k))->keyBy('id');
        $ergebnis = [];

        foreach ($kurse->sortBy(fn (Course $k) => self::ende($k) ?? '9999') as $kurs) {
            $folge = self::ende($kurs) === null ? null
                : $frei->first(fn (Course $f) => $f->pivot->added_at > $kurs->pivot->added_at && self::start($f) >= self::ende($kurs));
            $ergebnis[$kurs->id] = $folge;
            $folge && $frei->forget($folge->id);
        }

        return $ergebnis;
    }

    /**
     * Kurse, für die das Mitglied jetzt einen Folgekurs braucht: enden in höchstens 14 Tagen, noch nichts gewählt,
     * und die Mitgliedschaft läuft danach weiter.
     *
     * @return Collection<int, Course>
     */
    public static function ohneFolgekurs(Membership $m): Collection
    {
        $folge = self::folgekurse($m->kurse);

        return $m->kurse->filter(fn (Course $k) => self::status($k) === 'endet_bald' && !$folge[$k->id] && self::laeuftDanachWeiter($m, $k))->values();
    }

    public static function laeuftDanachWeiter(Membership $m, Course $k): bool
    {
        return $m->istLaufend() && (!$m->ends_at || $m->ends_at->toDateString() > self::ende($k));
    }

    /**
     * Alle Termine mit Grund, falls gesperrt. Folgekurse (A1 → A2) zuerst, sonst nach Startdatum.
     *
     * @return Collection<int, array{kurs: Course, gesperrt: ?string, folge: bool, gruppe: string}>
     */
    public static function optionen(Membership $m, ?int $stattCourseId = null): Collection
    {
        $kurse = $m->kurse;

        return self::waehlbareKurse()
            ->reject(fn (Course $k) => $kurse->contains('id', $k->id))
            ->map(fn (Course $k) => [
                'kurs' => $k,
                'gesperrt' => self::hindernis($m, $k, $stattCourseId)[0] ?? null,
                'folge' => $kurse->contains(fn (Course $alt) => self::istFolgekurs($alt, $k)),
                'gruppe' => (string) $k->subcategory->category->name,
            ])
            ->sortBy(fn (array $o) => ($o['folge'] ? '0' : '1') . self::start($o['kurs']))
            ->values();
    }

    /**
     * Bis zu $anzahl buchbare Vorschläge für die Erinnerungsmail, passende Folgekurse zuerst. Höhere Stufen, für die der
     * vorige Kurs fehlt (z. B. Bachata A3 nach Salsa A1), schlagen wir nicht vor – wählbar bleiben sie im Konto.
     */
    public static function vorschlaege(Membership $m, int $anzahl = 3): Collection
    {
        return self::optionen($m)->whereNull('gesperrt')
            ->filter(fn (array $o) => $o['folge'] || !preg_match('/\bA[2-9]\b|\bM\d\b|Mittelstufe|Fortgeschritten/u', $o['kurs']->name . ' ' . $o['kurs']->subcategory->name))
            ->take($anzahl)->pluck('kurs')->values();
    }

    /** "Salsa A1" → "Salsa A2 - 6x60 min": gleicher Name vor der Stufe, gleiche Kategorie, nächste Stufe. */
    public static function istFolgekurs(Course $alt, Course $neu): bool
    {
        $stufe = fn (Course $k) => preg_match('/^(.*?)\s*\bA(\d)\b/u', $k->name, $t) ? [mb_strtolower(trim($t[1])), (int) $t[2]] : null;
        [$a, $n] = [$stufe($alt), $stufe($neu)];

        return $a && $n && $a[0] === $n[0] && $n[1] === $a[1] + 1
            && $alt->subcategory?->category_id === $neu->subcategory?->category_id;
    }

    // ================================================================= Prüfung

    /**
     * Was spricht gegen diesen Kurs? null = wählbar.
     *
     * @return array{0: string, 1: string}|null [kurz für die Liste, ganzer Satz]
     */
    public static function hindernis(Membership $m, Course $k, ?int $stattCourseId = null): ?array
    {
        $andere = $m->kurse->reject(fn (Course $c) => $c->id === $stattCourseId)->values();

        if (AboKurse::istVoll($k)) {
            return ['ausgebucht', "{$k->name} ist leider ausgebucht. Bitte wähle einen anderen Kurs."];
        }

        if (self::start($k) < $m->start_date->toDateString()) {
            return ['startet vor deiner Mitgliedschaft', 'Dieser Kurs beginnt, bevor deine Club-Mitgliedschaft startet (' . AboTermine::datum($m->start_date) . ').'];
        }

        if ($m->ends_at && self::start($k) > $m->ends_at->toDateString()) {
            return ['startet nach dem Ende deiner Mitgliedschaft', 'Dieser Kurs beginnt erst, wenn deine Club-Mitgliedschaft schon beendet ist (' . AboTermine::datum($m->ends_at) . ').'];
        }

        if ($gleichzeitig = AboKurse::ueberschneidung($k, $andere)) {
            return ['gleichzeitig mit ' . $gleichzeitig->name, AboKurse::ueberschneidungText($k, $gleichzeitig)];
        }

        $limit = AboTarif::kursLimit($m->umfang);

        if ($limit !== null && self::hoechststand($andere->push($k), self::start($k), self::ende($k)) > $limit) {
            return [
                'überschneidet sich mit deinen Kursen',
                "Mit deinem Tarif kannst du {$limit} " . ($limit === 1 ? 'Kurs' : 'Kurse') . ' gleichzeitig besuchen. Wähle einen Kurs, der nach deinem jetzigen beginnt.',
            ];
        }

        return null;
    }

    /** Höchste Zahl gleichzeitig laufender Kurse im Zeitraum. Am Enddatum ist der Platz schon wieder frei. */
    private static function hoechststand(Collection $kurse, string $von, ?string $bis): int
    {
        return $kurse->map(fn (Course $k) => max(self::start($k), $von))
            ->push($von)
            ->filter(fn (string $tag) => $tag === $von || $bis === null || $tag < $bis)
            ->map(fn (string $tag) => $kurse->filter(fn (Course $k) => self::start($k) <= $tag && (self::ende($k) === null || self::ende($k) > $tag))->count())
            ->max() ?? 0;
    }

    private static function start(Course $k): string
    {
        return Carbon::parse($k->start_date)->toDateString();
    }

    private static function ende(Course $k): ?string
    {
        return $k->end_date ? Carbon::parse($k->end_date)->toDateString() : null;
    }

    // ================================================================= Ändern

    /**
     * Kurs wählen, optional im Tausch gegen einen anderen. $durchSchule = Katy im Admin (darf auch laufende Kurse ersetzen).
     */
    public function waehlen(Membership $m, int $courseId, ?string $rolle = null, ?int $stattCourseId = null, bool $durchSchule = false): Course
    {
        [$m, $kurs, $alt] = DB::transaction(function () use ($m, $courseId, $rolle, $stattCourseId, $durchSchule) {
            // Sperren: Doppelklick und der letzte freie Platz
            $m = Membership::whereKey($m->id)->lockForUpdate()->firstOrFail();
            Course::whereKey($courseId)->lockForUpdate()->first();

            if (!$m->istLaufend()) {
                throw new AboFehler('Für diese Club-Mitgliedschaft kann kein Kurs mehr gewählt werden.');
            }

            $kurs = self::waehlbareKurse()->firstWhere('id', $courseId);

            if (!$kurs || $m->kurse->contains('id', $courseId)) {
                throw new AboFehler($kurs ? 'Diesen Kurs hast du schon gewählt.' : 'Dieser Kurs ist nicht mehr buchbar. Bitte wähle einen anderen.');
            }

            $alt = $stattCourseId ? $this->pruefeEntfernbar($m, $stattCourseId, $durchSchule) : null;

            if ($grund = self::hindernis($m, $kurs, $alt?->id)) {
                throw new AboFehler($grund[1]);
            }

            if (AboKurse::enthaeltPaarkurs([$kurs]) && !$m->tanzrolle) {
                if (!in_array($rolle, ['frau', 'mann'], true)) {
                    throw new AboFehler('Bitte wähle, ob du im Paarkurs als Frau oder als Mann tanzt.');
                }
                $m->update(['tanzrolle' => $rolle]);
            }

            // Beim Tausch tritt der neue Kurs an die Stelle des alten (wichtig für folgekurse()).
            $seit = $alt ? $alt->pivot->added_at : now();

            if ($alt) {
                $this->loese($m, $alt);
            }

            MembershipCourse::create(['membership_id' => $m->id, 'course_id' => $kurs->id, 'added_at' => $seit]);
            $this->kursplaetze->belegen($m, $kurs->id);

            if ($m->ends_at) {
                $this->kursplaetze->anEndeAnpassen($m); // gekündigt: höchstens bis zum Ende der Mitgliedschaft
            }

            return [$m->fresh(['customer', 'kurse.location']), $kurs, $alt];
        });

        $this->sende($m, $kurs, $alt, $durchSchule);

        return $kurs;
    }

    /** Nur Admin: Kurs ohne Ersatz entfernen. */
    public function entfernen(Membership $m, int $courseId): Course
    {
        return DB::transaction(function () use ($m, $courseId) {
            $m = Membership::whereKey($m->id)->lockForUpdate()->firstOrFail();
            $kurs = $this->pruefeEntfernbar($m, $courseId, true);
            $this->loese($m, $kurs);

            return $kurs;
        });
    }

    private function pruefeEntfernbar(Membership $m, int $courseId, bool $durchSchule): Course
    {
        $kurs = $m->kurse->firstWhere('id', $courseId);

        if (!$kurs || self::status($kurs) === 'beendet') {
            throw new AboFehler('Dieser Kurs kann nicht mehr geändert werden.');
        }

        if (!$durchSchule && self::status($kurs) !== 'startet') {
            throw new AboFehler("{$kurs->name} hat schon begonnen. Zum Tauschen schreib uns bitte an info@habaneando.com.");
        }

        return $kurs;
    }

    private function loese(Membership $m, Course $kurs): void
    {
        $zeile = $m->membershipCourses()->where('course_id', $kurs->id)->whereNull('removed_at')->firstOrFail();
        $this->kursplaetze->freigeben($zeile);
        $zeile->update(['removed_at' => now()]);
    }

    private function sende(Membership $m, Course $kurs, ?Course $alt, bool $durchSchule): void
    {
        try {
            Mail::to($m->customer?->email ?? $m->kontakt_email)->send(new KursGewaehlt($m, $kurs, $alt, $durchSchule));

            if (!$durchSchule) {
                Mail::to((string) config('abo.notify_email'))->send(new SchuleKursGewaehlt($m, $kurs, $alt));
            }
        } catch (\Throwable $e) {
            Log::error('Abo: Mail zur Kurswahl konnte nicht gesendet werden', ['membership_id' => $m->id, 'fehler' => class_basename($e)]);
        }
    }
}
