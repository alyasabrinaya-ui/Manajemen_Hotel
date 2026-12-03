<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamars', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tipe_kamar_id')
                ->constrained('tipe_kamars')
                ->restrictOnDelete();

            $table->string('nomor_kamar')->unique();
            $table->unsignedInteger('lantai');

            $table->string('status')->default('tersedia');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamars');
    }
};