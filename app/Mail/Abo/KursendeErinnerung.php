<?php

namespace App\Mail\Abo;

use App\Models\Course;
use App\Models\Membership;
use App\Services\Abo\AboTermine;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** An das Mitglied: 14 bzw. 3 Tage vor Kursende (R-32). */
class KursendeErinnerung extends Mailable
{
    public function __construct(public Membership $m, public Course $kurs, public ?Course $folgekurs, public Collection $vorschlaege, public bool $letzte = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->letzte ? 'Erinnerung: ' : '') . 'Dein Kurs ' . $this->kurs->name . ' endet am ' . AboTermine::datum(Carbon::parse($this->kurs->end_date)));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.abo.kursende-erinnerung');
    }
}
