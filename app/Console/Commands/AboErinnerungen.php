<?php

namespace App\Console\Commands;

use App\Mail\Abo\KursendeErinnerung;
use App\Mail\Abo\SchuleOhneKurs;
use App\Mail\Abo\SchuleWochenuebersicht;
use App\Models\Course;
use App\Models\Membership;
use App\Services\Abo\Kurswahl;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Täglich über den Scheduler: Erinnerungen bei Kursende (R-32, ABOMODELL.md Abschnitt 6a).
 * Fällt ein Lauf aus, holt der nächste ihn nach. Jede Mail geht nur einmal raus (Tabelle abo_erinnerungen).
 */
class AboErinnerungen extends Command
{
    protected $signature = 'abo:erinnerungen';

    protected $description = 'Abomodell: Erinnerungen bei Kursende an Mitglieder und Schule verschicken';

    private int $gesendet = 0;

    public function handle(): int
    {
        $mitglieder = Membership::laufend()->with(['customer', 'kurse.location', 'kurse.subcategory.category'])->orderBy('id')->get();

        foreach ($mitglieder as $m) {
            $this->erinnereMitglied($m);
        }

        if (now()->isMonday()) {
            $this->wochenuebersicht($mitglieder);
        }

        $this->ohneKurs();
        $this->info("{$this->gesendet} Erinnerungen verschickt.");

        return self::SUCCESS;
    }

    private function erinnereMitglied(Membership $m): void
    {
        $folgekurse = Kurswahl::folgekurse($m->kurse);

        foreach ($m->kurse->filter(fn (Course $k) => Kurswahl::status($k) === 'endet_bald') as $kurs) {
            if (!Kurswahl::laeuftDanachWeiter($m, $kurs)) {
                continue;
            }

            $letzte = Carbon::parse($kurs->end_date)->lessThanOrEqualTo(now()->addDays(3)->endOfDay());
            $folge = $folgekurse[$kurs->id];

            if ($letzte && $folge) {
                continue;
            }

            $this->sendeEinmal(
                [($letzte ? 'kursende_3' : 'kursende_14') . ":{$m->id}:{$kurs->id}"],
                $m->customer?->email ?? $m->kontakt_email,
                fn () => new KursendeErinnerung($m, $kurs, $folge, $folge ? collect() : Kurswahl::vorschlaege($m), $letzte),
            );
        }
    }

    private function wochenuebersicht($mitglieder): void
    {
        $kurse = [];

        foreach ($mitglieder as $m) {
            $folgekurse = Kurswahl::folgekurse($m->kurse);

            foreach ($m->kurse->filter(fn (Course $k) => Kurswahl::status($k) === 'endet_bald') as $kurs) {
                $kurse[$kurs->id]['kurs'] = $kurs;
                $kurse[$kurs->id]['mitglieder'][] = ['m' => $m, 'folgekurs' => $folgekurse[$kurs->id]];
            }
        }

        if ($kurse) {
            $sortiert = collect($kurse)->sortBy(fn ($z) => $z['kurs']->end_date)->values()->all();
            $this->sendeEinmal(['wochenuebersicht:' . now()->format('o-\WW')], (string) config('abo.notify_email'), fn () => new SchuleWochenuebersicht($sortiert));
        }
    }

    /** 7 Tage nach dem letzten Kurs, pro Mitglied und Kurs einmal – alle neuen Fälle eines Tages in einer Mail. */
    private function ohneKurs(): void
    {
        $neu = [];

        foreach (Membership::ohneAktivenKurs()->with(['customer', 'kurse'])->get() as $m) {
            $letzter = $m->kurse->sortBy('end_date')->last();
            $schluessel = $letzter ? "ohne_kurs:{$m->id}:{$letzter->id}" : null;

            if ($letzter
                && Carbon::parse($letzter->end_date)->lessThanOrEqualTo(now()->subDays(7)->endOfDay())
                && !DB::table('abo_erinnerungen')->where('schluessel', $schluessel)->exists()) {
                $neu[$schluessel] = ['m' => $m, 'letzter' => $letzter];
            }
        }

        if ($neu) {
            $this->sendeEinmal(array_keys($neu), (string) config('abo.notify_email'), fn () => new SchuleOhneKurs(array_values($neu)));
        }
    }

    /**
     * Erst merken, dann senden: Zwei gleichzeitige Läufe schicken nichts doppelt. Scheitert der Versand, wird der
     * Merker gelöscht und der nächste Lauf versucht es erneut.
     *
     * @param array<int, string> $schluessel
     * @param callable(): Mailable $mail
     */
    private function sendeEinmal(array $schluessel, string $an, callable $mail): void
    {
        $zeilen = array_map(fn ($s) => ['schluessel' => $s, 'gesendet_at' => now()], $schluessel);

        if (DB::table('abo_erinnerungen')->insertOrIgnore($zeilen) === 0) {
            return;
        }

        try {
            Mail::to($an)->send($mail());
            $this->gesendet++;
        } catch (\Throwable $e) {
            DB::table('abo_erinnerungen')->whereIn('schluessel', $schluessel)->delete();
            Log::error('Abo: Erinnerung konnte nicht gesendet werden', ['schluessel' => $schluessel, 'fehler' => class_basename($e)]);
        }
    }
}
