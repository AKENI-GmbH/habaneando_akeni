<?php

namespace Tests\Feature;

use App\Livewire\Frontend\HomeFrontPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    private string $heroPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->heroPath = public_path('images/hero.webp');
        $this->assertFileDoesNotExist($this->heroPath, 'Test würde ein echtes Hero-Foto überschreiben');
    }

    protected function tearDown(): void
    {
        @unlink($this->heroPath);
        parent::tearDown();
    }

    public function test_hero_without_photo_shows_texts_course_tiles_and_fallback_image(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertNull(HomeFrontPage::findHeroImage());
        $this->assertMatchesRegularExpression('/Salsa &amp; Bachata lernen(<br[^>]*>)?\s*in Speyer/', $html);
        $this->assertStringContainsString('Mit oder ohne Tanzpartner – ganz ohne Vorkenntnisse.', $html);
        $this->assertMatchesRegularExpression('/href="\/tanzen\/probestunde"[^>]*>\s*Jetzt Probestunde buchen <span aria-hidden="true">→<\/span>/', $html);
        $this->assertStringContainsString('Unsere Tanzkurse', $html);
        $this->assertStringContainsString('Unsere Anfängerkurse', $html);
        $this->assertStringContainsString('Erlebe Kuba Hautnah', $html);
        foreach (['salsa' => 'Salsa Cubana', 'bachata' => 'Bachata', 'lady-style' => 'Lady Style', 'rueda-de-casino' => 'Rueda de Casino', 'solo-tanz' => 'Flamenco'] as $slug => $stil) {
            $this->assertMatchesRegularExpression('/href="[^"]*\/tanzen\/' . $slug . '"[^>]*>\s*<img[^>]*>\s*<span[^>]*>' . $stil . '<\/span>/', $html);
        }
        // Button „Anmeldung“ ist vorübergehend ausgeblendet (Wunsch Katy, 05.12.2026)
        $this->assertDoesNotMatchRegularExpression('/href="\/mitgliedschaft"[^>]*>\s*Anmeldung →/', $html);
        // Workshops, Events und Tanzreisen sind seit 12/2026 über das Menü erreichbar statt über Karten im Hero
        $this->assertStringContainsString('href="' . url('/workshop') . '"', $html);
        $this->assertStringContainsString('href="' . url('/events') . '"', $html);
        $this->assertStringContainsString('href="https://salsatanzreise.de"', $html);
        $this->assertStringContainsString('images/header.png', $html);
        $this->assertStringNotContainsString('hero.webp', $html);
        $this->assertStringContainsString('id="next-section"', $html, 'Inhalte unter dem Hero bleiben erhalten');
    }

    public function test_hero_photo_is_used_automatically_when_file_exists(): void
    {
        // 1x1-WebP als Platzhalter für den Test
        file_put_contents($this->heroPath, base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA='));

        $image = HomeFrontPage::findHeroImage();
        $this->assertNotNull($image);
        $this->assertSame(1, $image['width']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<img src="[^"]*images\/hero\.webp\?v=\d+" srcset="[^"]+"/', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringNotContainsString('loading="lazy"', substr($html, 0, strpos($html, 'id="next-section"')));
        $this->assertStringNotContainsString('images/header.png', $html);
    }
}
