<?php

namespace App\Livewire\Frontend\Auth;

use Illuminate\Support\Facades\Auth;
use App\Traits\Formularschutz;
use Livewire\Component;

class CustomerLogin extends Component
{
    use Formularschutz;

    public $email;
    public $password;

    /** „Angemeldet bleiben“ */
    public bool $merken = false;

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.*' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'password.required' => 'Bitte gib dein Passwort ein.',
        ]);

        if ($fehler = $this->formularFehler('login', 20)) {
            session()->flash('error', $fehler);
            return;
        }

        if (!Auth::guard('customer')->attempt(['email' => $this->email, 'password' => $this->password], $this->merken)) {
            // Bewusst eine Meldung für beides, damit niemand herausfindet, welche Adressen ein Konto haben
            session()->flash('error', 'E-Mail-Adresse oder Passwort stimmt nicht.');
            return;
        }

        return redirect()->intended(route('frontend.konto'));
    }


    public function render()
    {
        return view('livewire.frontend.auth.customer-login')
            ->layout('components.layouts.auth');
    }
}
