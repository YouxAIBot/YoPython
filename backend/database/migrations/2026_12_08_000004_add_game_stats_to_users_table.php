<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedTinyInteger('hearts')->default(5);
            $table->timestamp('hearts_updated_at')->nullable();
            $table->unsignedInteger('streak')->default(0);
            $table->unsignedInteger('best_streak')->default(0);
            $table->date('last_active_date')->nullable();
            $table->unsignedTinyInteger('daily_target')->default(2); // lesson per hari
            $table->unsignedInteger('answers_total')->default(0);
            $table->unsignedInteger('answers_correct')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'xp', 'hearts', 'hearts_updated_at', 'streak', 'best_streak',
                'last_active_date', 'daily_target', 'answers_total', 'answers_correct',
            ]);
        });
    }
};
