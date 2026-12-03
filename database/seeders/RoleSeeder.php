<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $matriks = [
            'admin' => ['kelola pengguna', 'kelola tipe kamar', 'kelola kamar', 'kelola pengaturan hotel', 'lihat laporan'],
            'resepsionis' => [
                'kelola reservasi', 'kelola pembayaran', 'validasi pembayaran',
                'check-in tamu', 'check-out tamu', 'ubah status kamar',
            ],
            'tamu' => ['buat reservasi', 'lihat reservasi sendiri', 'batalkan reservasi sendiri'],
        ];

        foreach ($matriks as $nama => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            Role::findOrCreate($nama, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}