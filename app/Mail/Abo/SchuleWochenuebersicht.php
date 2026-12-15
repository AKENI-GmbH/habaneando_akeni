<?php

namespace App\Mail\Abo;

use App\Models\Course;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An die Schule, montags: Kurse, die in den nächsten 14 Tagen enden (R-32). */
class SchuleWochenuebersicht extends Mailable
{
    public function __construct(/** @var array<int, array{kurs: Course, mitglieder: array<int, array{m: \App\Models\Membership, folgekurs: ?Course}>}> */ public array $kurse)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Wochenübersicht: Kurse, die bald enden');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.schule-wochenuebersicht');
    }
}
