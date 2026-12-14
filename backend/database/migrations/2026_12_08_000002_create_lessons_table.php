<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();          // contoh: u2l1
            $table->unsignedInteger('number');
            $table->string('title');
            $table->string('intro_heading');
            $table->text('intro_body');
            $table->text('intro_code')->nullable();    // satu baris kode per baris
            $table->text('intro_output')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
