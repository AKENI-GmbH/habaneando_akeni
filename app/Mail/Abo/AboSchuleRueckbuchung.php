<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Kunde hat eine Abbuchung zurückgebucht (Stripe-Dispute). */
class AboSchuleRueckbuchung extends Mailable
{
    public function __construct(public Membership $m, public string $betrag)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Rückbuchung: ' . $this->m->kontakt_name . ' (' . $this->m->nummer . ')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-rueckbuchung');
    }
}
