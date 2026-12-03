<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reservasi yang melewati batas waktu pembayaran dikedaluwarsakan otomatis
// setiap menit. Wajib ada cron di server: * * * * * php artisan schedule:run
Schedule::command('hotel:kedaluwarsakan-reservasi')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->onOneServer();