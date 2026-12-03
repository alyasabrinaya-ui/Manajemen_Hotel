<?php

return [
    'nama' => 'ArunaStay',
    'tagline' => 'Nyaman seperti di rumah.',

    // Ketentuan menginap
    'jam_check_in' => '14:00',
    'jam_check_out' => '12:00',
    'maks_malam' => 30,

    // Batas waktu pembayaran (menit) sejak reservasi dibuat, dan perpanjangan
    // setelah resepsionis menolak bukti bayar agar tamu bisa mengunggah ulang.
    'batas_bayar_menit' => (int) env('HOTEL_BATAS_BAYAR_MENIT', 120),
    'batas_bayar_ulang_menit' => (int) env('HOTEL_BATAS_BAYAR_ULANG_MENIT', 120),

    // Kalender ketersediaan: tanggal terjauh yang bisa dipesan (hari dari hari ini).
    'kalender_maks_hari' => 365,

    // Biaya tambahan per malam (rupiah)
    'sarapan_per_malam' => (int) env('HOTEL_SARAPAN_PER_MALAM', 100000),

    // Disk penyimpanan file (diganti saat deployment, Langkah 12)
    'disk_bukti' => env('BUKTI_DISK', 'local'),
    'disk_foto' => env('FOTO_DISK', 'public'),

    'bank' => [
        'name' => env('HOTEL_BANK_NAME'),
        'account' => env('HOTEL_BANK_ACCOUNT'),
        'holder' => env('HOTEL_BANK_HOLDER'),
    ],

    'kontak' => [
        'whatsapp' => env('HOTEL_WHATSAPP', '6281234567890'),
        'whatsapp_tampil' => env('HOTEL_WHATSAPP_TAMPIL', '+62 812-3456-7890'),
        'telepon' => env('HOTEL_TELEPON', '(021) 555-0192'),
        'email' => env('HOTEL_EMAIL', 'reservasi@arunastay.id'),
        'alamat' => env('HOTEL_ALAMAT', 'Jl. Melati Raya No. 48, Menteng, Jakarta Pusat'),
    ],
];