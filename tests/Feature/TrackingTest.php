<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private function renderAppLayout(): string
    {
        return $this->blade('<x-layouts.app><p>Inhalt</p></x-layouts.app>')->__toString();
    }

    public function test_consent_default_and_gtm_come_before_cookiebot_and_everything_else(): void
    {
        $html = $this->renderAppLayout();

        $consent = strpos($html, "gtag('consent', 'default'");
        $gtm = strpos($html, 'googletagmanager.com/gtm.js');
        $cookiebot = strpos($html, 'consent.cookiebot.com/uc.js');
        $legacyGtag = strpos($html, 'gtag/js?id=AW-18587260157');

        $this->assertNotFalse($consent);
        $this->assertNotFalse($gtm);
        $this->assertStringContainsString("'dataLayer',\"GTM-TBVND5MR\"", $html);
        $this->assertLessThan($gtm, $consent);
        $this->assertLessThan($cookiebot, $gtm);
        $this->assertLessThan($legacyGtag, $cookiebot);
        $this->assertSame(1, substr_count($html, 'consent.cookiebot.com/uc.js'), 'Cookiebot darf nur einmal eingebunden sein');
    }

    public function test_gtm_noscript_directly_after_body(): void
    {
        $html = $this->renderAppLayout();

        $this->assertMatchesRegularExpression(
            '/<body>\s*(<!--[^>]*-->\s*)?<noscript><iframe src="https:\/\/www\.googletagmanager\.com\/ns\.html\?id=GTM-TBVND5MR"/',
            $html
        );
    }

    public function test_meta_pixel_waits_for_marketing_consent(): void
    {
        $html = $this->renderAppLayout();

        $this->assertMatchesRegularExpression(
            '/<script type="text\/plain" data-cookieconsent="marketing">\s*!function\(f,b,e,v,n,t,s\)/',
            $html
        );
    }

    public function test_legacy_gtag_can_be_switched_off(): void
    {
        config(['services.tracking.legacy_gtag' => false]);

        $html = $this->renderAppLayout();

        $this->assertStringNotContainsString('gtag/js?id=AW-18587260157', $html);
        $this->assertStringContainsString('googletagmanager.com/gtm.js', $html);
    }

    public function test_gtm_can_be_switched_off(): void
    {
        config(['services.tracking.gtm_id' => null]);

        $html = $this->renderAppLayout();

        $this->assertStringNotContainsString('gtm.js', $html);
        $this->assertStringNotContainsString('ns.html', $html);
        $this->assertStringContainsString("gtag('consent', 'default'", $html);
    }

    public function test_auth_layout_has_tracking_head(): void
    {
        $html = $this->get(route('frontend.login'))->assertOk()->getContent();

        $this->assertLessThan(
            strpos($html, 'googletagmanager.com/gtm.js'),
            strpos($html, "gtag('consent', 'default'")
        );
    }

    public function test_success_page_pushes_datalayer_event_and_legacy_conversion(): void
    {
        $html = view('livewire.frontend.checkout.checkout-success', [
            'trackingEvent' => [
                'event' => 'probestunde_anmeldung',
                'transaction_id' => 'cs_test_123',
                'value' => 15.0,
                'currency' => 'EUR',
            ],
            'adsConversion' => ['value' => 15.0, 'transaction_id' => 'cs_test_123'],
        ])->render();

        $this->assertStringContainsString('"event":"probestunde_anmeldung"', $html);
        $this->assertStringContainsString('"transaction_id":"cs_test_123"', $html);
        $this->assertSame(1, substr_count($html, 'dataLayer.push('));
        $this->assertStringContainsString('AW-18587260157/e9iyCMHqqb0dEP2pjJ9F', $html);
    }

    public function test_success_page_reload_pushes_nothing(): void
    {
        $html = view('livewire.frontend.checkout.checkout-success', [
            'trackingEvent' => null,
            'adsConversion' => null,
        ])->render();

        $this->assertStringNotContainsString('dataLayer.push(', $html);
        $this->assertStringNotContainsString("gtag('event'", $html);
    }

    public function test_success_page_legacy_conversion_follows_switch(): void
    {
        config(['services.tracking.legacy_gtag' => false]);

        $html = view('livewire.frontend.checkout.checkout-success', [
            'trackingEvent' => ['event' => 'probestunde_anmeldung', 'transaction_id' => 'cs_test_123'],
            'adsConversion' => ['value' => 15.0, 'transaction_id' => 'cs_test_123'],
        ])->render();

        $this->assertStringContainsString('"event":"probestunde_anmeldung"', $html);
        $this->assertStringNotContainsString('AW-18587260157/e9iyCMHqqb0dEP2pjJ9F', $html);
    }

    public function test_whatsapp_links_are_marked_for_gtm(): void
    {
        $html = $this->blade('<x-contact />')->__toString();

        $this->assertMatchesRegularExpression('/<a data-track="whatsapp" href="https:\/\/wa\.me\//', $html);
    }
}
