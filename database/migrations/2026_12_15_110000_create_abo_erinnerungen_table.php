<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abomodell: verschickte Erinnerungen (R-32). Der eindeutige Schlüssel sorgt dafür, dass jede nur einmal rausgeht,
 * z. B. "kursende_14:12:345" (Mitgliedschaft 12, Kurs 345) oder "wochenuebersicht:2027-W03".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abo_erinnerungen', function (Blueprint $table) {
            $table->id();
            $table->string('schluessel', 100)->unique();
            $table->timestamp('gesendet_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abo_erinnerungen');
    }
};
