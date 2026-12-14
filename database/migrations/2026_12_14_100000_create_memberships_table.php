<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Abomodell (docs/01-abo.md, 1.1): neue Mitgliedschaften über Stripe-Abos.
 * Unabhängig von den alten club_members – dort wird nichts geändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            // Bei Gästen erst nach der Bestätigung per Webhook gesetzt (Konto wird dann angelegt).
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();

            $table->unsignedSmallInteger('laufzeit_monate');
            $table->string('umfang', 10); // 1h | 2h | alle
            $table->unsignedInteger('preis_cent');
            $table->string('status', 20)->default('pending');

            $table->date('start_date');
            $table->date('min_term_end');
            $table->timestamp('next_billing_at')->nullable();
            $table->timestamp('billing_anchor_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancel_requested_at')->nullable();
            $table->date('ends_at')->nullable();

            // Kontaktdaten aus Schritt C (für Gäste, bis das Konto angelegt ist). Keine Bankdaten.
            $table->string('kontakt_name');
            $table->string('kontakt_email');
            $table->string('kontakt_telefon')->nullable();

            $table->string('stripe_customer_id')->nullable()->index();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->string('stripe_checkout_session_id')->nullable()->unique();

            $table->timestamps();

            $table->index(['status']);
            $table->index(['kontakt_email']);
        });

        // Nur EINE laufende Mitgliedschaft pro Kunde (Historie mit beendeten bleibt erlaubt).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX memberships_one_running_per_customer ON memberships (customer_id) WHERE customer_id IS NOT NULL AND status IN ('scheduled', 'active', 'rolling', 'cancelled', 'past_due')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
