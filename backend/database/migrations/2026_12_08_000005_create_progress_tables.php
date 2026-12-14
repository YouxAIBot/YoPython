<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu sesi mengerjakan kuis (lesson biasa atau latihan soal salah).
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('mode')->default('lesson'); // lesson | practice
            $table->json('question_ids');               // soal yang boleh dijawab di sesi ini
            $table->unsignedSmallInteger('answered')->default(0);
            $table->unsignedSmallInteger('correct')->default(0);
            $table->unsignedSmallInteger('xp_earned')->default(0);
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // Jawaban per soal dalam satu sesi.
        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->boolean('correct');
            $table->json('given')->nullable();
            $table->timestamps();
            $table->unique(['quiz_attempt_id', 'question_id']);
        });

        // Lesson yang sudah selesai + skor terbaik.
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('best_correct')->default(0);
            $table->unsignedSmallInteger('total')->default(0);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        // XP dan lesson per hari: untuk target harian, grafik aktivitas, dan leaderboard mingguan.
        Schema::create('daily_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedSmallInteger('lessons_completed')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        // Soal yang pernah salah, untuk menu "Ulangi soal yang salah".
        Schema::create('wrong_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrong_answers');
        Schema::dropIfExists('daily_activities');
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
    }
};
