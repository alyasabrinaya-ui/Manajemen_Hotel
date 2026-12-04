<?php

namespace App\Console\Commands;

use App\Services\ReservasiService;
use Illuminate\Console\Command;

class KedaluwarsakanReservasi extends Command
{
    protected $signature = 'hotel:kedaluwarsakan-reservasi';

    protected $description = 'Kedaluwarsakan reservasi yang tidak dibayar dan hanguskan reservasi yang tamunya tidak check-in tepat waktu, lalu kembalikan kamarnya';

    public function handle(ReservasiService $service): int
    {
        $jumlah = $service->kedaluwarsakanSemua();

        $this->info("{$jumlah} reservasi dikedaluwarsakan atau dihanguskan.");

        return self::SUCCESS;
    }
}