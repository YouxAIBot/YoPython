<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kotak "Target output" di bawah soal: hasil yang seharusnya muncul kalau kodenya benar.
// Tidak dipakai untuk soal prediksi output, karena di sana target output = jawabannya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->text('target_output')->nullable()->after('prompt');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('target_output');
        });
    }
};
