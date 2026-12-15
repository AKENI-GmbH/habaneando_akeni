<?php

namespace App\Livewire\Frontend\Abo;

use App\Mail\Abo\WiderrufKunde;
use App\Mail\Abo\WiderrufSchule;
use App\Models\Membership;
use App\Services\Abo\AboTermine;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * „Vertrag widerrufen“ (§ 356a BGB): Footer-Button → Formular → „Widerruf bestätigen“ → Eingangsbestätigung per Mail.
 * Ändert nichts in Stripe (Identität nicht geprüft) – die Schule bearbeitet den Widerruf.
 */
class AboWiderrufsformular extends Component
{
    public string $name = '';

    public string $email = '';

    public string $vertrag = '';

    public ?string $eingang = null;

    public function mount(): void
    {
        abort_unless(config('abo.enabled'), 404);

        if ($kunde = auth()->guard('customer')->user()) {
            $this->name = trim($kunde->full_name);
            $this->email = (string) $kunde->email;

            $m = Membership::laufend()->where('customer_id', $kunde->id)->latest('id')->first();
            if ($m && AboTermine::kannWiderrufen($m)) {
                $this->vertrag = "Club-Mitgliedschaft {$m->nummer}";
            }
        }
    }

    public function absenden(): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'vertrag' => 'required|string|max:200',
        ], [
            'name.required' => 'Bitte gib deinen Namen ein.',
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'vertrag.required' => 'Bitte gib an, welchen Vertrag du widerrufen möchtest.',
        ]);

        $schluessel = 'abo-widerruf:' . request()->ip();
        if (RateLimiter::tooManyAttempts($schluessel, 5)) {
            $this->addError('formular', 'Zu viele Versuche. Bitte warte ein paar Minuten oder schreib uns an info@habaneando.com.');
            return;
        }
        RateLimiter::hit($schluessel, 600);

        $widerruf = [
            'name' => trim($this->name),
            'email' => trim($this->email),
            'vertrag' => trim($this->vertrag),
            'eingang' => now(AboTermine::zone())->format('d.m.Y, H:i') . ' Uhr',
        ];

        try {
            // Erst die Schule: Der Widerruf darf nicht verloren gehen, auch wenn die Kundenadresse nicht funktioniert.
            Mail::to((string) config('abo.notify_email'))->send(new WiderrufSchule($widerruf));
            Mail::to($widerruf['email'])->send(new WiderrufKunde($widerruf));
        } catch (\Throwable $e) {
            Log::error('Abo: Widerrufsformular – Mail fehlgeschlagen', ['fehler' => class_basename($e)]);
            $this->addError('formular', 'Dein Widerruf konnte gerade nicht gesendet werden. Bitte schreib uns an info@habaneando.com.');
            return;
        }

        $this->eingang = $widerruf['eingang'];
    }

    public function render()
    {
        return view('livewire.frontend.abo.abo-widerrufsformular')->title('Vertrag widerrufen');
    }
}
