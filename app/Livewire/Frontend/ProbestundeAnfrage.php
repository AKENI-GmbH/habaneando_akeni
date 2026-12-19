<?php

namespace App\Livewire\Frontend;

use App\Mail\ProbestundeAnfrageKunde;
use App\Mail\ProbestundeAnfrageSchule;
use App\Models\ContactMessage;
use App\Traits\Formularschutz;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** „Flexiblen Termin anfragen“ auf der Probestunden-Seite. Landet wie das Kontaktformular unter „Messages“ im Admin. */
class ProbestundeAnfrage extends Component
{
    use Formularschutz;

    public string $name = '';

    public string $telefon = '';

    public string $email = '';

    public string $tanzstil = '';

    /** alleine | zuzweit */
    public string $personen = '';

    public string $termin = '';

    public string $nachricht = '';

    public bool $gesendet = false;

    /** @return array<int, string> */
    public static function stile(): array
    {
        return array_column(config('habaneando.probestunde.stile'), 'name');
    }

    public function absenden(): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'telefon' => ['required', 'string', 'max:40', 'regex:/^[0-9 +()\/\-]{5,}$/'],
            'email' => 'nullable|email|max:190',
            'tanzstil' => ['required', Rule::in(self::stile())],
            'personen' => 'required|in:alleine,zuzweit',
            'termin' => 'nullable|string|max:200',
            'nachricht' => 'nullable|string|max:1000',
        ], [
            'name.*' => 'Bitte gib deinen Namen ein.',
            'telefon.*' => 'Bitte gib eine gültige Telefonnummer ein.',
            'email.*' => 'Bitte gib eine gültige E-Mail-Adresse ein oder lass das Feld leer.',
            'tanzstil.*' => 'Bitte wähle einen Tanzstil.',
            'personen.*' => 'Bitte wähle, ob du alleine oder zu zweit kommst.',
            'termin.*' => 'Bitte fasse dich beim Termin etwas kürzer.',
            'nachricht.*' => 'Deine Nachricht darf höchstens 1000 Zeichen haben.',
        ]);

        if ($fehler = $this->formularFehler('probestunde-anfrage', 5)) {
            $this->addError('formular', $fehler);
            return;
        }

        $anfrage = [
            'name' => trim($this->name),
            'telefon' => trim($this->telefon),
            'email' => trim($this->email) ?: null,
            'tanzstil' => $this->tanzstil,
            'personen' => $this->personen === 'alleine' ? 'alleine' : 'zu zweit',
            'termin' => trim($this->termin) ?: null,
            'nachricht' => trim($this->nachricht) ?: null,
        ];

        ContactMessage::create([
            'name' => $anfrage['name'],
            'email' => (string) $anfrage['email'],
            'subject' => 'Probestunden-Anfrage: ' . $anfrage['tanzstil'],
            'message' => implode("\n", array_filter([
                'Telefon: ' . $anfrage['telefon'],
                'Tanzstil: ' . $anfrage['tanzstil'],
                'Kommt: ' . $anfrage['personen'],
                'Bevorzugter Termin: ' . ($anfrage['termin'] ?? '–'),
                $anfrage['nachricht'] ? 'Nachricht: ' . $anfrage['nachricht'] : null,
            ])),
        ]);

        // Die Anfrage ist gespeichert. Eine Mail, die nicht rausgeht, darf den Kunden nicht zum zweiten Absenden bringen.
        $this->mail((string) config('abo.notify_email'), new ProbestundeAnfrageSchule($anfrage));
        if ($anfrage['email']) {
            $this->mail($anfrage['email'], new ProbestundeAnfrageKunde($anfrage));
        }

        $this->gesendet = true;

        // Für den GTM, ohne persönliche Daten
        $this->js('window.dataLayer = window.dataLayer || []; window.dataLayer.push(' . json_encode(['event' => 'probestunde_anfrage', 'tanzstil' => $anfrage['tanzstil']]) . ')');
    }

    private function mail(string $an, \Illuminate\Mail\Mailable $mail): void
    {
        try {
            Mail::to($an)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Probestunden-Anfrage: Mail fehlgeschlagen', ['mail' => class_basename($mail), 'fehler' => class_basename($e)]);
        }
    }

    public function render()
    {
        return view('livewire.frontend.probestunde-anfrage', ['stile' => self::stile()]);
    }
}
