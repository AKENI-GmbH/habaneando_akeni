<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An den Kunden, falls die Bestätigung (Webhook) nicht sofort kommt. Bestätigt noch nichts. */
class AboAnmeldungEingegangen extends Mailable
{
    public function __construct(public Membership $m)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deine Anmeldung ist eingegangen – Club-Mitgliedschaft ' . $this->m->nummer);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.eingegangen');
    }
}
