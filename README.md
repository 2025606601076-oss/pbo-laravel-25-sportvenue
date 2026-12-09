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
   php artisan storage:link
   ```

4. Jalankan server lokal:

   ```bash
   php artisan serve
   ```

5. Buka URL yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

## Konfigurasi lokal

Konfigurasi `.env.example` menggunakan SQLite dan menetapkan nama aplikasi `SportVenue Booking`, timezone `Asia/Jakarta`, serta locale `id`. File `.env` bersifat lokal dan tidak boleh dimasukkan ke Git.

Seeder demo membuat akun `admin@sportvenue.test`, `staff@sportvenue.test`, dan `member1@sportvenue.test` hingga `member3@sportvenue.test`. Password awal seluruh akun demo adalah `password123`; ganti password tersebut sebelum aplikasi digunakan di lingkungan bersama atau produksi.

## Struktur domain PBO

- `app/Domain/` — class domain murni.
- `app/Interfaces/` — kontrak interface.
- `app/Traits/` — reusable behavior.
- `app/Exceptions/Domain/` — business exceptions.
- `app/Services/` — orkestrasi domain dan integrasi Laravel.

Namespace di atas dipetakan melalui konfigurasi PSR-4 Composer.

## Aturan harga domain (default)

Nilai berikut merupakan asumsi awal karena tarif khusus belum ditetapkan:

- Futsal: multiplier lantai vinyl `1.15`, sintetis `1.10`, interlock `1.00`; biaya lampu malam Rp25.000 per jam; surcharge akhir pekan 15%.
- Badminton: tarif malam mendapat pengurangan 10% dari tarif malam dasar; sesi minimal 3 jam mendapat diskon tambahan 10%.
- Padel: prime time pukul 18:00–22:00 memakai multiplier `1.25`; lapangan indoor dikenai biaya AC Rp30.000 per jam.
- Member rutin: Silver diskon 5%/kuota 8 jam, Gold 10%/16 jam, dan Platinum 15%/32 jam per bulan.

Nilai tersebut terpusat di class domain atau dapat disesuaikan melalui constructor/setter terkait. `BookingBill` menghitung DP minimum berdasarkan jenis lapangan dan tidak mengubah kuota; `BookingService` mengonsumsi kuota saat booking dibuat dan mengembalikannya ketika booking dibatalkan.

## Kontrak dan exception domain

- `DynamicPricingInterface` digunakan oleh `SportCourt`; rincian harga memisahkan jam/biaya siang dan malam.
- `DownPaymentCalculableInterface` digunakan oleh `BookingBill`; pembayaran di bawah DP minimum menghasilkan domain exception.
- `VenuePricingRules` memusatkan jam operasional, awal tarif malam, jam prime time, dan klasifikasi weekend.
- Exception bisnis menggunakan `SportVenueException` beserta error code dan context terstruktur.
- Trait format rupiah/jam digunakan di ringkasan invoice dan jadwal; trait kode booking menghasilkan referensi `SV-{jenis}-{tanggal}-{suffix}`.

## Service layer

- `BookingService` memeriksa bentrok terhadap booking `pending`/`confirmed`, menghitung harga lewat domain, menyimpan booking secara transaksional, dan mengonsumsi kuota membership. Grid jadwal mengembalikan slot per jam pukul 06:00–23:00.
- `PaymentService` menerima `dp`, `settlement`, atau `full`; bukti unggahan opsional disimpan pada disk `public` di `payment-proofs/`. Pembayaran tetap `pending` sampai diverifikasi admin/staff aktif. Pelunasan harus tepat sama dengan sisa tagihan.
- `ReportService::getDashboardMetrics($startDate, $endDate, $courtType)` menghitung pendapatan dari pembayaran berstatus `verified` dengan tanggal `paid_at` dalam rentang laporan. Okupansi memakai booking `pending`, `confirmed`, dan `completed` pada lapangan aktif; kapasitas siang 06:00–17:00 dan malam 17:00–23:00. Membership aktif dihitung pada tanggal akhir rentang, sedangkan daftar booking hari ini mengikuti tanggal lokal aplikasi.
- Service meneruskan `SportVenueException` dan turunannya agar controller dapat mengubahnya menjadi flash error tanpa menelan kegagalan domain.

## Pengujian

```bash
php artisan test
```

## Antarmuka dan akun demo

- Admin/staff dapat mengelola lapangan, status reservasi, paket member, pembayaran, dan laporan; member hanya dapat mengakses reservasi, paket, pembayaran, serta invoice miliknya.
- Akun demo dari `php artisan db:seed --class=SportVenueDemoSeeder`: `admin@sportvenue.test`, `staff@sportvenue.test`, dan `member1@sportvenue.test` hingga `member3@sportvenue.test`; kata sandi awal `password123`.
- Unggahan bukti pembayaran dan foto lapangan memakai disk `public`; jalankan `php artisan storage:link` agar berkas dapat dilihat dari browser.
- Login/register, halaman CRUD, simulasi tarif JSON, verifikasi DP/pelunasan, invoice cetak, dan ekspor laporan CSV dilindungi autentikasi serta role sesuai kebutuhannya.
- Gunakan `php artisan route:list -v` untuk meninjau middleware tiap route. Verifikasi lintas role dan alur booking hingga invoice dijalankan oleh `php artisan test`.
