<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    // Tambahkan tipe_kamar_id hanya jika belum tersedia
    if (!Schema::hasColumn('reservasis', 'tipe_kamar_id')) {
        Schema::table('reservasis', function (Blueprint $table) {
            $table->foreignId('tipe_kamar_id')
                ->nullable()
                ->after('tamu_id')
                ->constrained('tipe_kamars')
                ->restrictOnDelete();
        });
    }

    // Tambahkan kolom lainnya jika belum tersedia
    Schema::table('reservasis', function (Blueprint $table) {
        if (!Schema::hasColumn('reservasis', 'sarapan')) {
            $table->boolean('sarapan')->default(false)->after('jumlah_tamu');
        }

        if (!Schema::hasColumn('reservasis', 'merokok')) {
            $table->boolean('merokok')->default(false)->after('sarapan');
        }

        if (!Schema::hasColumn('reservasis', 'pakai_view')) {
            $table->boolean('pakai_view')->default(false)->after('merokok');
        }

        if (!Schema::hasColumn('reservasis', 'biaya_sarapan')) {
            $table->decimal('biaya_sarapan', 12, 2)->default(0)->after('pakai_view');
        }

        if (!Schema::hasColumn('reservasis', 'biaya_view')) {
            $table->decimal('biaya_view', 12, 2)->default(0)->after('biaya_sarapan');
        }
    });

    // Mengisi tipe kamar berdasarkan kamar yang sudah dipilih
    DB::table('reservasis')->update([
        'tipe_kamar_id' => DB::raw(
            '(SELECT tipe_kamar_id FROM kamars WHERE kamars.id = reservasis.kamar_id)'
        ),
    ]);

    Schema::table('reservasis', function (Blueprint $table) {
        $table->unsignedBigInteger('tipe_kamar_id')->nullable(false)->change();

        $table->unsignedBigInteger('kamar_id')->nullable()->change();
    });
}

    public function down(): void
    {
        Schema::table('reservasis', function (Blueprint $table) {
            $table->dropForeign(['tipe_kamar_id']);
            $table->dropIndex(['tipe_kamar_id', 'tanggal_check_in', 'tanggal_check_out']);
            $table->dropColumn(['tipe_kamar_id', 'sarapan', 'merokok', 'pakai_view', 'biaya_sarapan', 'biaya_view']);
        });
    }
};