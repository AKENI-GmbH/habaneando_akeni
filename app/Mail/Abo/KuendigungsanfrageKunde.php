<?php

namespace App\Mail\Abo;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Eingangsbestätigung an den Kunden (Kündigungsformular ohne Login, § 312k BGB). */
class KuendigungsanfrageKunde extends Mailable
{
    /** @param array{name:string, email:string, nummer:?string, nachricht:?string, eingang:string} $anfrage */
    public function __construct(public array $anfrage)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Eingangsbestätigung deiner Kündigung');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.kuendigungsanfrage-kunde');
    }
}
