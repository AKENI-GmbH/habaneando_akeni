<?php

namespace Tests\Feature;

use App\Livewire\Frontend\Abo\AboAnmeldung;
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
                    'schedule_day' => 'Freitag', 'schedule_time_from' => '20:00', 'schedule_time_to' => '21:00',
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

    public function test_all_nine_prices_match_katys_draft(): void
    {
        $erwartet = [
            3 => ['1h' => 99, '2h' => 129, 'alle' => 159],
            12 => ['1h' => 79, '2h' => 99, 'alle' => 139],
            24 => ['1h' => 59, '2h' => 79, 'alle' => 129],
        ];

        $c = Livewire::test(AboAnmeldung::class);

        foreach ($erwartet as $laufzeit => $preise) {
            foreach ($preise as $umfang => $preis) {
                $c->call('waehleTarif', $laufzeit, $umfang)->assertSet('laufzeit', $laufzeit)->assertSet('umfang', $umfang);
                $this->assertSame($preis, $c->instance()->preis, "{$laufzeit} Monate / {$umfang}");
            }
        }
    }

    public function test_default_selection_is_12_months_2_hours_99_euro(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->assertSet('laufzeit', 12)->assertSet('umfang', '2h')
            ->assertSee('99 €')->assertSee('12 Monate · 2 Std. pro Woche')
            ->assertSee('Weiter zur Kurswahl');
    }

    public function test_unknown_tariff_is_ignored(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('waehleTarif', 6, '2h')->assertSet('laufzeit', 12)
            ->call('waehleTarif', 12, 'xyz')->assertSet('umfang', '2h');
    }

    public function test_course_step_lists_only_upcoming_dates(): void
    {
        Livewire::test(AboAnmeldung::class)
            ->call('weiter')
            ->assertSet('schritt', 'B')
            ->assertSee('Wähle deine Kurse')
            ->assertSee('Salsa · Anfänger')
            ->assertSee('Fr 20–21 Uhr')
            ->assertDontSee('Mo 18–19 Uhr');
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

    public function test_payment_step_validates_iban_and_agb(): void
    {
        $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'maria@example.org')
            ->set('iban', 'DE89 3704 0044 0532 0130 01') // Prüfziffer falsch
            ->call('weiter')
            ->assertHasErrors(['iban', 'agb'])
            ->assertSet('schritt', 'C')
            ->assertSee('Zahlungspflichtig buchen');
    }

    public function test_successful_booking_shows_confirmation_and_stores_nothing(): void
    {
        $tabellen = ['customers', 'club_members', 'course_subscriptions'];
        $vorher = collect($tabellen)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);

        $c = $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'maria@example.org')
            ->set('iban', 'de89 3704 0044 0532 0130 00')
            ->set('agb', true)
            ->call('weiter')
            ->assertHasNoErrors()
            ->assertSet('schritt', 'D')
            ->assertSet('iban', '')
            ->assertSee('Deine Anmeldung')
            ->assertSee('Salsa + Bachata')
            ->assertSee('12 Monate · 2 Std. pro Woche')
            ->assertSee('99 €')
            ->assertSee('Zur Startseite')
            ->assertDontSee('kurs_anmeldung');

        $this->assertStringStartsWith('DEMO-', $c->get('demoId'));
        foreach ($tabellen as $t) {
            $this->assertSame($vorher[$t], DB::table($t)->count(), "In {$t} darf nichts gespeichert werden");
        }
    }

    public function test_tracking_event_only_when_enabled_and_without_personal_data(): void
    {
        config(['abo.tracking_enabled' => true]);

        $c = $this->zuSchrittC()
            ->set('name', 'Maria Muster')
            ->set('email', 'maria@example.org')
            ->set('iban', 'DE89370400440532013000')
            ->set('agb', true)
            ->call('weiter')
            ->assertSee('"event":"kurs_anmeldung"', false)
            ->assertSee('"value":99', false)
            ->assertSee('"tarif_laufzeit":"12 Monate"', false);

        $payload = json_encode($c->instance()->trackingPayload());
        $this->assertStringNotContainsString('Maria', $payload);
        $this->assertStringNotContainsString('example.org', $payload);
        $this->assertStringNotContainsString('DE89', $payload);
    }

    public function test_iban_check(): void
    {
        $this->assertTrue(AboAnmeldung::istGueltigeIban('DE89 3704 0044 0532 0130 00'));
        $this->assertTrue(AboAnmeldung::istGueltigeIban('de89370400440532013000'));
        $this->assertTrue(AboAnmeldung::istGueltigeIban('AT61 1904 3002 3457 3201'));
        $this->assertFalse(AboAnmeldung::istGueltigeIban('DE89 3704 0044 0532 0130 01'));
        $this->assertFalse(AboAnmeldung::istGueltigeIban('DE89 3704 0044 0532 0130'));
        $this->assertFalse(AboAnmeldung::istGueltigeIban('Hallo'));
        $this->assertFalse(AboAnmeldung::istGueltigeIban(''));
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
