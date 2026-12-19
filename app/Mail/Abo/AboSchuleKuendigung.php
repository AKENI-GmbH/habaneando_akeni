<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule nach einer Kündigung im Konto. */
class AboSchuleKuendigung extends Mailable
{
    public function __construct(public Membership $m)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kündigung: ' . $this->m->kontakt_name . ' (' . $this->m->nummer . ')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-kuendigung');
    }
}
