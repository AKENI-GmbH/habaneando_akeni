<?php

namespace App\Mail\Abo;

use App\Models\Course;
use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An das Mitglied: nächster Kurs gewählt, getauscht oder von der Schule zugeordnet. */
class KursGewaehlt extends Mailable
{
    public function __construct(public Membership $m, public Course $kurs, public ?Course $alt = null, public bool $durchSchule = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dein neuer Kurs: ' . $this->kurs->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.kurs-gewaehlt');
    }
}
