<?php

namespace App\Mail\Abo;

use App\Models\Membership;
use App\Services\Abo\AboTermine;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An den Kunden, wenn die Schule in Stripe gekündigt bzw. das Enddatum geändert hat oder Stripe das Abo nach einer Fehlzahlung beendet. */
class AboBeendetDurchSchule extends Mailable
{
    public function __construct(public Membership $m, public bool $wegenZahlung = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deine Club-Mitgliedschaft ' . $this->m->nummer . ' endet am ' . AboTermine::datum($this->m->ends_at));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.beendet-durch-schule');
    }
}
