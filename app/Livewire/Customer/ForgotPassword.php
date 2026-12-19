<?php

namespace App\Livewire\Customer;

use Illuminate\Support\Facades\Password;
use App\Traits\Formularschutz;
use Livewire\Component;

class ForgotPassword extends Component
{
    use Formularschutz;

    public string $email;

    public function sendResetLink()
    {
        $this->validate([
            'email' => 'required|email',
        ], ['email.*' => 'Bitte gib eine gültige E-Mail-Adresse ein.']);

        if ($fehler = $this->formularFehler('passwort-vergessen')) {
            $this->addError('email', $fehler);
            return;
        }

        $status = Password::broker('customers')->sendResetLink(['email' => $this->email]);

        if ($status == Password::RESET_LINK_SENT) {
            session()->flash('status', 'Wir haben dir den Link per E-Mail geschickt. Er ist 60 Minuten gültig.');
        } else {
            $this->addError('email', $status === Password::RESET_THROTTLED
                ? 'Du hast gerade erst einen Link angefordert. Bitte warte eine Minute und versuche es dann noch einmal.'
                : 'Zu dieser E-Mail-Adresse haben wir kein Konto gefunden.');
        }
    }
    public function render()
    {
        return view('livewire.customer.forgot-password')->layout('components.layouts.auth');;
    }
}
