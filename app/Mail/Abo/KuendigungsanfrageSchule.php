<?php

namespace App\Mail\Abo;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Kündigung über das Formular ohne Login – bitte bearbeiten (wird nicht automatisch in Stripe gekündigt). */
class KuendigungsanfrageSchule extends Mailable
{
    /** @param array{name:string, email:string, nummer:?string, nachricht:?string, eingang:string} $anfrage */
    public function __construct(public array $anfrage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kündigung über Website eingegangen: ' . $this->anfrage['name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.kuendigungsanfrage-schule');
    }
}
