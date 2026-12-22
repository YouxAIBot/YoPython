<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tes lompat unit: unit yang dituju dicatat di sesi kuis, unit yang terbuka karena lulus dicatat per pemain. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('lesson_id')->constrained()->cascadeOnDelete();   // hanya untuk mode skip
        });

        Schema::create('skipped_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skipped_units');
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });
    }
};
