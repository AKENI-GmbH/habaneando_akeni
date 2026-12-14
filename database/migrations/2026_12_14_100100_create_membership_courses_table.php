<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abomodell: gewählte Kurse je Mitgliedschaft (R-15). removed_at für späteren Kurswechsel (R-27).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamp('added_at');
            $table->timestamp('removed_at')->nullable();

            $table->index(['course_id', 'removed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_courses');
    }
};
