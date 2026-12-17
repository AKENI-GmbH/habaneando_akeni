<?php

namespace App\Livewire\Frontend;

use App\Mail\KontaktNachrichtSchule;
use App\Models\ContactMessage;
use App\Traits\Formularschutz;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class ContactForm extends Component
{
    use Formularschutz;

    public bool $sent = false;

    public $name = '';

    public $email = '';

    public $subject = '';

    public $message = '';

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'subject' => 'required|string|max:190',
            'message' => 'required|string|max:5000',
        ], [
            'required' => 'Bitte fülle dieses Feld aus.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            'max' => 'Bitte höchstens :max Zeichen.',
        ]);

        if ($fehler = $this->formularFehler('kontakt', 5)) {
            $this->addError('formular', $fehler);
            return;
        }

        $nachricht = $this->only(['name', 'email', 'subject', 'message']);
        ContactMessage::create($nachricht);

        // Die Nachricht ist gespeichert. Eine Mail, die nicht rausgeht, darf den Kunden nicht zum zweiten Absenden bringen.
        try {
            Mail::to((string) config('abo.notify_email'))->send(new KontaktNachrichtSchule($nachricht));
        } catch (\Throwable $e) {
            Log::error('Kontaktformular: Mail an die Schule fehlgeschlagen', ['fehler' => class_basename($e)]);
        }

        $this->sent = true;
    }
}
