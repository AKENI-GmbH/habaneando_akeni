<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abomodell (docs/04-abo-korrekturen.md A3/A6). Ändert nur die neuen Abo-Tabellen, nicht course_subscriptions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->string('tanzrolle', 10)->nullable();          // frau | mann (Pflicht bei Paarkursen)
            $table->string('zahlungsart', 20)->nullable();        // card | sepa_debit (nur die Art, keine Kontodaten)
            $table->timestamp('sofortbeginn_zugestimmt_at')->nullable(); // Start innerhalb der Widerrufsfrist verlangt
        });

        Schema::table('membership_courses', function (Blueprint $table) {
            // Zeile in der Teilnehmerliste des Kurses; löscht Katy sie im Admin, bleibt die Mitgliedschaft bestehen.
            $table->foreignId('course_subscription_id')->nullable()->constrained('course_subscriptions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('membership_courses', fn (Blueprint $table) => $table->dropConstrainedForeignId('course_subscription_id'));
        Schema::table('memberships', fn (Blueprint $table) => $table->dropColumn(['tanzrolle', 'zahlungsart', 'sofortbeginn_zugestimmt_at']));
    }
};
