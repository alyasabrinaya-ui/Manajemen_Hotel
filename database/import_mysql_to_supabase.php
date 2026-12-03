<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$sourceName = 'mysql_source';
$targetName = 'pgsql';

// Urutan mengikuti foreign key pada skema ArunaStay.
$tables = [
    'users',
    'permissions',
    'roles',
    'tipe_kamars',
    'kamars',
    'tamus',
    'reservasis',
    'foto_tipe_kamars',
    'model_has_permissions',
    'model_has_roles',
    'role_has_permissions',
    'reservasi_kamar',
    'pembayarans',
    'pengaturans',
];

try {
    $source = DB::connection($sourceName);
    $target = DB::connection($targetName);

    $source->select('SELECT 1');
    $target->select('SELECT 1');

    echo "Koneksi MySQL sumber dan Supabase berhasil.\n\n";

    $sourceSchema = Schema::connection($sourceName);
    $targetSchema = Schema::connection($targetName);
    $counts = [];

    foreach ($tables as $table) {
        if (! $sourceSchema->hasTable($table)) {
            throw new RuntimeException("Tabel sumber tidak ditemukan: {$table}");
        }
        if (! $targetSchema->hasTable($table)) {
            throw new RuntimeException("Tabel tujuan tidak ditemukan: {$table}. Pastikan semua migration Supabase sudah Ran.");
        }

        $sourceColumns = $sourceSchema->getColumnListing($table);
        $targetColumns = $targetSchema->getColumnListing($table);
        $missingInTarget = array_values(array_diff($sourceColumns, $targetColumns));
        $missingInSource = array_values(array_diff($targetColumns, $sourceColumns));

        if ($missingInTarget || $missingInSource) {
            throw new RuntimeException(
                "Struktur kolom {$table} berbeda. Hanya di MySQL: [" . implode(', ', $missingInTarget)
                . "]; hanya di Supabase: [" . implode(', ', $missingInSource) . "]. Hentikan import dan samakan migration dahulu."
            );
        }

        $sourceCount = $source->table($table)->count();
        $targetCount = $target->table($table)->count();
        $counts[$table] = $sourceCount;

        if ($targetCount > 0) {
            throw new RuntimeException(
                "Tabel tujuan {$table} sudah berisi {$targetCount} baris. Script berhenti agar tidak menggandakan atau menimpa data."
            );
        }
    }

    echo "Ringkasan data yang akan disalin:\n";
    foreach ($counts as $table => $count) {
        echo str_pad($table, 28) . $count . " baris\n";
    }
    echo "\nTabel cache, session, jobs, failed_jobs, password_reset_tokens, dan migrations tidak disalin.\n";
    echo "Data akun, role/permission, kamar, tamu, reservasi, pembayaran, foto, dan pengaturan akan disalin.\n\n";

    if (PHP_SAPI !== 'cli') {
        throw new RuntimeException('Jalankan script ini melalui terminal/CLI.');
    }

    echo "Ketik PINDAHKAN untuk mulai menyalin data: ";
    $confirmation = trim((string) fgets(STDIN));
    if ($confirmation !== 'PINDAHKAN') {
        echo "Dibatalkan. Tidak ada data yang diubah.\n";
        exit(0);
    }

    // Daftar kolom boolean di PostgreSQL; nilai 0/1 dari MySQL dikonversi ke false/true.
    $booleanColumns = [];
    $boolRows = $target->select(
        "SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = 'public' AND data_type = 'boolean'"
    );
    foreach ($boolRows as $row) {
        $booleanColumns[$row->table_name][$row->column_name] = true;
    }

    $target->transaction(function () use ($source, $target, $tables, $booleanColumns, $targetSchema): void {
        foreach ($tables as $table) {
            $rows = $source->table($table)->get();
            $inserted = 0;

            foreach ($rows->chunk(250) as $chunk) {
                $payload = [];
                foreach ($chunk as $row) {
                    $record = (array) $row;
                    foreach ($record as $column => $value) {
                        if (isset($booleanColumns[$table][$column]) && $value !== null) {
                            $record[$column] = (bool) $value;
                        }
                    }
                    $payload[] = $record;
                }

                if ($payload) {
                    $target->table($table)->insert($payload);
                    $inserted += count($payload);
                }
            }

            // Sinkronkan sequence PostgreSQL untuk tabel yang memiliki kolom id.
            if (in_array('id', $targetSchema->getColumnListing($table), true)) {
                $sequenceRow = $target->selectOne(
                    'SELECT pg_get_serial_sequence(?, ?) AS sequence_name',
                    [$table, 'id']
                );
                $sequence = $sequenceRow->sequence_name ?? null;

                if ($sequence) {
                    $maxId = $target->table($table)->max('id');
                    if ($maxId === null) {
                        $target->select('SELECT setval(?::regclass, 1, false)', [$sequence]);
                    } else {
                        $target->select('SELECT setval(?::regclass, ?, true)', [$sequence, (int) $maxId]);
                    }
                }
            }

            echo "Tersalin: {$table} ({$inserted} baris)\n";
        }
    });

    echo "\nSELESAI: seluruh data ArunaStay berhasil disalin ke Supabase.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "\nIMPORT DIHENTIKAN: " . $exception->getMessage() . "\n");
    fwrite(STDERR, "Tidak lanjutkan deployment. Periksa penyebabnya terlebih dahulu.\n");
    exit(1);
}
