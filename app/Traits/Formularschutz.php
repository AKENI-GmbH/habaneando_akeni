<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Spam-Schutz für Livewire-Formulare: Fangfeld, Begrenzung der Versuche und reCAPTCHA v3 (nur mit Keys und Zustimmung).
 * Im View gehört <x-formularschutz /> dazu. Nicht für Kündigung und Widerruf: Die dürfen nie an einer Bot-Prüfung scheitern.
 */
trait Formularschutz
{
    /** Fangfeld: für Menschen unsichtbar. Bots füllen es aus. */
    public string $webseite = '';

    /** Fehlertext für den Kunden oder null, wenn alles in Ordnung ist. */
    protected function formularFehler(string $formular, int $versuche = 10): ?string
    {
        $kontakt = 'Bitte versuche es noch einmal oder schreib uns an info@habaneando.com.';

        if ($this->webseite !== '') {
            return 'Das Formular konnte nicht gesendet werden. ' . $kontakt;
        }

        $schluessel = "formular:{$formular}:" . request()->ip();
        if (RateLimiter::tooManyAttempts($schluessel, $versuche)) {
            return 'Zu viele Versuche. Bitte warte ein paar Minuten oder schreib uns an info@habaneando.com.';
        }
        RateLimiter::hit($schluessel, 600);

        return $this->recaptchaOk() ? null : 'Die Sicherheitsprüfung hat nicht geklappt. ' . $kontakt;
    }

    private function recaptchaOk(): bool
    {
        $token = (string) request()->header('X-Recaptcha-Token');

        // Kein Token = keine Keys, keine Zustimmung oder Google blockiert. Buchen muss trotzdem gehen.
        if (!config('services.recaptcha.secret') || $token === '') {
            return true;
        }

        $this->dispatch('recaptcha-neu'); // jedes Token gilt nur einmal

        try {
            $antwort = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret'),
                'response' => $token,
            ])->throw()->json();
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA nicht erreichbar, Formular wird durchgelassen', ['fehler' => class_basename($e)]);
            return true;
        }

        if (!($antwort['success'] ?? false)) {
            $codes = $antwort['error-codes'] ?? [];
            // Falscher Schlüssel ist unser Fehler, nicht der des Kunden
            if (array_intersect($codes, ['missing-input-secret', 'invalid-input-secret', 'bad-request'])) {
                Log::error('reCAPTCHA: Schlüssel prüfen (RECAPTCHA_SECRET_KEY)', ['codes' => $codes]);
                return true;
            }

            return false;
        }

        return ($antwort['score'] ?? 0) >= config('services.recaptcha.schwelle');
    }
}
