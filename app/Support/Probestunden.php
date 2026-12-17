<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseCategory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Daten für die Probestunden-Seite: je Tanzstil der nächste buchbare Termin, weitere Termine, Preis und Dauer. */
class Probestunden
{
    private Collection $termine;

    public function __construct(private CourseCategory $kategorie)
    {
        $jetzt = now('Europe/Berlin');

        $this->termine = Course::with('subcategory')
            ->whereIn('subcategory_id', $kategorie->subcategories()->select('id'))
            ->where('status', true)
            ->whereDate('start_date', '>=', $jetzt->toDateString())
            ->get()
            ->filter(fn (Course $k) => $this->beginn($k)->gt($jetzt) && !$k->is_sold_out)
            ->sortBy(fn (Course $k) => $this->beginn($k)->getTimestamp())
            ->values();
    }

    /** @return array<int, array{name:string, zusatz:?string, bild:string, termine:array<int, array{text:string, link:string}>}> */
    public function stile(): array
    {
        $offen = $this->termine;
        $stile = [];

        foreach (config('habaneando.probestunde.stile') as $stil) {
            [$passend, $offen] = $offen->partition(fn (Course $k) => Str::containsAll(Str::lower($k->name), $stil['passt']));
            $stile[] = ['name' => $stil['name'], 'zusatz' => $stil['zusatz'], 'bild' => Tanzstilbild::url($stil['bild']), 'termine' => $this->liste($passend)];
        }

        foreach ($offen->groupBy(fn (Course $k) => trim($k->name)) as $name => $kurse) {
            $stile[] = ['name' => $name, 'zusatz' => null, 'bild' => Tanzstilbild::url($this->kategorie->slug), 'termine' => $this->liste($kurse)];
        }

        return $stile;
    }

    /** „10 €“, bei unterschiedlichen Preisen „ab 10 €“. Kommt aus den Unterkategorien im Admin. */
    public function preis(): ?string
    {
        $preise = ($this->termine->isNotEmpty() ? $this->termine->pluck('subcategory') : $this->kategorie->subcategories)
            ->pluck('amount')->filter()->map(fn ($p) => (float) $p)->unique()->sort()->values();

        if ($preise->isEmpty()) {
            return null;
        }

        $p = $preise->first();

        return ($preise->count() > 1 ? 'ab ' : '') . number_format($p, fmod($p, 1.0) === 0.0 ? 0 : 2, ',', '.') . ' €';
    }

    public function minuten(): int
    {
        $k = $this->termine->first();
        $minuten = $k ? Carbon::parse($k->getRawOriginal('schedule_time_from'))->diffInMinutes(Carbon::parse($k->getRawOriginal('schedule_time_to'))) : 0;

        return $minuten ?: 60;
    }

    private function liste(Collection $kurse): array
    {
        return $kurse->map(fn (Course $k) => [
            'text' => Termin::text($k->start_date, $k->getRawOriginal('schedule_time_from'), $k->getRawOriginal('schedule_time_to')),
            'link' => route('frontend.course.show', $k),
        ])->values()->all();
    }

    private function beginn(Course $k): Carbon
    {
        return Carbon::parse(Carbon::parse($k->start_date)->toDateString() . ' ' . $k->getRawOriginal('schedule_time_from'), 'Europe/Berlin');
    }
}
