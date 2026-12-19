<?php

namespace App\Mail\Abo;

use App\Models\Course;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule: Mitglieder, die seit mindestens 7 Tagen keinen Kurs mehr haben (R-32). */
class SchuleOhneKurs extends Mailable
{
    public function __construct(/** @var array<int, array{m: \App\Models\Membership, letzter: Course}> */ public array $mitglieder)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Club-Mitglieder ohne aktiven Kurs');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-ohne-kurs');
    }
}
