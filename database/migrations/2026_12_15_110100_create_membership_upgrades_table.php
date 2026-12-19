<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Abomodell: Nachweis, wer wann auf welchen Tarif und Preis hochgestuft hat (R-28). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_upgrades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->string('von_umfang', 10);
            $table->string('nach_umfang', 10);
            $table->unsignedInteger('von_preis_cent');
            $table->unsignedInteger('nach_preis_cent');
            $table->date('gilt_ab'); // nächste Abbuchung zum Zeitpunkt des Upgrades
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_upgrades');
    }
};
