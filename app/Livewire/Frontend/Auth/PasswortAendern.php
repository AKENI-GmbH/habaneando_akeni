<?php

namespace App\Livewire\Frontend\Auth;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/** „Passwort ändern“ im Kundenkonto. Ändert nur das eigene Passwort und verlangt immer das aktuelle. */
class PasswortAendern extends Component
{
    public string $aktuell = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $gespeichert = false;

    public function speichern(): void
    {
        $this->gespeichert = false;

        $this->validate(['aktuell' => 'required', 'password' => 'required|min:8|confirmed'], [
            'aktuell.required' => 'Bitte gib dein aktuelles Passwort ein.',
            'password.required' => 'Bitte gib ein neues Passwort ein.',
            'password.min' => 'Das Passwort ist zu kurz. Es muss mindestens 8 Zeichen lang sein.',
            'password.confirmed' => 'Die beiden neuen Passwörter stimmen nicht überein.',
        ]);

        $kunde = auth()->guard('customer')->user();
        abort_unless($kunde, 403);

        $schluessel = "konto-passwort:{$kunde->id}";
        if (RateLimiter::tooManyAttempts($schluessel, 5)) {
            $this->addError('aktuell', 'Zu viele Versuche. Bitte warte ein paar Minuten.');
            return;
        }

        if (!Hash::check($this->aktuell, $kunde->password)) {
            RateLimiter::hit($schluessel, 600);
            $this->addError('aktuell', 'Dein aktuelles Passwort stimmt nicht.');
            return;
        }

        RateLimiter::clear($schluessel);
        // Neues Token: „Eingeloggt bleiben“ auf anderen Geräten gilt danach nicht mehr.
        $kunde->forceFill(['password' => Hash::make($this->password)])->setRememberToken(Str::random(60));
        $kunde->save();

        $this->reset('aktuell', 'password', 'password_confirmation');
        $this->gespeichert = true;
    }

    public function render()
    {
        return view('livewire.frontend.auth.passwort-aendern');
    }
}
