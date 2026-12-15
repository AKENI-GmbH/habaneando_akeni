<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use App\Models\MembershipUpgrade;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Mitglied hat hochgestuft. */
class AboSchuleUpgrade extends Mailable
{
    public function __construct(public Membership $m, public MembershipUpgrade $upgrade)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Upgrade: ' . $this->m->kontakt_name . ' (' . $this->m->nummer . ')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-upgrade');
    }
}
