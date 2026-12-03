<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Konfigurasi hotel yang dapat diubah admin dari dashboard.
 * Nilai yang belum diubah admin memakai default di config/hotel.php.
 */
class Pengaturan extends Model
{
    protected $table = 'pengaturans';

    protected $fillable = ['kunci', 'nilai'];

    /** kunci pengaturan => kunci default di config/hotel.php */
    public const DEFAULT = [
        'jam_check_in' => 'hotel.jam_check_in',
        'jam_check_out' => 'hotel.jam_check_out',
        'maks_malam' => 'hotel.maks_malam',
        'sarapan_per_malam' => 'hotel.sarapan_per_malam',
        'batas_bayar_menit' => 'hotel.batas_bayar_menit',
        'batas_bayar_ulang_menit' => 'hotel.batas_bayar_ulang_menit',
        'bank_nama' => 'hotel.bank.name',
        'bank_rekening' => 'hotel.bank.account',
        'bank_pemilik' => 'hotel.bank.holder',
    ];

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    public static function ambil(string $kunci): mixed
    {
        $semua = self::semua();

        if (array_key_exists($kunci, $semua) && $semua[$kunci] !== null && $semua[$kunci] !== '') {
            return $semua[$kunci];
        }

        return config(self::DEFAULT[$kunci] ?? $kunci);
    }

    public static function angka(string $kunci): int
    {
        return (int) self::ambil($kunci);
    }

    /** @return array<string, string|null> */
    public static function semua(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            return self::$cache = Schema::hasTable('pengaturans')
                ? static::query()->pluck('nilai', 'kunci')->all()
                : [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function simpan(array $nilai): void
    {
        foreach ($nilai as $kunci => $isi) {
            if (! array_key_exists($kunci, self::DEFAULT)) {
                continue;
            }

            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $isi]);
        }

        self::lupakan();
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }
}