<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan jumlah kamar pada reservasi.
        if (! Schema::hasColumn('reservasis', 'jumlah_kamar')) {
            Schema::table('reservasis', function (Blueprint $table) {
                $table->unsignedInteger('jumlah_kamar')->default(1);
            });
        }

        // Membuat tabel penghubung reservasi dan kamar.
        if (! Schema::hasTable('reservasi_kamar')) {
            Schema::create('reservasi_kamar', function (Blueprint $table) {
                $table->id();

                $table->foreignId('reservasi_id')
                    ->constrained('reservasis')
                    ->cascadeOnDelete();

                $table->foreignId('kamar_id')
                    ->constrained('kamars')
                    ->restrictOnDelete();

                $table->timestamps();

                $table->unique(['reservasi_id', 'kamar_id']);
                $table->index('kamar_id');
            });
        }

        // Memindahkan hubungan kamar dari reservasi lama
        // ke tabel penghubung tanpa menghapus data lama.
        DB::table('reservasis')
            ->whereNotNull('kamar_id')
            ->get(['id', 'kamar_id'])
            ->each(function ($reservasi) {
                DB::table('reservasi_kamar')->insertOrIgnore([
                    'reservasi_id' => $reservasi->id,
                    'kamar_id' => $reservasi->kamar_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi_kamar');

        if (Schema::hasColumn('reservasis', 'jumlah_kamar')) {
            Schema::table('reservasis', function (Blueprint $table) {
                $table->dropColumn('jumlah_kamar');
            });
        }
    }
};