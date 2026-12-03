<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasis', function (Blueprint $table) {
            if (! Schema::hasColumn('reservasis', 'batas_pembayaran')) {
                $table->dateTime('batas_pembayaran')->nullable()->index();
            }

            if (! Schema::hasColumn('reservasis', 'dikedaluwarsakan_pada')) {
                $table->dateTime('dikedaluwarsakan_pada')->nullable();
            }
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            if (! Schema::hasColumn('pembayarans', 'catatan_verifikasi')) {
                $table->text('catatan_verifikasi')->nullable();
            }

            if (! Schema::hasColumn('pembayarans', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('pembayarans', 'diverifikasi_pada')) {
                $table->dateTime('diverifikasi_pada')->nullable();
            }
        });

        // Reservasi lama yang masih menunggu pembayaran diberi batas waktu
        // sejak migration ini dijalankan, agar tidak langsung kedaluwarsa.
        DB::table('reservasis')
            ->where('status', 'menunggu_pembayaran')
            ->whereNull('batas_pembayaran')
            ->update(['batas_pembayaran' => now()->addMinutes(120)]);
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['catatan_verifikasi', 'diverifikasi_pada']);
        });

        Schema::table('reservasis', function (Blueprint $table) {
            $table->dropIndex(['batas_pembayaran']);
            $table->dropColumn(['batas_pembayaran', 'dikedaluwarsakan_pada']);
        });
    }
};