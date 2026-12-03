# Analisis dan skenario uji PBWL

Arsip awal menyediakan migrasi, relasi Eloquent, seed tipe/kamar/peran, serta registrasi dan login dasar. Beranda masih halaman standar Laravel. Rute dan antarmuka pemesanan, pembayaran, operasional, inventaris, dan laporan ditambahkan menggunakan skema proyek tersebut. Basis data SQLite dalam arsip awal berisi tiga migrasi standar Laravel dan belum memuat data operasional.

## ERD

```mermaid
erDiagram
    USERS o|--o| TAMUS : profil
    TIPE_KAMARS ||--o{ KAMARS : mempunyai
    KAMARS ||--o{ RESERVASIS : dijadwalkan
    TAMUS ||--o{ RESERVASIS : memesan
    RESERVASIS ||--o| PEMBAYARANS : dibayar
    USERS {
        bigint id PK
        string name
        string email UK
        string password
    }
    TIPE_KAMARS {
        bigint id PK
        string nama_tipe
        decimal harga_per_malam
        int kapasitas
        text fasilitas
        string foto
    }
    KAMARS {
        bigint id PK
        bigint tipe_kamar_id FK
        string nomor_kamar UK
        int lantai
        string status
    }
    TAMUS {
        bigint id PK
        bigint user_id FK
        string nama
        string no_identitas
        string no_hp
        string email
    }
    RESERVASIS {
        bigint id PK
        bigint tamu_id FK
        bigint kamar_id FK
        string kode_reservasi UK
        date tanggal_check_in
        date tanggal_check_out
        int jumlah_tamu
        decimal total_harga
        string status
    }
    PEMBAYARANS {
        bigint id PK
        bigint reservasi_id FK,UK
        decimal nominal
        string metode
        string bukti_bayar
        string status
        datetime tanggal_bayar
    }
```

Untuk walk-in, `tamus.user_id` boleh kosong. Role dan permission tersimpan di tabel Spatie. Bukti transfer disimpan pada disk privat dan diunduh melalui rute yang dilindungi policy.

## Pemetaan praktikum

| Modul | Implementasi |
|---|---|
| Routing, MVC, Blade | Rute bernama, controller terpisah, layout, komponen kartu dengan slot, aset Vite. |
| Database dan Eloquent | Migrasi, relasi, factory, serta seeder tipe, kamar, peran, dan staf interaktif. |
| CRUD dan validasi | Resource controller, Form Request, validasi tanggal/kapasitas, penyaringan, pagination dan pesan kesalahan. |
| RESTful API | API Resource dan Fetch untuk baca, tambah, ubah dan batal. Koleksi Postman menguji sesi serta respons API. |
| Autentikasi dan RBAC | Scaffold login Breeze, pendaftaran tamu, Spatie, middleware, `@role` dan `@can`. |
| Keamanan | Blade escaping, parameter binding, CSRF, policy kepemilikan, Gate inventaris/tarif, unduhan bukti privat, dan konfigurasi produksi. |

## Skenario pengujian

| Peran | Skenario | Hasil yang diperiksa | Verifikasi |
|---|---|---|---|
| Pengunjung | Buka katalog dan detail, buka halaman ketersediaan | Katalog terbuka, ketersediaan mengarahkan ke login | PHPUnit, Chromium |
| Pengunjung | Registrasi menyertakan peran admin | Akun mendapat peran tamu dan password tersimpan sebagai hash | PHPUnit |
| Tamu | Reservasi tanggal terbalik, melebihi kapasitas, atau kamar bentrok | Permintaan ditolak dengan pesan validasi | PHPUnit |
| Tamu | Kirim dua pesanan bersamaan untuk kamar dan tanggal yang sama | Satu pesanan berhasil dan pesanan lain ditolak karena bentrok | MySQL 8.4.10, dua proses |
| Tamu | Pesan mulai tepat pada tanggal check-out sebelumnya | Reservasi diterima | PHPUnit |
| Tamu | Buka daftar, detail, bukti, atau batalkan reservasi orang lain | Daftar tersaring dan aksi ke data orang lain ditolak | PHPUnit |
| Tamu | Pesan dan batalkan reservasi milik sendiri | Biaya dihitung server, perubahan muncul tanpa muat ulang | PHPUnit, Chromium |
| Resepsionis | Tolak bukti, tamu kirim ulang, lalu setujui | Bukti lama terhapus, versi lama tidak dapat divalidasi, reservasi dikonfirmasi | PHPUnit |
| Resepsionis | Tambah dan ubah walk-in, catat tunai, check-in dan check-out | Data muncul tanpa muat ulang, status kamar berubah sesuai alur | PHPUnit, Chromium, Newman untuk CRUD |
| Resepsionis | Setelah check-out, tandai kamar tersedia | Status berubah dari dibersihkan menjadi tersedia | PHPUnit |
| Admin | Ubah tipe/tarif, kelola kamar dan buat staf | Perubahan tersimpan, tipe yang dipakai kamar terlindungi | PHPUnit |
| Admin | Filter laporan dan unduh PDF | Ringkasan memakai pembayaran valid dan unduhan berformat PDF | PHPUnit |

Perhitungan bentrok memakai interval tanggal `[check-in, check-out)`. Transaksi mengunci baris kamar di MySQL saat menyimpan sebelum memeriksa bentrok. Reservasi terkonfirmasi mempertahankan nominal yang sudah dibayar. Okupansi dashboard menggunakan kamar terisi dibagi kamar operasional (seluruh kamar selain status perawatan). Laporan reservasi menggunakan tanggal check-in terjadwal, sementara laporan pendapatan menggunakan tanggal verifikasi pembayaran.

Hasil akhir: 8 tes dengan 115 asersi lulus pada SQLite dan MySQL 8.4.10. Chromium menguji alur tamu dan resepsionis. Newman menjalankan 9 permintaan dengan 17 asersi lulus.
