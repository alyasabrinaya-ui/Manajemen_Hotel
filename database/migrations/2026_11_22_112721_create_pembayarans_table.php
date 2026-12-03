<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration  
{
    public function up(): void
    {
        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('reservasi_id')
                ->unique()
                ->constrained('reservasis')
                ->cascadeOnDelete();

            $table->decimal('nominal', 12, 2);

            $table->string('metode');

            $table->string('bukti_bayar')->nullable();

            $table->string('status')->default('menunggu');

            $table->dateTime('tanggal_bayar')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayarans');
    }
};
