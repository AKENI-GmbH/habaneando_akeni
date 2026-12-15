<?php

namespace App\Mail\Abo;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Widerruf über die Website an die Schule. */
class WiderrufSchule extends Mailable
{
    public function __construct(public array $widerruf)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Widerruf über Website eingegangen: ' . $this->widerruf['name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.widerruf-schule');
    }
}
