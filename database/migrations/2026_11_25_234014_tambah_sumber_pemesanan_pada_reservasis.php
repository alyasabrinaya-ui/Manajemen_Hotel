<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservasis', 'sumber_pemesanan')) {
            Schema::table('reservasis', function (Blueprint $table) {
                $table->string('sumber_pemesanan', 20)->default('online')->after('kode_reservasi');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservasis', 'sumber_pemesanan')) {
            Schema::table('reservasis', function (Blueprint $table) {
                $table->dropColumn('sumber_pemesanan');
            });
        }
    }
};
