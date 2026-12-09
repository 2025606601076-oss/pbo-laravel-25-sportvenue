# SportVenue Booking

Sistem reservasi lapangan olahraga untuk futsal, badminton, dan padel. Proyek ini menggunakan Laravel 12, PHP 8.2+, Blade, dan SQLite untuk pengembangan lokal.

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- SQLite dengan ekstensi `pdo_sqlite` aktif

Tailwind CSS untuk halaman awal dimuat melalui CDN sehingga Node.js tidak diperlukan untuk menjalankan aplikasi pada tahap inisialisasi.

## Menjalankan aplikasi

1. Salin `.env.example` menjadi `.env` bila file `.env` belum tersedia.
2. Pasang dependency PHP:

   ```bash
   composer install
   ```

3. Siapkan application key dan database:

   ```bash
   php artisan key:generate
   php artisan migrate
   ```

4. Jalankan server lokal:

   ```bash
   php artisan serve
   ```

5. Buka URL yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

## Konfigurasi lokal

Konfigurasi `.env.example` menggunakan SQLite dan menetapkan nama aplikasi `SportVenue Booking`, timezone `Asia/Jakarta`, serta locale `id`. File `.env` bersifat lokal dan tidak boleh dimasukkan ke Git.

## Struktur domain PBO

- `app/Domain/` — class domain murni.
- `app/Interfaces/` — kontrak interface.
- `app/Traits/` — reusable behavior.
- `app/Exceptions/Domain/` — business exceptions.
- `app/Services/` — orkestrasi domain dan integrasi Laravel.

Namespace di atas dipetakan melalui konfigurasi PSR-4 Composer.
