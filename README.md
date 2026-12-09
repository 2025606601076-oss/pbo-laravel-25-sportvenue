# SportVenue Booking

## Identitas Proyek

- **Nama:** Muhammad Sihabudin
- **No. Urut:** 25
- **Repo:** `pbo-laravel-25-sportvenue`
- **Judul aplikasi:** Sistem Reservasi Lapangan Olahraga (Futsal / Badminton / Padel)
- **Stack:** Laravel 12, PHP 8.2+, SQLite, Blade, Tailwind CSS CDN

SportVenue Booking adalah aplikasi reservasi lapangan olahraga dengan domain bisnis PHP OOP yang dipisahkan dari Eloquent. Service layer menghubungkan objek domain dengan database, sedangkan controller bertanggung jawab pada alur HTTP dan tampilan.

## Fitur

### Fitur utama

- Manajemen lapangan futsal, badminton, dan padel.
- Pengecekan jadwal operasional 06:00–23:00 dan pencegahan double booking.
- Tarif siang/malam, aturan akhir pekan, serta kalkulasi harga sesuai tipe lapangan.
- Paket member rutin dengan diskon dan kuota pemakaian.
- Pembayaran DP/pelunasan dengan status verifikasi, invoice, dan sisa tagihan.
- Hak akses admin, staff, dan member.
- Dashboard, laporan rentang tanggal/jenis lapangan, serta ekspor CSV.

### Fitur pembeda

- Matriks jadwal harian per lapangan dengan ketersediaan per jam.
- Kalkulator tarif dinamis yang menampilkan breakdown siang/malam, diskon, total, dan minimum DP.
- Invoice digital yang dapat dicetak.
- Pemodelan aturan harga sebagai objek domain murni, termasuk perilaku khusus tiap jenis lapangan.

## Pemetaan 14 Materi PBO

| Pertemuan | Materi PBO | Implementasi di Proyek | Lokasi File & Class/Method |
|---|---|---|---|
| 1 | Inisialisasi struktur dan integrasi project | Struktur Laravel, konfigurasi Composer/PSR-4, dan pemisahan folder Domain, Interfaces, Traits, Exceptions, Services | `composer.json`, `PROJECT_RULES.md`, `app/Domain/`, `app/Interfaces/`, `app/Traits/`, `app/Services/` |
| 2 | Class & Object | Objek lapangan, slot waktu, paket member, dan tagihan dibuat serta dipakai dalam alur booking | `app/Domain/Courts/SportCourt.php`, `app/Domain/Schedule/TimeSlotRange.php`, `app/Domain/Membership/RoutineMemberPlan.php`, `app/Domain/Billing/BookingBill.php` |
| 3 | Property & Method | Properti domain menyimpan data lapangan/biaya; getter, setter, dan method menghitung harga atau kuota | `SportCourt::__construct()`, `SportCourt::getName()`, `SportCourt::setBaseDayRate()`, `RoutineMemberPlan::calculateMemberDiscount()` |
| 4 | Constructor & Destructor | Constructor membentuk objek domain tervalidasi; destructor dapat merekam lifecycle saat debug diaktifkan | `app/Domain/Courts/SportCourt.php` — `__construct()`, `__destruct()` |
| 5 | Encapsulation | State objek privat dan diubah lewat setter yang memvalidasi nilai | `app/Domain/Courts/SportCourt.php`, `app/Domain/Membership/RoutineMemberPlan.php` |
| 6 | Inheritance | Tiga jenis lapangan mewarisi state dan perilaku bersama dari parent | `app/Domain/Courts/FutsalCourt.php`, `app/Domain/Courts/BadmintonCourt.php`, `app/Domain/Courts/PadelCourt.php` |
| 7 | Polymorphism | Pemanggilan `calculateSessionPrice()` pada tipe `SportCourt` menghasilkan strategi harga berbeda | `FutsalCourt::calculateSessionPrice()`, `BadmintonCourt::calculateSessionPrice()`, `PadelCourt::calculateSessionPrice()` |
| 8 | Abstraction | `SportCourt` abstrak menetapkan kontrak tipe lapangan, harga, DP minimum, dan kapasitas | `app/Domain/Courts/SportCourt.php` — `abstract class SportCourt` |
| 9 | Interface | Kontrak harga dinamis dan kalkulasi DP diterapkan pada objek domain | `app/Interfaces/DynamicPricingInterface.php`, `app/Interfaces/DownPaymentCalculableInterface.php`, `SportCourt`, `BookingBill` |
| 10 | Static, Final, dan Trait | Aturan venue bersifat final dan static; class lapangan memiliki identifier final; trait berbagi formatter dan generator kode | `app/Domain/Support/VenuePricingRules.php`, `SportCourt::getCourtIdentifier()`, `app/Traits/FormatsCurrencyAndTimeTrait.php`, `app/Traits/GeneratesBookingCodeTrait.php` |
| 11 | Custom Exception | Exception bisnis membawa kode dan context; service/controller menangani konflik, jam invalid, lapangan nonaktif, dan DP kurang | `app/Exceptions/Domain/`, `app/Services/BookingService.php`, `app/Services/PaymentService.php` |
| 12 | Relasi objek dan database | Enam tabel inti, foreign key, relasi Eloquent, dan konversi Court ke domain object | `database/migrations/`, `app/Models/User.php`, `app/Models/Court.php`, `app/Models/Membership.php`, `app/Models/Booking.php`, `app/Models/Payment.php`; `Court::toDomainObject()` |
| 13 | MVC dan integrasi Laravel | Auth/RBAC, FormRequest, CRUD, service layer, dashboard, booking, pembayaran, invoice, serta laporan | `routes/web.php`, `app/Http/Controllers/`, `app/Http/Requests/`, `app/Services/`, `resources/views/` |
| 14 | Testing dan dokumentasi | Unit/feature tests memverifikasi aturan domain dan workflow; panduan teknis serta demo tersedia | `tests/Unit/PboDomainTest.php`, `tests/Feature/BookingWorkflowTest.php`, `tests/Feature/ServiceLayerTest.php`, `README.md`, `DEMO_CHEATSHEET.md` |

## ERD

Diagram berikut menunjukkan enam tabel inti. `pricing_rules.court_type` berelasi secara logis dengan `courts.type` (bukan foreign key fisik); satu aturan tarif per tipe lapangan berlaku untuk lapangan-lapangan bertipe tersebut.

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : creates
    USERS ||--o{ MEMBERSHIPS : owns
    USERS ||--o{ PAYMENTS : verifies
    COURTS ||--o{ BOOKINGS : reserved_for
    COURTS ||--o{ MEMBERSHIPS : applies_to
    MEMBERSHIPS ||--o{ BOOKINGS : discounts
    BOOKINGS ||--o{ PAYMENTS : receives
    PRICING_RULES ||--o{ COURTS : "court_type (logical)"

    USERS {
        bigint id PK
        string role
        string email
    }
    COURTS {
        bigint id PK
        string code UK
        string type
        decimal base_day_rate
        decimal base_night_rate
    }
    PRICING_RULES {
        bigint id PK
        string court_type UK
        tinyint night_start_hour
        decimal weekend_surcharge_percent
    }
    MEMBERSHIPS {
        bigint id PK
        bigint user_id FK
        bigint court_id FK
        string plan_name
        smallint monthly_quota_hours
    }
    BOOKINGS {
        bigint id PK
        bigint user_id FK
        bigint court_id FK
        bigint membership_id FK
        string booking_code UK
        date booking_date
        string booking_status
    }
    PAYMENTS {
        bigint id PK
        bigint booking_id FK
        bigint verified_by FK
        string payment_type
        decimal amount
        string status
    }
```

## Instalasi

### Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi Laravel yang diperlukan.
- Composer.
- SQLite (driver PHP `pdo_sqlite` aktif).

### Menjalankan secara lokal

Ganti `<USERNAME>` dengan pemilik repository GitHub:

```bash
git clone https://github.com/<USERNAME>/pbo-laravel-25-sportvenue.git
cd pbo-laravel-25-sportvenue
composer install
```

Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`). Konfigurasi default memakai SQLite, `APP_NAME="SportVenue Booking"`, zona waktu `Asia/Jakarta`, dan locale `id`.

Pastikan file database `database/database.sqlite` tersedia jika belum ada (PowerShell: `New-Item -ItemType File database\database.sqlite`). Kemudian jalankan:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`. Tailwind dimuat dari CDN, sehingga instalasi Node.js tidak diperlukan untuk menjalankan UI. Untuk mengulang database demo dari awal, jalankan `php artisan migrate:fresh --seed`.

### Akun demo

Semua akun demo menggunakan password **`password123`**.

| Role | Email |
|---|---|
| Admin | `admin@sportvenue.test` |
| Staff | `staff@sportvenue.test` |
| Member | `member1@sportvenue.test` |
| Member | `member2@sportvenue.test` |
| Member | `member3@sportvenue.test` |

Jangan gunakan kredensial demo ini di lingkungan produksi.

## Testing

Jalankan semua unit dan feature tests:

```bash
php artisan test
```

Test menggunakan SQLite in-memory sesuai konfigurasi `phpunit.xml`, termasuk pengujian domain OOP, konflik jadwal, pembatasan role, pembayaran, dan verifikasi.

## Screenshot Aplikasi

Tambahkan screenshot halaman utama, dashboard, matriks jadwal, kalkulator tarif, dan invoice pada bagian ini sebelum publikasi.

## Video Demo YouTube

Tautan video demo 15–20 menit: **[isi URL video YouTube di sini]**.

Panduan urutan presentasi dan skenario Live Challenge tersedia di [DEMO_CHEATSHEET.md](./DEMO_CHEATSHEET.md).
