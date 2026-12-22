<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sidik isi materi terakhir yang dipasang CurriculumSeeder. Kalau isinya sekarang berbeda dari sidiknya,
 * berarti sudah diedit admin dan seeder tidak boleh menimpanya.
 */
return new class extends Migration
{
    private const TABLES = ['tracks', 'units', 'lessons', 'questions'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->char('seed_hash', 32)->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('seed_hash'));
        }
    }
};
