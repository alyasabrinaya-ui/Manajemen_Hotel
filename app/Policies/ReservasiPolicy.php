<?php

namespace App\Policies;

use App\Models\Reservasi;
use App\Models\User;

class ReservasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kelola reservasi') || $user->can('lihat reservasi sendiri');
    }

    public function view(User $user, Reservasi $reservasi): bool
    {
        // Hanya resepsionis (semua reservasi) dan tamu (miliknya sendiri).
        // Admin tidak menangani reservasi; ia hanya melihat statistik dan laporan.
        return $user->can('kelola reservasi') ||
            ($user->can('lihat reservasi sendiri') && $this->milik($user, $reservasi));
    }

    public function create(User $user): bool
    {
        return $user->can('kelola reservasi') || $user->can('buat reservasi');
    }

    public function update(User $user, Reservasi $reservasi): bool
    {
        return $user->can('kelola reservasi');
    }

    public function delete(User $user, Reservasi $reservasi): bool
    {
        return $user->can('kelola reservasi') ||
            ($user->can('batalkan reservasi sendiri') && $this->milik($user, $reservasi));
    }

    public function upload(User $user, Reservasi $reservasi): bool
    {
        return $user->can('buat reservasi') && $this->milik($user, $reservasi);
    }

    public function lihatBukti(User $user, Reservasi $reservasi): bool
    {
        return $user->can('kelola pembayaran')
            || $this->upload($user, $reservasi);
    }

    private function milik(User $user, Reservasi $reservasi): bool
    {
        return $reservasi->tamu->user_id === $user->id;
    }
}