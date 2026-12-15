<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use App\Models\MembershipUpgrade;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An das Mitglied: Upgrade bestätigt (R-28). */
class AboUpgradeBestaetigung extends Mailable
{
    public function __construct(public Membership $m, public MembershipUpgrade $upgrade)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dein Upgrade: ' . $this->m->tarif_text);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.upgrade');
    }
}
