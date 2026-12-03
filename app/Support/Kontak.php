<?php

namespace App\Support;

/**
 * Aturan kontak tamu: email atau nomor HP boleh salah satu, keduanya boleh
 * diisi sekaligus, tetapi minimal satu wajib terisi.
 */
class Kontak
{
    public const STATUS_PERNIKAHAN = [
        'belum_menikah' => 'Belum Menikah',
        'menikah' => 'Menikah',
        'cerai' => 'Cerai',
    ];

    /** Nomor HP Indonesia dalam format lokal: 08xxxxxxxxxx (9–14 digit). */
    public const REGEX_HP = '/^0[0-9]{8,13}$/';

    /**
     * Seragamkan nomor HP: buang spasi/tanda baca, ubah +62 atau 62 menjadi 0.
     * Nilai kosong menjadi null supaya aturan "salah satu wajib" bekerja.
     */
    public static function normalisasiHp(mixed $nilai): ?string
    {
        $hp = preg_replace('/[\s\-().]/', '', trim((string) $nilai));

        if ($hp === '' || $hp === null) {
            return null;
        }

        return preg_replace('/^(\+62|62)/', '0', $hp);
    }

    public static function normalisasiEmail(mixed $nilai): ?string
    {
        $email = mb_strtolower(trim((string) $nilai));

        return $email === '' ? null : $email;
    }

    /** Bersihkan field kontak pada array input (email, no_hp). */
    public static function bersihkan(array $input): array
    {
        if (array_key_exists('no_hp', $input)) {
            $input['no_hp'] = self::normalisasiHp($input['no_hp']);
        }

        if (array_key_exists('email', $input)) {
            $input['email'] = self::normalisasiEmail($input['email']);
        }

        return $input;
    }

    /**
     * @param  string  $mode  wajib: salah satu wajib | sometimes: hanya divalidasi bila dikirim
     */
    public static function aturan(string $mode = 'wajib'): array
    {
        $email = ['nullable', 'string', 'email:rfc', 'max:255'];
        $hp = ['nullable', 'string', 'regex:'.self::REGEX_HP];

        if ($mode === 'wajib') {
            array_unshift($email, 'required_without:no_hp');
            array_unshift($hp, 'required_without:email');
        } else {
            array_unshift($email, 'sometimes');
            array_unshift($hp, 'sometimes');
        }

        return ['email' => $email, 'no_hp' => $hp];
    }

    public static function aturanStatusPernikahan(bool $wajib = true): array
    {
        return [
            $wajib ? 'required' : 'sometimes',
            'in:'.implode(',', array_keys(self::STATUS_PERNIKAHAN)),
        ];
    }

    public static function pesan(): array
    {
        return [
            'email.required_without' => 'Isi email atau nomor HP (minimal salah satu).',
            'no_hp.required_without' => 'Isi nomor HP atau email (minimal salah satu).',
            'email.email' => 'Format email tidak valid.',
            'no_hp.regex' => 'Format nomor HP tidak valid. Gunakan 08xxxxxxxxxx atau +62xxxxxxxxxx.',
            'status_pernikahan.required' => 'Status pernikahan wajib dipilih.',
            'status_pernikahan.in' => 'Status pernikahan tidak valid. Pilih Belum Menikah, Menikah, atau Cerai.',
        ];
    }

    public static function labelStatus(?string $status): string
    {
        return self::STATUS_PERNIKAHAN[$status] ?? '-';
    }
}