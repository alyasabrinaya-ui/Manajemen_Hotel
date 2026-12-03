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
            if (! Schema::hasColumn('reservasis', 'waktu_check_in')) {
                $table->dateTime('waktu_check_in')->nullable();
            }

            if (! Schema::hasColumn('reservasis', 'waktu_check_out')) {
                $table->dateTime('waktu_check_out')->nullable();
            }
        });

        // Data lama: isi waktu check-in/out dari waktu terakhir reservasi diubah.
        DB::table('reservasis')
            ->whereIn('status', ['check_in', 'selesai'])
            ->whereNull('waktu_check_in')
            ->update(['waktu_check_in' => DB::raw('updated_at')]);

        DB::table('reservasis')
            ->where('status', 'selesai')
            ->whereNull('waktu_check_out')
            ->update(['waktu_check_out' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('reservasis', function (Blueprint $table) {
            $table->dropColumn(['waktu_check_in', 'waktu_check_out']);
        });
    }
};