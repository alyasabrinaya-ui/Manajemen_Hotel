<?php

namespace App\Console\Commands;

use App\Services\ReservasiService;
use Illuminate\Console\Command;

class KedaluwarsakanReservasi extends Command
{
    protected $signature = 'hotel:kedaluwarsakan-reservasi';

    protected $description = 'Kedaluwarsakan reservasi yang batas waktu pembayarannya habis dan kembalikan kamarnya';

    public function handle(ReservasiService $service): int
    {
        $jumlah = $service->kedaluwarsakanSemua();

        $this->info("{$jumlah} reservasi dikedaluwarsakan.");

        return self::SUCCESS;
    }
}