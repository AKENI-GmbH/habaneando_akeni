<?php

namespace App\Livewire\Frontend\Abo;

use App\Mail\Abo\KuendigungsanfrageKunde;
use App\Mail\Abo\KuendigungsanfrageSchule;
use App\Services\Abo\AboTermine;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * „Verträge hier kündigen“ ohne Login (§ 312k BGB), docs/01-abo.md 1.5.
 *
 * Schickt eine Eingangsbestätigung an die angegebene Adresse und eine Info an die Schule.
 * Kündigt NICHT automatisch in Stripe – die Identität ist nicht geprüft; die Schule bearbeitet es.
 */
class AboKuendigungsformular extends Component
{
    public string $name = '';

    public string $email = '';

    public string $nummer = '';

    public string $nachricht = '';

    /** ordentlich | ausserordentlich */
    public string $art = 'ordentlich';

    public string $grund = '';

    /** Gewünschtes Ende (JJJJ-MM-TT), leer = nächstmöglicher Zeitpunkt. */
    public string $wunschdatum = '';

    public ?string $eingang = null;

    public function mount(): void
    {
        abort_unless(config('abo.enabled'), 404);

        if ($kunde = auth()->guard('customer')->user()) {
            $this->name = trim($kunde->full_name);
            $this->email = (string) $kunde->email;
        }
    }

    public function absenden(): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'nummer' => 'nullable|string|max:20',
            'nachricht' => 'nullable|string|max:1000',
            'art' => 'required|in:ordentlich,ausserordentlich',
            'grund' => 'nullable|required_if:art,ausserordentlich|string|max:1000',
            'wunschdatum' => 'nullable|date_format:Y-m-d|after_or_equal:today',
        ], [
            'name.required' => 'Bitte gib deinen Namen ein.',
            'grund.required_if' => 'Bitte nenne den Grund für deine außerordentliche Kündigung.',
            'wunschdatum.*' => 'Bitte wähle ein gültiges Datum ab heute oder lass das Feld leer.',
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
        ]);

        $schluessel = 'abo-kuendigung:' . request()->ip();
        if (RateLimiter::tooManyAttempts($schluessel, 5)) {
            $this->addError('formular', 'Zu viele Versuche. Bitte warte ein paar Minuten oder schreib uns an info@habaneando.com.');
            return;
        }
        RateLimiter::hit($schluessel, 600);

        $anfrage = [
            'name' => trim($this->name),
            'email' => trim($this->email),
            'nummer' => trim($this->nummer) ?: null,
            'nachricht' => trim($this->nachricht) ?: null,
            'art' => $this->art === 'ausserordentlich' ? 'außerordentliche Kündigung' : 'ordentliche Kündigung',
            'grund' => $this->art === 'ausserordentlich' ? trim($this->grund) : null,
            'zum' => $this->wunschdatum ? \Carbon\Carbon::parse($this->wunschdatum)->format('d.m.Y') : 'nächstmöglicher Zeitpunkt',
            'eingang' => now(AboTermine::zone())->format('d.m.Y, H:i') . ' Uhr',
        ];

        try {
            Mail::to($anfrage['email'])->send(new KuendigungsanfrageKunde($anfrage));
            Mail::to((string) config('abo.notify_email'))->send(new KuendigungsanfrageSchule($anfrage));
        } catch (\Throwable $e) {
            Log::error('Abo: Kündigungsformular – Mail fehlgeschlagen', ['fehler' => class_basename($e)]);
            $this->addError('formular', 'Deine Kündigung konnte gerade nicht gesendet werden. Bitte schreib uns an info@habaneando.com.');
            return;
        }

        $this->eingang = $anfrage['eingang'];
    }

    public function render()
    {
        return view('livewire.frontend.abo.abo-kuendigungsformular')->title('Verträge hier kündigen');
    }
}
