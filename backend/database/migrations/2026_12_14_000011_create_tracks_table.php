<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tahap (Beginner 1, Beginner 2) di atas Topik: Tahap > Topik > Lesson > Soal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('number')->unique();
            $table->string('title');
            $table->string('description')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamps();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('track_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        // Topik yang sudah ada masuk ke Beginner 1.
        if (DB::table('units')->exists()) {
            $id = DB::table('tracks')->insertGetId([
                'number' => 1, 'title' => 'Beginner 1', 'description' => 'Dasar Python',
                'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('units')->update(['track_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('track_id');
        });
        Schema::dropIfExists('tracks');
    }
};
