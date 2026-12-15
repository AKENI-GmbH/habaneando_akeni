<?php

namespace App\Models;

use App\Services\Abo\AboKonfiguration;
use App\Services\Abo\AboTarif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Club-Mitgliedschaft im neuen Abomodell (Stripe-Abo). Nicht verwechseln mit ClubMember (alt).
 *
 * Status (ABOMODELL.md, Abschnitt 7):
 *  pending   – Anmeldung abgeschickt, Stripe-Bestätigung (Webhook) steht noch aus
 *  scheduled – bestätigt, Start liegt in der Zukunft, noch keine Abbuchung
 *  active    – läuft, innerhalb der Mindestlaufzeit
 *  rolling   – Mindestlaufzeit vorbei, verlängert sich monatlich
 *  cancelled – gekündigt, läuft bis ends_at
 *  ended     – beendet
 *  past_due  – Abbuchung fehlgeschlagen
 */
class Membership extends Model
{
    public const PENDING = 'pending';
    public const SCHEDULED = 'scheduled';
    public const ACTIVE = 'active';
    public const ROLLING = 'rolling';
    public const CANCELLED = 'cancelled';
    public const ENDED = 'ended';
    public const PAST_DUE = 'past_due';

    /** Mitgliedschaften, die laufen bzw. laufen werden (max. eine pro Kunde). */
    public const LAUFEND = [self::SCHEDULED, self::ACTIVE, self::ROLLING, self::CANCELLED, self::PAST_DUE];

    public const STATUS_TEXTE = [
        self::PENDING => 'In Bearbeitung',
        self::SCHEDULED => 'Bestätigt – startet bald',
        self::ACTIVE => 'Aktiv',
        self::ROLLING => 'Aktiv (verlängert sich monatlich)',
        self::CANCELLED => 'Gekündigt',
        self::ENDED => 'Beendet',
        self::PAST_DUE => 'Zahlung offen',
    ];

    protected $fillable = [
        'customer_id',
        'laufzeit_monate',
        'umfang',
        'preis_cent',
        'status',
        'start_date',
        'min_term_end',
        'next_billing_at',
        'billing_anchor_at',
        'confirmed_at',
        'cancel_requested_at',
        'ends_at',
        'kontakt_name',
        'kontakt_email',
        'kontakt_telefon',
        'tanzrolle',
        'zahlungsart',
        'sofortbeginn_zugestimmt_at',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_checkout_session_id',
    ];

    protected $casts = [
        'laufzeit_monate' => 'integer',
        'preis_cent' => 'integer',
        'start_date' => 'date',
        'min_term_end' => 'date',
        'next_billing_at' => 'datetime',
        'billing_anchor_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancel_requested_at' => 'datetime',
        'ends_at' => 'date',
        'sofortbeginn_zugestimmt_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function membershipCourses(): HasMany
    {
        return $this->hasMany(MembershipCourse::class);
    }

    /** Aktuell gewählte Kurse (ohne abgewählte). */
    public function kurse(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'membership_courses')
            ->withPivot(['added_at', 'removed_at'])
            ->wherePivotNull('removed_at')
            ->orderBy('start_date');
    }

    public function scopeLaufend(Builder $query): Builder
    {
        return $query->whereIn('status', self::LAUFEND);
    }

    /** Was der Kunde im Konto sieht: laufende zuerst, sonst die zuletzt bestätigte (keine abgebrochenen Anmeldungen). */
    public static function fuerKonto(int $kundenId): ?self
    {
        return self::with(['kurse.location', 'kurse.subcategory.category'])
            ->where('customer_id', $kundenId)
            ->where(fn (Builder $q) => $q->whereIn('status', self::LAUFEND)->orWhereNotNull('confirmed_at'))
            ->orderByRaw("CASE WHEN status IN ('scheduled','active','rolling','cancelled','past_due') THEN 0 ELSE 1 END")
            ->latest('id')
            ->first();
    }

    /** Laufende Mitgliedschaften, die keinen laufenden und keinen kommenden Kurs haben. */
    public function scopeOhneAktivenKurs(Builder $query): Builder
    {
        return $query->laufend()->whereDoesntHave('kurse', fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->whereNull('courses.end_date')->orWhereDate('courses.end_date', '>=', now()->toDateString())));
    }

    public function getStatusTextAttribute(): string
    {
        return self::STATUS_TEXTE[$this->status] ?? $this->status;
    }

    /** "SEPA-Lastschrift" / "Karte" – nur die Art, keine Kontodaten. */
    public function getZahlungsartTextAttribute(): ?string
    {
        return match ($this->zahlungsart) {
            null => null,
            'sepa_debit' => 'SEPA-Lastschrift',
            'card' => 'Karte',
            default => ucfirst($this->zahlungsart),
        };
    }

    public function getTarifTextAttribute(): string
    {
        return AboTarif::text($this->laufzeit_monate, $this->umfang);
    }

    public function getPreisEuroAttribute(): string
    {
        return AboTarif::euro($this->preis_cent);
    }

    /** Mitgliedsnummer für Kunde, Mails und Kündigungsformular. */
    public function getNummerAttribute(): string
    {
        return 'M-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function istLaufend(): bool
    {
        return in_array($this->status, self::LAUFEND, true);
    }

    public function kannGekuendigtWerden(): bool
    {
        return in_array($this->status, [self::SCHEDULED, self::ACTIVE, self::ROLLING, self::PAST_DUE], true)
            && $this->stripe_subscription_id !== null;
    }

    public function stripeDashboardUrl(): ?string
    {
        if (!$this->stripe_subscription_id) {
            return null;
        }

        $test = AboKonfiguration::istTestmodus() ? 'test/' : '';

        return "https://dashboard.stripe.com/{$test}subscriptions/{$this->stripe_subscription_id}";
    }
}
