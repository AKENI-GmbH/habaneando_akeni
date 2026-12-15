<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An den Kunden nach bestätigtem Abschluss (R-31). Optional mit Link „Passwort festlegen“ für neu angelegte Konten. */
class AboBestaetigung extends Mailable
{
    public function __construct(public Membership $m, public ?string $passwortLink = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Willkommen im Habaneando Club – deine Club-Mitgliedschaft ' . $this->m->nummer);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.bestaetigung');
    }
}
