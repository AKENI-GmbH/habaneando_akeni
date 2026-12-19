<?php

namespace App\Livewire\Customer;

use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Component;

class ResetPassword extends Component
{
    public $email;
    public $password;
    public $password_confirmation;
    public $token;

    /** E-Mail-Adresse stammt aus dem Link (Anzeige: Feld ist vorausgefüllt und gesperrt). */
    public bool $ausLink = false;

    public function mount(string $token): void
    {
        $this->token = $token;

        // Adresse nur zeigen, wenn der Link zu diesem Konto passt und noch gültig ist. Sonst könnte man durch
        // Ausprobieren der Nummern die E-Mail-Adressen aller Kunden abfragen.
        $konto = request()->query('konto');
        $kunde = is_string($konto) && ctype_digit($konto) ? Customer::find((int) $konto) : null;

        if ($kunde && Password::broker('customers')->tokenExists($kunde, $token)) {
            $this->email = $kunde->email;
            $this->ausLink = true;
        }
    }

    protected function messages(): array
    {
        return [
            'email.*' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'password.required' => 'Bitte gib ein neues Passwort ein.',
            'password.min' => 'Das Passwort ist zu kurz. Es muss mindestens 8 Zeichen lang sein.',
            'password.confirmed' => 'Die beiden Passwörter stimmen nicht überein.',
        ];
    }

    /** Hinweis schon beim Verlassen des Feldes, nicht erst beim Absenden. */
    public function updated(string $feld): void
    {
        if (!in_array($feld, ['password', 'password_confirmation'], true)) {
            return;
        }

        // Ob beide übereinstimmen, erst prüfen, wenn die Wiederholung ausgefüllt ist.
        $this->validateOnly('password', ['password' => 'required|min:8' . ($this->password_confirmation ? '|confirmed' : '')]);
    }

    public function resetPassword()
    {
        $this->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::broker('customers')->reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($customer, string $password) {
                $customer->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $customer->save();

                event(new PasswordReset($customer));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            // Evtl. ist noch ein anderes Konto eingeloggt; weiter geht es mit dem Login für dieses Konto.
            Auth::guard('customer')->logout();
            session()->flash('success', 'Dein Passwort ist gespeichert. Du kannst dich jetzt einloggen.');
            return redirect()->route('frontend.login');
        } else {
            // Bewusst dieselbe Meldung für „Adresse unbekannt“ und „Link ungültig“
            $this->addError('email', 'Der Link ist abgelaufen oder gehört nicht zu dieser E-Mail-Adresse. Fordere über „Passwort vergessen?“ einen neuen an.');
        }
    }

    public function render()
    {
        return view('livewire.customer.reset-password');
    }
}
