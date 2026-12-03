<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasis', function (Blueprint $table) {
            $table->id();

            $table->string('kode_reservasi')->unique();

            $table->foreignId('tamu_id')
                ->constrained('tamus')
                ->restrictOnDelete();

            $table->foreignId('kamar_id')
                ->constrained('kamars')
                ->restrictOnDelete();

            $table->date('tanggal_check_in');
            $table->date('tanggal_check_out');

            $table->unsignedInteger('jumlah_tamu');

            $table->decimal('total_harga', 12, 2);

            $table->text('permintaan_khusus')->nullable();

            $table->string('status')
                ->default('menunggu_pembayaran');

            $table->timestamps();

            $table->index([
                'kamar_id',
                'tanggal_check_in',
                'tanggal_check_out'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasis');
    }
};
