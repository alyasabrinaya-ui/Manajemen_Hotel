# Review dan verifikasi akhir — ArunaStay

Tanggal pemeriksaan: 23 November 2026

## Ringkasan

Arsip `Manajemen_Hotel.zip` sudah berisi implementasi aplikasi Laravel untuk tema **Sistem Manajemen Hotel dan Reservasi Kamar**. Struktur MVC, migrasi, model, controller, Blade, REST API, autentikasi, pembagian peran, pembayaran manual, operasional kamar, laporan PDF, dokumentasi API, dan pengujian fitur sudah tersedia.

Tidak ditemukan kesalahan sintaks pada file PHP atau JavaScript yang diperiksa. Pemeriksaan runtime Laravel dan build Vite belum dapat dijalankan di lingkungan pemeriksaan ini karena dependensi Composer/NPM belum terpasang, PHP lokal 8.4.24 sedangkan proyek mensyaratkan PHP 8.5, dan ekstensi PDO SQLite/MySQL tidak tersedia. Karena itu, status yang akurat adalah **lulus pemeriksaan sintaks; belum diverifikasi runtime pada lingkungan ini**.

## Pemetaan spesifikasi PBWL

| Kebutuhan pada PDF | Implementasi di proyek | Hasil pemeriksaan |
|---|---|---|
| Pengunjung dapat melihat tipe kamar, harga, fasilitas, dan detail | `KatalogController`, `resources/views/katalog/*` | Ada |
| Registrasi, login, logout, profil, password ter-hash | `AuthController`, `ProfilController`, `User` | Ada |
| Tiga peran: admin, resepsionis, tamu | `RoleSeeder`, Spatie Permission, middleware dan Gate | Ada |
| CRUD tipe kamar dan tarif, termasuk foto | `TipeKamarController`, `TipeKamarRequest` | Ada |
| CRUD kamar, lantai, tipe, status | `KamarController`, `KamarRequest` | Ada |
| Filter tipe, rentang harga, kapasitas, pagination | `KatalogController@index` | Ada |
| Cek ketersediaan berdasar tanggal dan jumlah tamu | `KatalogController@tersedia`, `Kamar::scopeTersediaUntuk` | Ada |
| Reservasi, perhitungan total, validasi jadwal dan kapasitas | `ReservasiRequest`, `ReservasiService` | Ada |
| Pencegahan double booking | Transaksi dan row lock kamar di `ReservasiService` | Ada; perlu pengujian integrasi MySQL untuk race condition |
| Riwayat dan pembatalan reservasi milik tamu sendiri | `ReservasiPolicy`, `ReservasiController` | Ada |
| Reservasi walk-in dan pengelolaan oleh resepsionis | `ReservasiController`, `ReservasiService`, Fetch API | Ada |
| REST API dan konsumsi Fetch API | `Route::apiResource`, `ReservasiResource`, `resources/js/app.js` | Ada |
| Upload dan validasi bukti pembayaran | `PembayaranController`, disk privat | Ada |
| Validasi pembayaran oleh resepsionis | `PembayaranController@verifikasi` | Ada |
| Check-in, check-out, pembersihan kamar | `ReservasiService`, `KamarController@status` | Ada |
| Bukti reservasi/invoice yang dapat dicetak | `reservasi/show.blade.php`, tombol cetak | Ada |
| Dashboard statistik dan laporan periode | `LaporanController` | Ada |
| Ekspor PDF atau Excel | Dompdf melalui route laporan PDF | Ada (PDF) |
| Proteksi XSS, SQL injection, CSRF, IDOR | Blade escaping, Eloquent, CSRF, `ReservasiPolicy` | Ada |
| Skenario pengujian | `tests/Feature/HotelTest.php` | Ada |

## Pemeriksaan teknis yang berhasil dilakukan

- 91 file PHP diperiksa menggunakan `php -l`: **0 kesalahan sintaks**.
- 2 file JavaScript diperiksa menggunakan `node --check`: **0 kesalahan sintaks**.
- Artefak Vite yang sudah ada ditemukan di `public/build/` beserta `manifest.json`.
- Struktur ZIP berhasil diekstrak dan file utama aplikasi dibaca.
- Tidak ditemukan penanda `TODO`, `FIXME`, atau stub implementasi pada sumber PHP, Blade, JavaScript, CSS, dan Markdown yang dipindai.

## Batas verifikasi

Perintah berikut belum berhasil dijalankan di lingkungan ini:

- `php artisan test`: belum dapat dijalankan karena folder `vendor/` tidak tersedia, PHP lokal 8.4.24 tidak memenuhi batas PHP 8.5 pada `composer.json`, dan PDO SQLite/MySQL tidak terpasang.
- `npm run build`: belum dapat dijalankan karena `node_modules/` tidak tersedia dan paket NPM tidak ada di cache offline.

Dokumen `docs/ANALISIS.md` di dalam proyek mencatat hasil pengujian sebelumnya sebanyak 8 tes/115 asersi pada SQLite dan MySQL, serta pengujian browser dan Postman. Catatan tersebut merupakan informasi dari dokumentasi proyek; hasil itu belum direproduksi dalam pemeriksaan ini.

## Cara menjalankan pada komputer pengembang

Prasyarat sesuai konfigurasi proyek: PHP 8.5, Composer 2, Node.js 22.12+, npm, MySQL 8.4, serta ekstensi PHP yang dibutuhkan Laravel dan PDO MySQL. Untuk pengujian SQLite, aktifkan PDO SQLite.

1. Ekstrak ZIP dan masuk ke folder `Manajemen_Hotel`.
2. Buat database MySQL bernama `manajemen_hotel`.
3. Salin `.env.example` menjadi `.env`, lalu sesuaikan kredensial database.
4. Jalankan:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm ci
   npm run build
   php artisan hotel:buat-staf admin
   php artisan serve
   ```

5. Buka URL yang ditampilkan Artisan. Masuk dengan akun admin yang baru dibuat, lalu buat akun resepsionis dari menu **Akun staf**. Tamu dapat mendaftar dari halaman depan.

## Catatan ruang lingkup

Payment gateway, notifikasi email/WhatsApp, promo, rating/ulasan, layanan tambahan, dan multi-cabang tercantum pada PDF sebagai pengembangan lanjutan, sehingga tidak dianggap sebagai kekurangan pada ruang lingkup tugas inti. Pembayaran saat ini menggunakan transfer manual dengan validasi resepsionis; laporan dapat diekspor ke PDF.
