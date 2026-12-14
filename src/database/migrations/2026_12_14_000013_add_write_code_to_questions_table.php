<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Soal "Tulis kode": pemain mengetik kode sendiri sampai hasilnya sama dengan target output.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->text('starter_code')->nullable()->after('code');          // kode awal yang sudah terisi
            $table->json('accepted_answers')->nullable()->after('answer');    // beberapa jawaban benar
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['starter_code', 'accepted_answers']);
        });
    }
};
