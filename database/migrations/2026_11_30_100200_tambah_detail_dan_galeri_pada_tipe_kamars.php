<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipe_kamars', function (Blueprint $table) {
            if (! Schema::hasColumn('tipe_kamars', 'luas_m2')) {
                $table->unsignedSmallInteger('luas_m2')->nullable();
                $table->unsignedTinyInteger('jumlah_tempat_tidur')->default(1);
                $table->string('jenis_tempat_tidur', 100)->nullable();
                $table->text('fasilitas_kamar_mandi')->nullable();
                $table->string('pemandangan', 160)->nullable();
                $table->text('kebijakan_merokok')->nullable();
                $table->text('info_sarapan')->nullable();
            }
        });

        if (! Schema::hasTable('foto_tipe_kamars')) {
            Schema::create('foto_tipe_kamars', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tipe_kamar_id')
                    ->constrained('tipe_kamars')
                    ->cascadeOnDelete();
                $table->string('path');
                $table->string('keterangan', 160)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();

                $table->index(['tipe_kamar_id', 'urutan']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_tipe_kamars');

        Schema::table('tipe_kamars', function (Blueprint $table) {
            $table->dropColumn([
                'luas_m2',
                'jumlah_tempat_tidur',
                'jenis_tempat_tidur',
                'fasilitas_kamar_mandi',
                'pemandangan',
                'kebijakan_merokok',
                'info_sarapan',
            ]);
        });
    }
};