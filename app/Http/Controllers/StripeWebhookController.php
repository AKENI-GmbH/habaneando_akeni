<?php

namespace App\Http\Controllers;

use App\Models\StripeWebhookEvent;
use App\Services\Abo\Mitgliedschaften;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

/**
 * POST /stripe/webhook – Stripe-Ereignisse fürs Abomodell (docs/01-abo.md 1.3).
 *
 * - Signatur wird immer geprüft (ABO_STRIPE_WEBHOOK_SECRET), sonst 400.
 * - Idempotent: jede Event-ID wird in stripe_webhook_events gespeichert; doppelte Events → 200, nichts passiert.
 * - Verarbeitung + Event-ID in einer Transaktion: schlägt etwas fehl, antwortet der Endpunkt 500 und Stripe
 *   versucht es später erneut.
 * - Unbekannte Events → 200. Logs ohne personenbezogene Daten.
 */
class StripeWebhookController extends Controller
{
    public const EVENTS = [
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
        'checkout.session.async_payment_failed',
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'invoice.paid',
        'invoice.payment_failed',
        'charge.dispute.created',
    ];

    public function __invoke(Request $request, Mitgliedschaften $mitgliedschaften): Response
    {
        $secret = (string) config('abo.stripe.webhook_secret');

        if ($secret === '') {
            Log::error('Stripe-Webhook: ABO_STRIPE_WEBHOOK_SECRET ist nicht gesetzt');
            return response('Webhook nicht eingerichtet', 503);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            Log::warning('Stripe-Webhook: ungültige Signatur oder ungültiger Inhalt');
            return response('Ungültige Signatur', 400);
        }

        if (!in_array($event->type, self::EVENTS, true)) {
            return response('Ignoriert', 200);
        }

        try {
            DB::transaction(function () use ($event, $mitgliedschaften) {
                StripeWebhookEvent::create([
                    'stripe_event_id' => $event->id,
                    'type' => $event->type,
                    'processed_at' => now(),
                ]);

                $objekt = $event->data->object;

                match (true) {
                    str_starts_with($event->type, 'checkout.session.') => $mitgliedschaften->checkoutEreignis($objekt, $event->type),
                    str_starts_with($event->type, 'customer.subscription.') => $mitgliedschaften->subscriptionEreignis($objekt),
                    $event->type === 'charge.dispute.created' => $mitgliedschaften->rueckbuchungsEreignis($objekt),
                    str_starts_with($event->type, 'invoice.') => $mitgliedschaften->rechnungsEreignis($objekt, $event->type),
                };
            });
        } catch (\Throwable $e) {
            // Doppelt zugestelltes Event (Unique-Index auf stripe_event_id) → nichts tun.
            if ($e instanceof UniqueConstraintViolationException && StripeWebhookEvent::where('stripe_event_id', $event->id)->exists()) {
                return response('Bereits verarbeitet', 200);
            }

            Log::error('Stripe-Webhook: Verarbeitung fehlgeschlagen', [
                'event_id' => $event->id,
                'type' => $event->type,
                // Bei Datenbankfehlern keine Meldung loggen (enthält ggf. Werte wie E-Mail-Adressen)
                'fehler' => class_basename($e) . ': ' . ($e instanceof \Illuminate\Database\QueryException ? 'SQLSTATE ' . $e->getCode() : $e->getMessage()),
            ]);

            return response('Fehler bei der Verarbeitung', 500);
        }

        return response('OK', 200);
    }
}
