<?php

namespace App\Mail\Abo;

use App\Models\Course;
use App\Models\Membership;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Mitglied hat einen Kurs gewählt oder getauscht. */
class SchuleKursGewaehlt extends Mailable
{
    public function __construct(public Membership $m, public Course $kurs, public ?Course $alt = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kurswahl: ' . $this->m->kontakt_name . ' → ' . $this->kurs->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-kurs-gewaehlt');
    }
}
