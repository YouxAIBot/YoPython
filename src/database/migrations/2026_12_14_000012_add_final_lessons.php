<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Final lesson berwaktu: penutup setiap topik (final) dan setiap tahap (ujian).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->string('kind')->default('lesson')->after('number');               // lesson | final | exam
            $table->unsignedSmallInteger('time_limit_seconds')->nullable()->after('kind'); // kosong = 30 detik x jumlah soal
            $table->unsignedTinyInteger('pass_percent')->nullable()->after('time_limit_seconds'); // kosong = 80
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->timestamp('deadline_at')->nullable()->after('question_ids');
            $table->boolean('passed')->nullable()->after('xp_earned');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['deadline_at', 'passed']);
        });
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn(['kind', 'time_limit_seconds', 'pass_percent']);
        });
    }
};
