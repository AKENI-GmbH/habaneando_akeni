<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Nachricht über das Kontaktformular. */
class KontaktNachrichtSchule extends Mailable
{
    /** @param array{name:string, email:string, subject:string, message:string} $nachricht */
    public function __construct(public array $nachricht)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kontaktformular: ' . $this->nachricht['subject'],
            replyTo: [new Address($this->nachricht['email'], $this->nachricht['name'])],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.kontakt-nachricht-schule');
    }
}
