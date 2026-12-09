# Demo & Live Challenge Cheatsheet

## Alur presentasi (±18 menit)

| Waktu | Segmen | Yang ditunjukkan |
|---|---|---|
| 0:00–1:00 | Pembukaan | Identitas proyek, tujuan reservasi, tiga jenis olahraga |
| 1:00–3:00 | Struktur aplikasi | Domain murni, service layer, MVC, database SQLite |
| 3:00–6:00 | Materi PBO | `SportCourt` abstract, child courts, override harga, interface, trait, static/final, custom exception |
| 6:00–9:00 | Login dan role | Login admin/member; jelaskan akses yang dibatasi berdasarkan role |
| 9:00–12:00 | Jadwal dan booking | Matriks harian, cek bentrok, simulasi siang/malam dan aturan weekend |
| 12:00–14:00 | Member rutin | Paket, kuota jam, dan diskon yang masuk ke kalkulasi booking |
| 14:00–16:00 | Pembayaran dan invoice | Submit DP, verifikasi admin/staff, status booking, pelunasan dan print invoice |
| 16:00–17:00 | Dashboard/laporan | KPI, filter laporan, perbandingan okupansi, ekspor CSV |
| 17:00–18:00 | Pengujian dan penutup | Jalankan test, tunjukkan skenario konflik/exception, simpulkan pemetaan 14 materi |

### Persiapan sebelum rekaman

- Jalankan `php artisan migrate:fresh --seed`, lalu `php artisan serve`.
- Login demo menggunakan akun pada README (password `password123`).
- Pastikan tanggal demo masih sesuai data seed atau buat booking pada tanggal mendatang.
- Siapkan terminal untuk menjalankan `php artisan test`.
- Jangan tampilkan `.env`, kredensial pribadi, atau data pengguna nyata saat merekam.

## Skenario Live Challenge

Ubah satu kebutuhan dalam satu waktu, ikuti alur domain → service → validasi/persistensi → UI bila diperlukan, lalu tambahkan/ubah test.

1. **Menambah tipe lapangan `MiniSoccerCourt`**
   - Buat child baru dari `app/Domain/Courts/SportCourt.php` dengan strategi harga/DP/kapasitasnya.
   - Tambahkan pemetaan pada `app/Domain/Courts/SportCourtFactory.php`.
   - Perbarui enum `courts.type` di migration baru (jangan edit migration yang sudah berjalan), FormRequest, pilihan form/controller, label UI, serta seeder jika dibutuhkan.
   - Sesuaikan validasi tipe di service terkait dan tambahkan test untuk factory, harga, dan booking.

2. **Mengubah jam mulai tarif malam**
   - Perbarui `VenuePricingRules::NIGHT_START_HOUR` di `app/Domain/Support/VenuePricingRules.php`.
   - Periksa aturan per tipe di tabel `pricing_rules`, pemetaan `Court::toDomainObject()`, dan seed data agar nilai konfigurasi konsisten.
   - Perbarui test breakdown siang/malam pada `tests/Unit/PboDomainTest.php`.

3. **Menambahkan denda pembatalan**
   - Tentukan aturan dan batas pembatalan pada domain (misalnya policy khusus) sebelum mengubah persistence.
   - Jika perlu menyimpan nilai denda, buat migration baru untuk kolom/riwayat yang sesuai.
   - Terapkan transisi di `app/Services/BookingService.php`, pastikan kuota membership tetap dipulihkan sesuai aturan, lalu tampilkan rincian pada invoice/laporan bila relevan.
   - Tambahkan unit/feature test untuk batas waktu pembatalan, nominal denda, dan perubahan status/kuota.

4. **Menambahkan metode diskon baru**
   - Perbarui aturan pada `app/Domain/Membership/RoutineMemberPlan.php` dan kalkulasi di `app/Domain/Billing/BookingBill.php` tanpa memindahkan logika domain ke controller.
   - Sesuaikan pemetaan data membership pada service/FormRequest bila perlu.
   - Tunjukkan hasilnya pada kalkulator harga dan tambahkan test untuk kuota terpenuhi/tidak terpenuhi.

5. **Menambahkan metode pembayaran baru**
   - Buat migration yang mengubah kolom `payments.payment_method` dengan nilai baru; pertahankan data pada migration produksi.
   - Perbarui validasi `app/Http/Requests/StorePaymentRequest.php`, pilihan pada view pembayaran, dan alur `app/Services/PaymentService.php` jika perilakunya berbeda.
   - Tambahkan feature test submission/verifikasi untuk metode tersebut serta periksa ekspor/laporan jika ditampilkan.

## Perintah cepat

```bash
php artisan route:list
php artisan test
```
