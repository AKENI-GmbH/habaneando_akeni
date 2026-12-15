<?php

namespace App\Services\Abo;

use App\Enum\PaymentMethodEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\SubscriptionTypeEnum;
use App\Models\CourseSubscription;
use App\Models\Membership;
use App\Models\MembershipCourse;
use Carbon\Carbon;

/**
 * Mitglieder in der Teilnehmerliste ihrer Kurse (docs/04-abo-korrekturen.md A6).
 *
 * Pro gewähltem Kurs gibt es eine Zeile in course_subscriptions (Typ „Membership“, 0 €). Dadurch zählen Admin-Kursansicht
 * und Course::is_full die Mitglieder mit, ohne dass der gemeinsame Buchungscode geändert wird.
 */
class Kursplaetze
{
    /** Bei der Bestätigung alle Kurse, beim Kurswechsel nur den neuen. Mehrfach aufrufen ist unschädlich. */
    public function belegen(Membership $m, ?int $nurCourseId = null): void
    {
        $m->membershipCourses()->whereNull('removed_at')->whereNull('course_subscription_id')
            ->when($nurCourseId, fn ($q) => $q->where('course_id', $nurCourseId))->with('course.subcategory.category')->get()
            ->each(function (MembershipCourse $mk) use ($m) {
                // Die Angabe Frau/Mann gilt nur für Paarkurse; Lady Style zählt immer als Frau (Jenny 15.12.2026).
                $rolle = AboKurse::standardRolle($mk->course) ?? $m->tanzrolle;

                $zeile = CourseSubscription::create([
                    'customer_id' => $m->customer_id,
                    'course_id' => $mk->course_id,
                    'student' => false,
                    'numberOfWomen' => $rolle === 'frau' ? 1 : 0,
                    'numberOfMen' => $rolle === 'mann' ? 1 : 0,
                    'clubMember' => true,
                    'subscriptionType' => SubscriptionTypeEnum::MEMBERSHIP->value,
                    'amount' => 0, // Beitrag läuft über das Abo, nicht über den Kurs
                    'method' => PaymentMethodEnum::CLUB->value,
                    'payment_status' => PaymentStatusEnum::ACCEPTED->value,
                ]);

                $mk->update(['course_subscription_id' => $zeile->id]);
            });
    }

    /** Kurs getauscht oder entfernt: vor Kursbeginn wird der Platz frei, danach endet die Teilnahme heute. */
    public function freigeben(MembershipCourse $mk): void
    {
        $zeile = $mk->course_subscription_id ? CourseSubscription::find($mk->course_subscription_id) : null;

        Carbon::parse($mk->course->start_date)->startOfDay()->isAfter(now()->startOfDay())
            ? $zeile?->delete()
            : $zeile?->update(['valid_to' => now()]);
    }

    /**
     * An das Enddatum der Mitgliedschaft anpassen: Kurse, die erst danach beginnen, werden frei (Zeile gelöscht),
     * laufende Kurse gelten bis zum Enddatum. Ohne Enddatum (z. B. Kündigung zurückgenommen) wieder bis Kursende.
     */
    public function anEndeAnpassen(Membership $m): void
    {
        $ende = $m->ends_at ? Carbon::parse($m->ends_at->toDateString())->endOfDay() : null;

        $m->membershipCourses()->whereNull('removed_at')->whereNotNull('course_subscription_id')->with('course')->get()
            ->each(function (MembershipCourse $mk) use ($ende) {
                $zeile = CourseSubscription::find($mk->course_subscription_id);
                if (!$zeile) {
                    return;
                }

                if ($ende && Carbon::parse($mk->course->start_date)->startOfDay()->gt($ende)) {
                    $zeile->delete();
                    return;
                }

                $kursende = $mk->course->end_date ? Carbon::parse($mk->course->end_date) : null;
                $zeile->update(['valid_to' => $ende && (!$kursende || $ende->lt($kursende)) ? $ende : $kursende]);
            });
    }
}
