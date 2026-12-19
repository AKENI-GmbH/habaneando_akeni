<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Testphase des Abomodells (ABO_TESTPHASE=true): Browser-Login und noindex für die Abo-Seiten.
 *
 * - Benutzername beliebig, Passwort aus ABO_TEST_PASSWORD. Ohne gesetztes Passwort bleibt alles gesperrt.
 * - Nach 10 falschen Passwörtern pro IP 10 Minuten Pause (429).
 * - Der Stripe-Webhook hängt NICHT hinter dieser Sperre (Schutz dort über die Signatur).
 */
class AboTestphase
{
    private const VERSUCHE = 10;

    private const SPERRE_SEKUNDEN = 600;

    public function handle(Request $request, Closure $next): Response
    {
        if (!config('abo.testphase')) {
            return $next($request);
        }

        $response = $this->pruefePasswort($request) ?? $this->mitNoindexMeta($next($request));
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /** null = Passwort stimmt, sonst die Antwort für den Browser. */
    private function pruefePasswort(Request $request): ?Response
    {
        $soll = (string) config('abo.test_passwort');
        $eingabe = $request->getPassword();

        if ($soll === '') {
            Log::error('Abo: ABO_TESTPHASE ist an, aber ABO_TEST_PASSWORD fehlt – Abo-Seiten bleiben gesperrt.');
            return $this->nachPasswortFragen();
        }

        // Erster Aufruf ohne Zugangsdaten: Browser zeigt das Login-Fenster, zählt nicht als Fehlversuch.
        if ($eingabe === null || $eingabe === '') {
            return $this->nachPasswortFragen();
        }

        $schluessel = 'abo-testphase:' . $request->ip();

        if (RateLimiter::tooManyAttempts($schluessel, self::VERSUCHE)) {
            return response('Zu viele Versuche. Bitte warte ein paar Minuten.', 429, ['Retry-After' => RateLimiter::availableIn($schluessel)]);
        }

        if (!hash_equals($soll, $eingabe)) {
            RateLimiter::hit($schluessel, self::SPERRE_SEKUNDEN);
            return $this->nachPasswortFragen();
        }

        return null;
    }

    private function nachPasswortFragen(): Response
    {
        return response('Diese Seite ist noch in der Testphase. Bitte melde dich mit dem Test-Passwort an.', 401, [
            'WWW-Authenticate' => 'Basic realm="Habaneando Testphase", charset="UTF-8"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Meta-Tag hier statt im gemeinsamen Layout, damit andere Seiten sicher unberührt bleiben. */
    private function mitNoindexMeta(Response $response): Response
    {
        $html = $response->getContent();

        if (is_string($html) && ($pos = stripos($html, '</head>')) !== false) {
            $response->setContent(substr_replace($html, "<meta name=\"robots\" content=\"noindex, nofollow\">\n", $pos, 0));
        }

        return $response;
    }
}
