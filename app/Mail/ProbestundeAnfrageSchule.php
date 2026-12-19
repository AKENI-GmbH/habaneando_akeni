<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Anfrage für einen flexiblen Probestunden-Termin. */
class ProbestundeAnfrageSchule extends Mailable
{
    /** @param array{name:string, telefon:string, email:?string, tanzstil:string, personen:string, termin:?string, nachricht:?string} $anfrage */
    public function __construct(public array $anfrage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Probestunden-Anfrage: ' . $this->anfrage['name'] . ' (' . $this->anfrage['tanzstil'] . ')',
            replyTo: $this->anfrage['email'] ? [new Address($this->anfrage['email'], $this->anfrage['name'])] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.probestunde-anfrage-schule');
    }
}
