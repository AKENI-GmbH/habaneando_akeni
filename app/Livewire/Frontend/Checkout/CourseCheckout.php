<?php

namespace App\Livewire\Frontend\Checkout;

use Stripe\Checkout\Session as StripeCheckoutSession;
use App\Mail\PurchaseConfirmationEmail;
use Illuminate\Support\Facades\Mail;
use App\Models\Course;
use App\Models\CourseSubscription;
use App\Enum\SubscriptionTypeEnum;
use App\Enum\PaymentMethodEnum;
use App\Enum\PaymentStatusEnum;
use Livewire\Component;
use Stripe\Stripe;

class CourseCheckout extends Component
{
    public $session_id;

    /**
     * Daten für die alte, direkt eingebaute Google-Ads-Conversion (nur bei Schnupperstunde), sonst null.
     */
    public ?array $adsConversion = null;

    /**
     * dataLayer-Event für GTM (probestunde_anmeldung bzw. kurs_anmeldung), sonst null.
     * Wird nur beim ersten Aufruf nach der Buchung gesetzt, nicht beim Neuladen.
     */
    public ?array $trackingEvent = null;

    public function mount($session_id)
    {
        $this->session_id = $session_id;
        $this->handleSuccessfulPayment();
    }

    private function handleSuccessfulPayment()
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $checkout_session = StripeCheckoutSession::retrieve($this->session_id);
        $customer = auth()->guard('customer')->user();

        $existingSubscription = CourseSubscription::where([
            'transaction_id' => $this->session_id,
        ])->first();

        // Seite wurde neu geladen: Buchung existiert schon, also kein erneutes Tracking.
        if ($existingSubscription) {
            return;
        }

        $subscription = CourseSubscription::create([
            'customer_id' => $checkout_session->metadata->customer_id,
            'course_id' => $checkout_session->metadata->course_id,
            'numberOfMen' => $checkout_session->metadata->quantityMen,
            'numberOfWomen' => $checkout_session->metadata->quantityWomen,
            'amount' => $checkout_session->amount_total / 100,
            'subscriptionType' => SubscriptionTypeEnum::SINGLE_PAYMENT,
            'method' => PaymentMethodEnum::STRIPE,
            'payment_status' => PaymentStatusEnum::ACCEPTED,
            'transaction_id' => $this->session_id,
        ]);

        $this->prepareTracking($checkout_session);

        Mail::to($checkout_session->customer_email)->send(new PurchaseConfirmationEmail($subscription));
    }

    /**
     * Bereitet das Conversion-Tracking vor. Keine personenbezogenen Daten:
     * transaction_id ist die Stripe-Checkout-Session-ID.
     */
    private function prepareTracking($checkout_session): void
    {
        $course = Course::with('subcategory.category')->find($checkout_session->metadata->course_id ?? null);

        if (!$course) {
            return;
        }

        $value = $checkout_session->amount_total / 100;
        $isProbestunde = $course->subcategory?->category?->slug === 'probestunde';

        $this->trackingEvent = [
            'event' => $isProbestunde ? 'probestunde_anmeldung' : 'kurs_anmeldung',
            'transaction_id' => $this->session_id,
            'value' => $value,
            'currency' => 'EUR',
        ];

        if ($isProbestunde) {
            $this->adsConversion = [
                'value' => $value,
                'transaction_id' => $this->session_id,
            ];
        }
    }

    public function render()
    {
        return view('livewire.frontend.checkout.checkout-success');
    }
}
