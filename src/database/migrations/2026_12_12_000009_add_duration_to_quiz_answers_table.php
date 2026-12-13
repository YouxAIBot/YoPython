<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-U-33: lama pemain menjawab satu soal (milidetik), untuk melihat soal mana yang terlalu sulit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->unsignedInteger('duration_ms')->nullable()->after('given');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropColumn('duration_ms');
        });
    }
};
