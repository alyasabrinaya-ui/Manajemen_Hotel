<?php

use App\Http\Controllers\ReservasiController;
use Illuminate\Support\Facades\Route;

// Endpoint RESTful API reservasi (mendukung session/CSRF dari Fetch API maupun token Sanctum).
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::apiResource('reservasi', ReservasiController::class)->parameters(['reservasi' => 'reservasi']);
});
