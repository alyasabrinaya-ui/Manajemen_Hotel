# ArunaStay

Proyek akhir PBWL untuk katalog kamar, pemesanan, operasional resepsionis, dan pelaporan admin. Proyek menggunakan Laravel 13, Breeze (scaffold Blade dengan login yang dibatasi percobaannya), Spatie Laravel Permission, MySQL, Blade, Vite, dan Fetch API.

## Menjalankan proyek

Prasyarat: PHP 8.5 dengan ekstensi standar Laravel termasuk PDO MySQL, Composer 2, Node.js 22.12+ dan npm, serta MySQL 8.4. Untuk pengujian dengan SQLite, aktifkan juga ekstensi PDO SQLite.

1. Ekstrak ZIP dan masuk ke direktori `Manajemen_Hotel`.
2. Buat database MySQL kosong `manajemen_hotel` beserta akun database. Salin `.env.example` ke `.env` lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. Jalankan perintah berikut.

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm ci
   npm run build
   php artisan hotel:buat-staf admin
   php artisan serve
   ```

4. Buka alamat yang ditampilkan oleh Artisan (umumnya `http://127.0.0.1:8000`). Masuk sebagai admin menggunakan akun yang baru dibuat, lalu buat akun resepsionis di **Dashboard → Akun staf**. Tamu mendaftar dari katalog.

Untuk database yang sudah ada, jalankan `php artisan migrate` lalu `php artisan db:seed` agar enam tipe kamar tambahan dan inventaris contohnya ditambahkan. Seeder menggunakan `updateOrCreate`, sehingga tidak perlu menghapus database.

Seeder membuat 13 tipe kamar dan 32 kamar contoh serta hak akses. Beranda menampilkan maksimal 9 tipe kamar per halaman; seluruh tipe dapat dijelajahi melalui pagination. Kata sandi staf dimasukkan secara tersembunyi. Untuk membuat kedua akun staf dari terminal sekaligus, jalankan `php artisan db:seed --class=StafSeeder` pada basis data yang belum memiliki kedua akun tersebut, sebagai alternatif perintah pembuatan akun tunggal. Untuk SQLite lokal, buat berkas kosong `database/database.sqlite`, set `DB_CONNECTION=sqlite`, dan hapus baris `DB_DATABASE` dari `.env` sebelum migrasi.

## Alur penggunaan

- **Pengunjung** dapat memfilter katalog berdasarkan tipe, harga, dan kapasitas serta membuka detail kamar.
- **Tamu** dapat mencari kamar berdasarkan tanggal, memesan, melihat tagihan, mengunggah bukti transfer, mencetak bukti reservasi, dan membatalkan reservasi milik sendiri sebelum check-in.
- **Resepsionis** memproses reservasi dan walk-in, memeriksa bukti transfer, mencatat pembayaran tunai walk-in, melakukan check-in dan check-out, serta menandai kamar selesai dibersihkan.
- **Admin** mengelola tipe, tarif, inventaris, dan akun staf. Admin dapat melihat dashboard serta mengekspor laporan periode sebagai PDF.

Pembayaran transfer dicatat secara manual. Isi `HOTEL_BANK_NAME`, `HOTEL_BANK_ACCOUNT`, dan `HOTEL_BANK_HOLDER` di `.env` untuk menampilkan rekening di detail reservasi. Tanggal check-out menjadi batas akhir pemakaian kamar. Ketersediaan hari ini juga mempertimbangkan status fisik kamar. Penentuan pengembalian dana atas pembayaran yang sudah valid mengikuti kebijakan hotel. Laporan mencatat pembayaran valid sebagai penerimaan bruto.

Untuk produksi, arahkan document root ke `public/`, gunakan HTTPS, tetapkan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` dan `APP_URL` ke alamat HTTPS. Simpan bukti transfer pada disk privat. Pastikan batas unggah PHP menerima berkas hingga 5 MB.

## API dan pengujian

Endpoint tersedia di `/api/reservasi` dengan autentikasi sesi. Kirim header `Accept: application/json` dan sertakan token CSRF pada permintaan yang mengubah data. `DELETE` membatalkan reservasi sambil mempertahankan riwayat.

- [Analisis awal, ERD, pemetaan spesifikasi, dan skenario uji](docs/ANALISIS.md)
- [Verifikasi akhir terhadap spesifikasi PBWL](docs/VERIFIKASI_AKHIR.md)
- [Koleksi Postman](docs/Reservasi.postman_collection.json). Impor koleksi, isi `base_url`, `staff_email`, `staff_password` dan `kamar_id` untuk kamar kosong, lalu jalankan pada database demo. Koleksi membuat satu reservasi walk-in dan membatalkannya pada akhir alur.
- Jalankan `php artisan test` untuk menguji aplikasi dengan database SQLite in-memory. Untuk MySQL, set variabel `DB_CONNECTION=mysql` dan `DB_DATABASE` ke basis data pengujian terpisah, beserta pengaturan koneksinya.

Foto contoh katalog: [area hotel](https://images.unsplash.com/photo-1571896349842-33c89424de2d), [Standard](https://images.unsplash.com/photo-1618773928121-c32242e63f39), [Deluxe](https://images.unsplash.com/photo-1566665797739-1674de7a421a), dan [Suite](https://images.unsplash.com/photo-1611892440504-42a792e24d32).
