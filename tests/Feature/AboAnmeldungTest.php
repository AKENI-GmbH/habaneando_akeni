<?php

namespace Tests\Feature;

use App\Livewire\Frontend\Abo\AboAnmeldung;
use App\Livewire\Frontend\Abo\AboDanke;
use App\Services\Abo\StripeAbo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AboAnmeldungTest extends TestCase
{
    use RefreshDatabase;

    private array $kurse = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['abo.enabled' => true, 'abo.tracking_enabled' => false]);
        Http::fake(); // keine echten CDN-Abfragen für Kategoriebilder

        $now = now();
        $locationId = DB::table('locations')->insertGetId(['name' => 'Studio', 'address' => 'Brunckstr. 8', 'city' => 'Speyer', 'zip' => '67346', 'created_at' => $now, 'updated_at' => $now]);
        $teacherId = DB::table('teachers')->insertGetId(['first_name' => 'Test', 'created_at' => $now, 'updated_at' => $now]);

        // Unterkategorien mit den IDs aus config/abo.php anlegen
        $kurse = [];
        foreach (config('abo.kurse') as $i => $k) {
            $catId = DB::table('course_categories')->insertGetId(['name' => $k['kurz'], 'slug' => $k['kategorie_slug'], 'created_at' => $now, 'updated_at' => $now]);
            DB::table('course_subcategories')->insert(['id' => $k['subcategory_id'], 'category_id' => $catId, 'name' => 'Anfänger', 'slug' => 'anf-' . $i, 'created_at' => $now, 'updated_at' => $now]);

            foreach ([7, 30] as $tage) {
                $kurse[$k['subcategory_id']][] = DB::table('courses')->insertGetId([
                    'course_id' => "T{$i}{$tage}", 'name' => $k['kurz'] . ' A1', 'slug' => "k-{$i}-{$tage}",
                    'location_id' => $locationId, 'subcategory_id' => $k['subcategory_id'], 'teacher1_id' => $teacherId,
                    'schedule_day' => 'Freitag', 'schedule_time_from' => [20, 21, 19][$i] . ':00', 'schedule_time_to' => [21, 22, 20][$i] . ':00', // nacheinander, nicht gleichzeitig
                    'start_date' => $now->copy()->addDays($tage)->toDateString(),
                    'end_date' => $now->copy()->addDays($tage + 42)->toDateString(),
                    'status' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        // vergangener Kurs darf nicht auftauchen
        DB::table('courses')->insert([
            'course_id' => 'ALT', 'name' => 'Alt', 'slug' => 'alt', 'location_id' => $locationId,
            'subcategory_id' => config('abo.kurse')[0]['subcategory_id'], 'teacher1_id' => $teacherId,
            'schedule_day' => 'Montag', 'schedule_time_from' => '18:00', 'schedule_time_to' => '19:00',
            'start_date' => $now->copy()->subDays(10)->toDateString(), 'status' => true,
        ]);

        $this->kurse = $kurse;
    }

    private function salsa(int $n = 0): int { return $this->kurse[1][$n]; }
    private function bachata(int $n = 0): int { return $this->kurse[3][$n]; }
    private function ladyStyle(int $n = 0): int { return $this->kurse[48][$n]; }

    public function test_flow_is_hidden_when_feature_flag_is_off(): void
    {
        config(['abo.enabled' => false]);

        Livewire::test(AboAnmeldung::class)->assertStatus(404);
    }

    public function test_all_nine_prices_match_prices_of_19_12_2026(): void
    {
        $erwartet = [
            3 => ['1h' => 129, '2h' => 149, 'alle' => 199],
            12 => ['1h' => 99, '2h' => 119, 'alle' => 169],
            24 => ['1h' => 79, '2h' => 99, 'alle' => 149],
        ];

        $c = Livewire::test(AboAnmeldung::class);

        foreach ($erwartet as $laufzeit => $preise) {
            foreach ($preise as $umfang => $preis) {
                $c->call('waehleTarif', $laufzeit, $umfang)->assertSet('laufzeit', $laufzeit)->assertSet('umfang', $umfang);
                $this->assertSame($preis, $c->instance()->preis, "{$laufzeit} Monate / {$umfang}");
            }
        }
    }

    public function test_default_selection_is_24_months_2_hours_99_euro(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->assertSet('laufzeit', 24)->assertSet('umfang', '2h')
            ->assertSee('99 €')->assertSee('24 Monate · 2 Std. pro Woche')
            ->assertSee('Weiter zur Kurswahl');
    }

    public function test_unknown_tariff_is_ignored(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('waehleTarif', 6, '2h')->assertSet('laufzeit', 24)
            ->call('waehleTarif', 12, 'xyz')->assertSet('umfang', '2h');
    }

    public function test_course_step_lists_only_upcoming_dates(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('weiter')
            ->assertSet('schritt', 'B')
            ->assertSee('Wähle deine Kurse')
            ->assertSee('Salsa · Anfänger')
            ->assertSee(now()->addDays(7)->format('d.m.Y') . ' · 20-21 Uhr')
            ->assertSee(now()->addDays(30)->format('d.m.Y') . ' · 20-21 Uhr')
            ->assertDontSee(now()->subDays(10)->format('d.m.Y'))
            ->assertDontSee('18-19 Uhr');
    }

    public function test_one_hour_allows_only_one_course(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('waehleTarif', 12, '1h')
            ->call('weiter')
            ->set('auswahl.1', $this->salsa())
            ->set('auswahl.3', $this->bachata())
            ->assertHasErrors('auswahl')
            ->assertSet('auswahl.3', null)
            ->assertSet('auswahl.1', $this->salsa())
            ->call('weiter')
            ->assertSet('schritt', 'C');
    }

    public function test_two_hours_need_two_courses(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('weiter')
            ->call('weiter')
            ->assertHasErrors('auswahl')->assertSet('schritt', 'B')
            ->set('auswahl.1', $this->salsa())
            ->call('weiter')
            ->assertHasErrors('auswahl')->assertSet('schritt', 'B')
            ->set('auswahl.3', $this->bachata())
            ->call('weiter')
            ->assertSet('schritt', 'C');
    }

    public function test_all_courses_allows_any_number(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('waehleTarif', 24, 'alle')
            ->call('weiter')
            ->set('auswahl.1', $this->salsa())
            ->set('auswahl.3', $this->bachata())
            ->set('auswahl.48', $this->ladyStyle())
            ->assertHasNoErrors()
            ->call('weiter')
            ->assertSet('schritt', 'C');
    }

    public function test_downgrading_tariff_trims_selection(): void
    {
        $c = Livewire::test(AboAnmeldung::class)
            ->call('weiter')
            ->set('auswahl.1', $this->salsa())
            ->set('auswahl.3', $this->bachata())
            ->call('zurueck')
            ->call('waehleTarif', 12, '1h');

        $this->assertSame(1, $c->instance()->anzahlGewaehlt());
    }

    public function test_back_navigation_keeps_data(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('waehleTarif', 3, '2h')
            ->call('weiter')
            ->set('auswahl.1', $this->salsa())
            ->set('auswahl.3', $this->bachata())
            ->call('weiter')
            ->set('name', 'Maria Muster')
            ->call('zurueck')->assertSet('schritt', 'B')
            ->call('geheZu', 'A')->assertSet('schritt', 'A')
            ->assertSet('laufzeit', 3)->assertSet('umfang', '2h')
            ->assertSet('auswahl.1', $this->salsa())
            ->assertSet('name', 'Maria Muster');
    }

    public function test_payment_step_validates_contact_and_agb(): void
    {
        $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'keine-mail-adresse')
            ->call('weiter')
            ->assertHasErrors(['email', 'agb'])
            ->assertSet('schritt', 'C')
            ->assertSee('Zahlungspflichtig bestellen');

        $this->assertSame(0, DB::table('memberships')->count(), 'Ohne gültige Daten darf nichts angelegt werden');
    }

    public function test_booking_creates_pending_membership_and_redirects_to_stripe(): void
    {
        $this->fakeStripe();
        $tabellen = ['customers', 'club_members', 'course_subscriptions'];
        $vorher = collect($tabellen)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

        $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'maria@example.org')
            ->set('agb', true)
            ->call('weiter')
            ->assertHasErrors(['tanzrolle', 'sofortbeginn']) // Paarkurs, Start in 7 Tagen (Widerrufsfrist)
            ->assertNoRedirect()
            ->set('tanzrolle', 'frau')
            ->set('sofortbeginn', true)
            ->call('weiter')
            ->assertHasNoErrors()
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_feature');

        $m = DB::table('memberships')->sole();
        $this->assertSame('pending', $m->status, 'Bestätigt wird erst per Webhook');
        $this->assertSame(9900, (int) $m->preis_cent);
        $this->assertSame('cs_test_feature', $m->stripe_checkout_session_id);
        $this->assertEqualsCanonicalizing([$this->salsa(), $this->bachata()], DB::table('membership_courses')->pluck('course_id')->all());

        foreach ($tabellen as $t) {
            $this->assertSame($vorher[$t], DB::table($t)->count(), "In {$t} darf vor der Bestätigung nichts gespeichert werden");
        }
    }

    public function test_tracking_event_only_when_enabled_and_without_personal_data(): void
    {
        $this->fakeStripe();
        $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'maria@example.org')
            ->set('agb', true)
            ->set('tanzrolle', 'frau')
            ->set('sofortbeginn', true)
            ->call('weiter');
        DB::table('memberships')->update(['confirmed_at' => now(), 'status' => 'scheduled']);

        // aus: kein Event
        Livewire::withQueryParams(['session_id' => 'cs_test_feature'])->test(AboDanke::class)
            ->assertSee('Deine Anmeldung')
            ->assertDontSee('kurs_anmeldung');

        // an: Event ohne personenbezogene Daten
        config(['abo.tracking_enabled' => true]);
        $c = Livewire::withQueryParams(['session_id' => 'cs_test_feature'])->test(AboDanke::class)
            ->assertSee('"event":"kurs_anmeldung"', false)
            ->assertSee('"value":99', false)
            ->assertSee('"tarif_laufzeit":"24 Monate"', false);

        $payload = json_encode($c->get('trackingEvent'));
        $this->assertStringNotContainsString('Maria', $payload);
        $this->assertStringNotContainsString('example.org', $payload);
    }

    public function test_no_iban_is_asked_or_stored(): void
    {
        // Zahlung läuft komplett über Stripe (docs/01-abo.md): kein IBAN-Feld, keine IBAN-Spalte.
        $this->zuSchrittC()
            ->assertDontSee('IBAN')
            ->assertSee('Stripe');

        $this->assertFalse(property_exists(AboAnmeldung::class, 'iban'));
        foreach (\Illuminate\Support\Facades\Schema::getColumnListing('memberships') as $spalte) {
            $this->assertStringNotContainsStringIgnoringCase('iban', $spalte);
        }
    }

    /** Stripe-Aufrufe ersetzen: kein Netz, feste Checkout-URL. */
    private function fakeStripe(): void
    {
        $this->app->instance(StripeAbo::class, new class extends StripeAbo {
            public function preisId(int $laufzeit, string $umfang): string
            {
                return 'price_test_' . $laufzeit . '_' . $umfang;
            }

            public function erstelleCheckout(array $parameter, string $idempotencyKey): \Stripe\Checkout\Session
            {
                return \Stripe\Checkout\Session::constructFrom(['id' => 'cs_test_feature', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_feature', 'payment_status' => 'unpaid']);
            }

            public function checkoutSession(string $sessionId): \Stripe\Checkout\Session
            {
                return \Stripe\Checkout\Session::constructFrom(['id' => $sessionId, 'payment_status' => 'paid']);
            }

            public function checkoutAblaufenLassen(string $sessionId): void
            {
            }
        });
    }

    private function zuSchrittC()
    {
        return Livewire::test(AboAnmeldung::class)
            ->call('weiter')
            ->set('auswahl.1', $this->salsa())
            ->set('auswahl.3', $this->bachata())
            ->call('weiter')
            ->assertSet('schritt', 'C');
    }
}
