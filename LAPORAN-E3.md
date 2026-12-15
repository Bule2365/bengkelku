# Laporan Epik E3 – Booking dan Jadwal

## Ringkasan (3–5 kalimat)

Epik E3 membangun sistem booking dan jadwal sebagai fondasi untuk check-in dan WO. Ditambahkan endpoint publik untuk daftar slot (A1) yang menghormati jam buka, kalender bisnis, dan kapasitas; endpoint booking publik (A2) dengan perlindungan CAPTCHA, honeypot, rate limiting per IP/telepon, dan Idempotency-Key. Halaman publik PUB-01–03 dan manajemen booking admin BKG-01–03 dengan transisi status sesuai mesin status. Penjadwal otomatis membatalkan Pending kedaluwarsa setiap 5 menit (A15).

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-BKG-01 | Selesai | PublicServiceController slots, form booking publik, halaman konfirmasi |
| FR-BKG-02 | Selesai | BookingController store (admin buat booking langsung Confirmed) |
| FR-BKG-03 | Selesai | BookingController transition (konfirmasi, batalkan, jadwal ulang, no-show) |
| FR-BKG-04 | Selesai | Kapasitas slot lewat fn_slot_load + advisory lock di database |
| FR-BKG-05 | Selesai | Settings (weeklyHours, capacityMaxPerSlot, capacitySlotMinutes) dari E1 |
| FR-BKG-06 | Selesai | BookingController index (daftar booking dengan filter) |
| FR-BKG-07 | Selesai | Transisi no-show, tombol aktif setelah toleransi |
| FR-BKG-09 | Selesai | status_history tercatat otomatis via trigger database |
| FR-BKG-10 | Selesai | CaptchaVerifier, honeypot, rate limiting, max pending per phone |
| FR-SET-03 | Selesai | public.whatsapp_number ditampilkan di halaman publik |

## Yang berubah (file/modul utama, migrasi baru, rute baru)

**Baru:**
- `database/migrations/2026_12_14_000000_add_idempotency_keys.php` – tabel idempotency_keys
- `app/Support/Captcha/CaptchaVerifier.php` – interface verifikasi CAPTCHA
- `app/Support/Captcha/LocalCaptchaVerifier.php` – implementasi lokal (dev/tes)
- `app/Console/Commands/ExpirePendingBookings.php` – perintah expire Pending kedaluwarsa (A15)
- `app/Http/Controllers/Booking/BookingController.php` – admin CRUD dan transisi booking
- `app/Http/Controllers/Public/PublicBookingController.php` – diperluas: slots + store dengan semua perlindungan
- `app/Http/Controllers/Public/PublicServiceController.php` – diperluas: slots (A1) + index (PUB-01)
- `resources/views/public/booking.blade.php` – PUB-02 form booking
- `resources/views/public/booking_confirm.blade.php` – PUB-03 konfirmasi booking
- `resources/views/booking/{index,create,show}.blade.php` – BKG-01, BKG-02, BKG-03
- `tests/Feature/BookingTest.php` – tes CaptchaVerifier, Settings slot/kapasitas

**Diubah:**
- `routes/web.php` – rute publik dan protected booking
- `routes/console.php` – daftar command (auto-discovered)
- `bootstrap/app.php` – jadwal expire-pending-bookings setiap 5 menit
- `app/Providers/AppServiceProvider.php` – binding CaptchaVerifier
- `resources/views/components/layout.blade.php` – menu Booking
- `docs/DECISIONS-LOG.md` – keputusan agen E3

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], hasil: bersih)
- **Pest**: 15 tes lulus (non-DB). Tes tergantung PostgreSQL tidak dapat dijalankan secara lokal karena `pdo_pgsql` tidak tersedia. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline tidak diubah.

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **Captcha**: Interface + implementasi lokal yang terima semua token non-kosong, siap diganti dengan Cloudflare Turnstile.
2. **Rate limiting**: Laravel RateLimiter per IP dan per nomor telepon yang dinormalisasi.
3. **Honeypot**: Field tersembunyi yang harus kosong untuk manusia.
4. **Idempotency**: Tabel idempotency_keys untuk mencegah booking ganda.
5. **Scheduler**: Command bengkel:expire-pending-bookings, dijadwalkan setiap 5 menit.
6. **Public booking**: Tidak membuat pelanggan/kendaraan saat Pending, hanya contact_*.
7. **Cabang hardcoded**: 000...0001 untuk MVP satu cabang.
8. **Logika di Controller**: Mengikuti pola E0/E1/E2 (belum ada direktori Actions).

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Tes integrasi dan verify-db.sh tidak dapat dijalankan secara lokal.
2. **A3 Konfirmasi Pending**: Dialog pencocokan pelanggan/kendaraan saat konfirmasi belum ada UI terpisah (digabung dalam BookingController show/transition).
3. **PUB-02 JavaScript**: Sederhana, menggunakan fetch API; CAPTCHA token menggunakan dummy untuk development.
4. **Tidak ada direktori Actions**: Logika masih di Controller.
5. **BKG-01 Jadwal harian/mingguan**: Hanya daftar booking, belum ada grid visual kapasitas.

## Saran di luar lingkup (tidak dikerjakan)

- Notifikasi otomatis (WhatsApp/email) saat booking dikonfirmasi
- OTP nomor HP untuk verifikasi pelanggan
- Grid jadwal visual harian/mingguan
- Cloudflare Turnstile implementasi produksi

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0), E1, E2, E3 telah dijalankan.
2. Login sebagai Owner atau Admin.
3. Buka `http://localhost:8000/bookings` untuk daftar booking.
4. Klik "Buat Booking" untuk membuat booking admin (langsung Confirmed).
5. Klik booking untuk lihat detail, ubah jadwal, atau transisi status (konfirmasi, batalkan, no-show).
6. Buka `http://localhost:8000/booking` tanpa login untuk halaman booking publik.
7. Isi form booking publik, pilih layanan dan slot, ajukan → akan diarahkan ke halaman konfirmasi dengan nomor booking.
8. Coba buat booking dengan data yang sama (idempotency key berbeda) → boleh; dengan idempotency key sama → respons sama.
9. Jalankan `php artisan bengkel:expire-pending-bookings` untuk membatalkan Pending kedaluwarsa.
10. Coba akses endpoint publik tanpa login → harus bekerja (tanpa autentikasi).
