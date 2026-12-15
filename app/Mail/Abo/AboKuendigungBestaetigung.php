<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An den Kunden nach „Abo kündigen“ im Konto. */
class AboKuendigungBestaetigung extends Mailable
{
    public function __construct(public Membership $m)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deine Kündigung ist eingegangen – Club-Mitgliedschaft ' . $this->m->nummer);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.kuendigung');
    }
}
