<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bestätigung an den Kunden: Wir haben deine Anfrage für eine Probestunde bekommen. */
class ProbestundeAnfrageKunde extends Mailable
{
    /** @param array{name:string, telefon:string, email:?string, tanzstil:string, personen:string, termin:?string, nachricht:?string} $anfrage */
    public function __construct(public array $anfrage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Deine Anfrage für eine Probestunde',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.probestunde-anfrage-kunde');
    }
}
