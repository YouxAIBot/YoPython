<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // FR-U-02: target harian sekarang dalam XP (10 / 20 / 50), bukan jumlah lesson.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('daily_target')->default(20)->change();
        });
        DB::table('users')->where('daily_target', '<', 10)->update(['daily_target' => 20]);

        // FR-U-30: soal yang salah boleh dijawab sekali lagi di akhir sesi (putaran 2).
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->unsignedTinyInteger('round')->default(1)->after('question_id');
            $table->unique(['quiz_attempt_id', 'question_id', 'round']);
        });
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropUnique(['quiz_attempt_id', 'question_id']);
        });

        // FR-A-23 / FR-A-35: status Draft -> Siap Ditinjau -> Terbit.
        foreach (['units', 'lessons', 'questions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('status')->default('draft')->index();
            });
            DB::table($name)->update(['status' => 'published']); // materi yang sudah ada tetap tampil
        }
    }

    public function down(): void
    {
        foreach (['units', 'lessons', 'questions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            });
        }

        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->unique(['quiz_attempt_id', 'question_id']);
        });
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropUnique(['quiz_attempt_id', 'question_id', 'round']);
            $table->dropColumn('round');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('daily_target')->default(2)->change();
        });
    }
};
