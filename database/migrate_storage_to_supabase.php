<?php

/*
 * Copy existing ArunaStay room photos and payment proofs from Laravel's local
 * disks to Supabase S3 disks. This script DOES NOT delete source files or
 * modify database records. Run from the project root with:
 * php database/migrate_storage_to_supabase.php
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('database.default') !== 'pgsql') {
    fwrite(STDERR, "BERHENTI: koneksi default Laravel bukan pgsql. Periksa DB_CONNECTION di .env.\n");
    exit(1);
}

$requiredDisks = ['public', 'local', 'supabase_foto', 'supabase_bukti'];
foreach ($requiredDisks as $disk) {
    if (! config("filesystems.disks.{$disk}.driver")) {
        fwrite(STDERR, "BERHENTI: disk [{$disk}] belum dikonfigurasi.\n");
        exit(1);
    }
}

foreach (['tipe_kamars', 'foto_tipe_kamars', 'pembayarans'] as $table) {
    if (! Schema::connection('pgsql')->hasTable($table)) {
        fwrite(STDERR, "BERHENTI: tabel [{$table}] tidak ditemukan di PostgreSQL.\n");
        exit(1);
    }
}

$sourcePhoto = Storage::disk('public');
$targetPhoto = Storage::disk('supabase_foto');
$sourceProof = Storage::disk('local');
$targetProof = Storage::disk('supabase_bukti');

$copyOne = static function ($source, $target, string $path): string {
    if (! $source->exists($path)) {
        return 'missing';
    }

    if ($target->exists($path)) {
        return 'already_exists';
    }

    $stream = $source->readStream($path);
    if (! is_resource($stream)) {
        return 'read_failed';
    }

    try {
        $written = $target->writeStream($path, $stream);
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
    }

    if (! $written || ! $target->exists($path)) {
        return 'write_failed';
    }

    return 'copied';
};

$photoPaths = DB::connection('pgsql')->table('tipe_kamars')
    ->whereNotNull('foto')->pluck('foto')->all();
$galleryPaths = DB::connection('pgsql')->table('foto_tipe_kamars')
    ->whereNotNull('path')->pluck('path')->all();
$proofPaths = DB::connection('pgsql')->table('pembayarans')
    ->whereNotNull('bukti_bayar')->pluck('bukti_bayar')->all();

$photoPaths = array_values(array_unique(array_filter(array_merge($photoPaths, $galleryPaths))));
$proofPaths = array_values(array_unique(array_filter($proofPaths)));

$summary = [
    'foto_disalin' => 0,
    'foto_sudah_ada' => 0,
    'foto_tidak_ditemukan' => 0,
    'foto_gagal' => 0,
    'bukti_disalin' => 0,
    'bukti_sudah_ada' => 0,
    'bukti_tidak_ditemukan' => 0,
    'bukti_gagal' => 0,
    'foto_dilewati_url_atau_asset' => 0,
];
$missing = [];
$failed = [];

fwrite(STDOUT, "Koneksi PostgreSQL aktif. Mulai menyalin file lama ke Supabase Storage.\n");
fwrite(STDOUT, 'Foto utama + galeri terdaftar: '.count($photoPaths)."\n");
fwrite(STDOUT, 'Bukti pembayaran terdaftar: '.count($proofPaths)."\n\n");

foreach ($photoPaths as $path) {
    $path = (string) $path;
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, 'images/')) {
        $summary['foto_dilewati_url_atau_asset']++;
        continue;
    }

    $result = $copyOne($sourcePhoto, $targetPhoto, $path);
    if ($result === 'copied') {
        $summary['foto_disalin']++;
    } elseif ($result === 'already_exists') {
        $summary['foto_sudah_ada']++;
    } elseif ($result === 'missing') {
        $summary['foto_tidak_ditemukan']++;
        $missing[] = "FOTO: {$path}";
    } else {
        $summary['foto_gagal']++;
        $failed[] = "FOTO ({$result}): {$path}";
    }
}

foreach ($proofPaths as $path) {
    $path = (string) $path;
    $result = $copyOne($sourceProof, $targetProof, $path);
    if ($result === 'copied') {
        $summary['bukti_disalin']++;
    } elseif ($result === 'already_exists') {
        $summary['bukti_sudah_ada']++;
    } elseif ($result === 'missing') {
        $summary['bukti_tidak_ditemukan']++;
        $missing[] = "BUKTI: {$path}";
    } else {
        $summary['bukti_gagal']++;
        $failed[] = "BUKTI ({$result}): {$path}";
    }
}

fwrite(STDOUT, "RINGKASAN\n");
foreach ($summary as $label => $count) {
    fwrite(STDOUT, str_pad($label, 34).": {$count}\n");
}

if ($missing) {
    fwrite(STDOUT, "\nFILE SUMBER TIDAK DITEMUKAN (sumber lokal tidak dihapus):\n");
    foreach ($missing as $item) {
        fwrite(STDOUT, "- {$item}\n");
    }
}

if ($failed) {
    fwrite(STDOUT, "\nFILE GAGAL DISALIN:\n");
    foreach ($failed as $item) {
        fwrite(STDOUT, "- {$item}\n");
    }
}

if ($summary['foto_gagal'] > 0 || $summary['bukti_gagal'] > 0) {
    fwrite(STDERR, "\nSELESAI DENGAN KESALAHAN. Jangan ubah disk .env dahulu; periksa file gagal.\n");
    exit(2);
}

fwrite(STDOUT, "\nSELESAI. File yang ditemukan telah disalin/diverifikasi di Supabase. File sumber lokal TIDAK dihapus.\n");
