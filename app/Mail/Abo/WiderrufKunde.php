<?php

namespace App\Mail\Abo;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Eingangsbestätigung des Widerrufs an den Kunden (§ 356a BGB, dauerhafter Datenträger). */
class WiderrufKunde extends Mailable
{
    public function __construct(public array $widerruf)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Eingangsbestätigung deines Widerrufs');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.widerruf-kunde');
    }
}
