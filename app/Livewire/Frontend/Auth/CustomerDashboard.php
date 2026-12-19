<?php

namespace App\Livewire\Frontend\Auth;

use App\Models\ClubMember;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\MembershipCourse;
use App\Services\Abo\AboKonfiguration;
use App\Services\Abo\AboKurse;
use App\Support\Termin;
use App\Traits\HasPage;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Kundenkonto: /konto (Mein Konto) und /konto?tab=mitgliedschaft (Meine Club-Mitgliedschaft).
 * Alle Daten kommen vom eingeloggten Kunden, nie aus dem Browser.
 */
class CustomerDashboard extends Component
{
    use HasPage;

    protected $identifier = 'customer-konto';

    /** "konto" | "mitgliedschaft" */
    public string $activeTab = 'konto';

    public function mount(): void
    {
        $this->activeTab = request()->query('tab') === 'mitgliedschaft' ? 'mitgliedschaft' : 'konto';
    }

    public function render()
    {
        $kunde = auth()->guard('customer')->user();
        $neu = config('abo.enabled') ? Membership::fuerKonto($kunde->id) : null;
        $alt = ClubMember::with('clubRate.category')->where('customer_id', $kunde->id)->latest('id')->get();

        return view('livewire.frontend.auth.customer-dashboard', [
            'kunde' => $kunde,
            'neu' => $neu,
            'alt' => $alt,
        ] + ($this->activeTab === 'konto' ? $this->buchungen($kunde) : [
            // In der Testphase ist die Anmeldung mit einem Passwort gesperrt: dann zur normalen Infoseite.
            'anmeldungOffen' => config('abo.enabled') && !config('abo.testphase') && AboKonfiguration::problem() === null,
        ]));
    }

    /** @return array{kommende: Collection, fruehere: Collection} */
    private function buchungen(Customer $kunde): array
    {
        // Kurse der Club-Mitgliedschaft stehen in Tab 2 und zählen hier nicht als eigene Buchung.
        $ueberAbo = MembershipCourse::whereNotNull('course_subscription_id')->select('course_subscription_id');

        $kurse = $kunde->courseSubscriptions()->with(['course.location', 'course.subcategory.category'])
            ->whereNotIn('id', $ueberAbo)->get()->filter(fn ($b) => $b->course)
            ->map(fn ($b) => [
                'art' => $b->course->subcategory?->category?->slug === 'probestunde' ? 'Probestunde' : 'Kurs',
                'name' => trim($b->course->name),
                'termin' => AboKurse::terminLang($b->course),
                'zeitraum' => $b->course->end_date && $b->course->end_date !== $b->course->start_date ? AboKurse::zeitraum($b->course) : null,
                'beginn' => Carbon::parse($b->course->start_date),
                'ende' => Carbon::parse($b->course->end_date ?: ($b->valid_to ?: $b->course->start_date)),
            ]);

        $events = $kunde->eventSubscriptions()->with('event.location')->get()->filter(fn ($b) => $b->event)
            ->map(fn ($b) => [
                'art' => 'Event',
                'name' => trim($b->event->name),
                'termin' => Termin::event($b->event) . ($b->event->location ? " · {$b->event->location->name}" : ''),
                'zeitraum' => $b->tickets > 1 ? "{$b->tickets} Tickets" : null,
                'beginn' => Carbon::parse($b->event->date_from),
                'ende' => Carbon::parse($b->event->date_to),
            ]);

        [$kommende, $fruehere] = collect([...$kurse, ...$events])->partition(fn ($b) => $b['ende']->endOfDay()->isFuture());

        return ['kommende' => $kommende->sortBy('beginn')->values(), 'fruehere' => $fruehere->sortByDesc('beginn')->values()];
    }
}
