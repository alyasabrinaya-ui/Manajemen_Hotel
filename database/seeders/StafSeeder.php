<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class StafSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->command || $this->command->option('no-interaction') || ! defined('STDIN') || ! stream_isatty(STDIN)) {
            throw new RuntimeException('Jalankan StafSeeder secara interaktif agar kata sandi dapat dimasukkan secara tersembunyi.');
        }

        $this->call(RoleSeeder::class);
        foreach (['admin', 'resepsionis'] as $role) {
            $this->command->info('Akun '.$role);
            if ($this->command->call('hotel:buat-staf', ['role' => $role]) !== 0) {
                throw new RuntimeException('Pembuatan akun '.$role.' gagal.');
            }
        }
    }
}
