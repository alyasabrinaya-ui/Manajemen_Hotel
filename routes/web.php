<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KamarController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\StafController;
use App\Http\Controllers\TipeKamarController;
use Illuminate\Support\Facades\Route;

Route::get('/', [KatalogController::class, 'index'])->name('home');
Route::get('/tipe-kamar/{tipeKamar}', [KatalogController::class, 'show'])->name('katalog.show');

// Alur pengunjung: lihat kalender, cari kamar, dan lihat ringkasan harga
// TANPA login. Login/daftar baru diminta saat mengisi data tamu.
Route::get('/kalender-ketersediaan', [KatalogController::class, 'kalender'])
    ->middleware('throttle:60,1')->name('katalog.kalender');
Route::get('/ketersediaan', [KatalogController::class, 'tersedia'])->name('katalog.tersedia');
Route::get('/reservasi/ringkasan', [KatalogController::class, 'ringkasan'])->name('reservasi.ringkasan');
// Harga, sisa kamar, dan peringatan diperbarui langsung saat form diubah.
Route::get('/reservasi/hitung', [KatalogController::class, 'hitung'])
    ->middleware('throttle:120,1')->name('reservasi.hitung');
// Tamu belum login: simpan pilihan form, lalu arahkan ke login/daftar.
Route::get('/reservasi/masuk', [KatalogController::class, 'masuk'])->name('reservasi.masuk');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard: /dashboard mengarahkan tiap peran ke halamannya
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/tamu/dashboard', [DashboardController::class, 'tamu'])
        ->middleware('can:lihat reservasi sendiri')->name('tamu.dashboard');
    Route::get('/resepsionis/dashboard', [DashboardController::class, 'resepsionis'])
        ->middleware('can:kelola reservasi')->name('resepsionis.dashboard');
    Route::post('/resepsionis/reservasi-offline', [ReservasiController::class, 'storeWalkIn'])
        ->middleware('can:kelola reservasi')->name('resepsionis.reservasi.offline');

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/kata-sandi', [ProfilController::class, 'password'])->name('profil.password');
    // JSON sisa kamar per tipe (dipakai form walk-in untuk menonaktifkan tipe yang penuh).
    Route::get('/ketersediaan/tipe', [KatalogController::class, 'sisaTipe'])
        ->middleware('can:kelola reservasi')->name('katalog.sisa-tipe');

   
    Route::get('/reservasi', [ReservasiController::class, 'halaman'])
        ->name('reservasi.index');

    Route::post('/reservasi/konfirmasi', [ReservasiController::class, 'konfirmasi'])
        ->name('reservasi.konfirmasi');

    Route::get('/reservasi/{reservasi}', [ReservasiController::class, 'show'])
        ->name('reservasi.show');
    Route::post('/reservasi/{reservasi}/kamar', [ReservasiController::class, 'tetapkanKamar'])->name('reservasi.kamar.tetapkan');
    Route::post('/reservasi/{reservasi}/bukti', [PembayaranController::class, 'upload'])->name('reservasi.bukti.upload');
    Route::get('/reservasi/{reservasi}/bukti', [PembayaranController::class, 'bukti'])->name('reservasi.bukti');
    Route::post('/reservasi/{reservasi}/verifikasi', [PembayaranController::class, 'verifikasi'])
        ->middleware('can:validasi pembayaran')->name('reservasi.verifikasi');
    Route::post('/reservasi/{reservasi}/check-in', [ReservasiController::class, 'checkIn'])
        ->middleware('can:check-in tamu')->name('reservasi.check-in');
    Route::post('/reservasi/{reservasi}/check-out', [ReservasiController::class, 'checkOut'])
        ->middleware('can:check-out tamu')->name('reservasi.check-out');

    Route::prefix('operasional')->name('operasional.')->group(function () {
        Route::get('kamar', [KamarController::class, 'index'])
            ->middleware('can:lihat-operasional-kamar')->name('kamar');
        Route::patch('kamar/{kamar}/status', [KamarController::class, 'status'])
            ->middleware('can:ubah status kamar')->name('kamar.status');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('can:lihat laporan')->group(function () {
            Route::get('dashboard', [LaporanController::class, 'dashboard'])->name('dashboard');
            Route::get('laporan', [LaporanController::class, 'index'])->name('laporan');
            Route::get('laporan/pdf', [LaporanController::class, 'index'])->name('laporan.pdf');
            Route::get('laporan/excel', [LaporanController::class, 'index'])->name('laporan.excel');
        });
        Route::get('pengaturan', [PengaturanController::class, 'edit'])
            ->middleware('can:kelola-konfigurasi')->name('pengaturan');
        Route::put('pengaturan', [PengaturanController::class, 'update'])
            ->middleware('can:kelola-konfigurasi')->name('pengaturan.update');
        Route::resource('tipe', TipeKamarController::class)->except('show')->parameters(['tipe' => 'tipeKamar'])
            ->middleware('can:kelola-tarif');
        Route::resource('kamar', KamarController::class)->except('show')->middleware('can:kelola-inventaris');
        Route::get('staf', [StafController::class, 'index'])->middleware('can:kelola pengguna')->name('staf.index');
        Route::get('staf/create', [StafController::class, 'create'])->middleware('can:kelola pengguna')->name('staf.create');
        Route::post('staf', [StafController::class, 'store'])->middleware('can:kelola pengguna')->name('staf.store');
        Route::patch('staf/{staf}/peran', [StafController::class, 'peran'])
            ->middleware('can:kelola pengguna')->name('staf.peran');
    });
});