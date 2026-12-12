<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();          // contoh: u2l1q1
            $table->unsignedInteger('sort')->default(1);
            $table->string('type');                    // parsons | fill | spot_bug | output
            $table->string('prompt');
            $table->text('correct_note');

            // fill, spot_bug, output
            $table->text('code')->nullable();
            $table->json('choices')->nullable();
            $table->unsignedTinyInteger('correct_index')->nullable();
            $table->json('wrong_notes')->nullable();   // {"1": "penjelasan", ...}
            $table->unsignedTinyInteger('bug_line')->nullable(); // khusus spot_bug, mulai 0

            // parsons
            $table->text('fixed_top')->nullable();
            $table->json('bank')->nullable();
            $table->json('answer')->nullable();        // urutan indeks bank, contoh [1, 0]
            $table->text('wrong_note')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
