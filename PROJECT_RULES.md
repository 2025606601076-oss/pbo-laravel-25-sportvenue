# Aturan Proyek

## Identitas dan Studi Kasus

- Repository: `pbo-laravel-25-sportvenue`
- Judul: Sistem Reservasi Lapangan Olahraga (Futsal / Badminton / Padel)
- Fitur wajib:
  1. Manajemen lapangan futsal, badminton, dan padel.
  2. Pengelolaan jadwal serta pengecekan bentrok untuk mencegah double booking.
  3. Kalkulasi tarif dinamis siang/malam dan weekday/weekend.
  4. Manajemen member rutin, jadwal tetap/paket berlangganan, dan diskon khusus.
  5. Pembayaran DP dan pelunasan, status verifikasi, serta invoice.

## Standar Arsitektur dan Kode

- Ikuti PSR-12, Clean Code, `declare(strict_types=1);`, pemisahan tanggung jawab, thin controller, fat service, dan domain OOP murni.
- Implementasikan seluruh materi PBO dalam alur bisnis nyata, bukan class dummy:
  - Class dan object: minimal 5 custom class di `app/Domain/`.
  - Property dan method fungsional.
  - Constructor dengan parameter wajib dan destructor.
  - Encapsulation dengan property private/protected serta getter/setter tervalidasi.
  - Inheritance: abstract parent `SportCourt` dengan child `FutsalCourt`, `BadmintonCourt`, dan `PadelCourt`.
  - Polymorphism melalui override dengan perilaku/perhitungan berbeda per jenis lapangan.
  - Abstraction melalui abstract class `SportCourt` dan abstract methods.
  - Interface di `app/Interfaces/`, termasuk `DynamicPricingInterface`.
  - Static, final, dan trait yang benar-benar digunakan; trait berada di `app/Traits/`.
  - Exception handling melalui custom exceptions di `app/Exceptions/` dan try-catch terstruktur.
  - Relasi objek/database: minimal 5 tabel dan 3 relasi Eloquent.
  - Integrasi MVC Laravel: Auth, role, dashboard, minimal 4 CRUD, validasi, filter, pencarian, dan laporan.
  - Unit test, feature test, dan README lengkap.

## Alur Pengerjaan

- Kerjakan hanya tahap yang sedang diminta; jangan melompati tahap.
- Setelah tiap tahap, sampaikan ringkasan file yang dibuat/diubah, perintah verifikasi, dan rekomendasi perintah `git add` serta `git commit` bertahap.
