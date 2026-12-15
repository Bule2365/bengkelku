# Laporan Epik E1 – Pengaturan dan Katalog

## Ringkasan (3–5 kalimat)

Epik E1 membangun manajemen pengaturan bengkel dan katalog layanan sebagai fondasi untuk E2–E9. Ditambahkan kunci pengaturan `workshop_settings` E1 (jam buka mingguan, templat inspeksi, WhatsApp publik, maksimal booking pending per telepon) lewat migrasi baru yang idempoten. Kelas `Settings` menyediakan pembaca bertipe dengan cache per request dan default aman. Katalog layanan (`services`) dengan CRUD lengkap, kode unik per cabang, dan alur persetujuan perubahan harga oleh non-Owner lewat `approval_requests (price_change)`. Semua perubahan lewat `DbContext` dan otorisasi per `role_permissions` dengan restriction `price_change_needs_owner`.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-SET-01 | Selesai | ServiceController CRUD, Service model, ServiceRequest validasi, tes ServiceCatalogTest |
| FR-SET-02 | Selesai | Model Branch, SettingController index/update, tampilan settings/index |
| FR-SET-03 | Sebagian | PublicServiceController ada (E0); whatsapp_number via settings (E1) |
| FR-SET-04 | Selesai | fn_next_doc_no sudah ada dari E0 baseline |
| FR-BKG-05 | Selesai | Settings class (weeklyHours, businessHours, capacityMaxPerSlot), BusinessCalendarController |
| N-01 | Selesai | pendingExpiryMinutes via Settings (bawaan 1440 dari seed) |
| N-02 | Selesai | noshowToleranceMinutes via Settings (bawaan 30 dari seed) |
| N-09 | Selesai | Data operasional awal diisi lewat layar pengaturan (seed memberi contoh) |
| N-10 | Selesai | inspection.template di workshop_settings + Settings::inspectionTemplate() |

## Yang berubah (file/modul utama, migrasi baru, rute baru)

**Baru:**
- `database/migrations/2026_12_13_000000_add_workshop_settings_e1.php` – kunci workshop_settings E1 (idempoten, ON CONFLICT DO NOTHING)
- `app/Support/Settings.php` – pembaca pengaturan bertipe, cache per request, default aman
- `app/Modules/Settings/Models/Service.php` – model tabel `services`
- `app/Http/Controllers/Settings/BusinessCalendarController.php` – kalender bisnis (SET-02)
- `app/Http/Controllers/Service/ServiceController.php` – diperluas: create, store, edit, update, deactivate
- `app/Http/Requests/Settings/ServiceRequest.php` – validasi layanan (kode, nama, durasi > 0, harga >= 0)
- `app/Providers/AppServiceProvider.php` – registrasi penerap `price_change` di ApprovalApplierRegistry
- `resources/views/services/create.blade.php`, `edit.blade.php` – form layanan
- `resources/views/settings/calendar.blade.php` – kalender bisnis
- `resources/views/services/index.blade.php` – ditomboli aksi buat/ubah/nonaktifkan
- `tests/Feature/SettingsTest.php` – uji kelas Settings
- `tests/Feature/ServiceCatalogTest.php` – uji CRUD, otorisasi per peran, alur persetujuan harga

**Diubah:**
- `routes/web.php` – rute service CRUD dan business calendar
- `resources/views/components/layout.blade.php` – nav Pengaturan, Kalender, Layanan
- `db/CHANGELOG.md` – entri migrasi E1
- `docs/DECISIONS-LOG.md` – keputusan agen E1
- `app/Modules/Settings/Models/Branch.php` – format ulang Pint (impor, spasi)

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], hasil: bersih)
- **Pest**: 6 tes lulus (non-DB). Tes yang membutuhkan PostgreSQL (SettingsTest, ServiceCatalogTest, dan sebagian tes E0) tidak dapat dijalankan secara lokal karena ekstensi `pdo_pgsql` tidak tersedia di lingkungan ini. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
- **verify-db.sh**: Perlu PostgreSQL nyata untuk dijalankan (tidak tersedia secara lokal); berkas SQL baseline (01/02/03/04) tidak diubah.

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **Migrasi pengaturan**: Migrasi baru (tidak mengedit `db/02_seed.sql`) karena baseline SQL dan seed tidak boleh diubah (aturan emas 1).
2. **Kelas Settings**: Cache per request dengan tag `settings`; default aman bila kunci hilang untuk mencegah error saat kunci belum diisi Owner.
3. **Perubahan harga katalog**: ADM mengajukan `approval_requests (price_change)`; Owner menyetujui lewat `ApprovalApplierRegistry`; harga baru diterapkan setelah disetujui (BR-09: tidak mengubah WO/estimasi/invoice lama).
4. **Logika di Controller**: Logika CRUD diletakkan di Controller via `DbContext` mengikuti pola E0 (belum ada direktori Actions dalam implementasi E0).
5. **Non-aktifkan layanan**: Pakai `is_active = false` (tidak ada DELETE; aturan emas 9).

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Extension PHP untuk PostgreSQL tidak terinstal. Tes integrasi (SettingsTest, ServiceCatalogTest) dan verify-db.sh tidak dapat dijalankan secara lokal. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
2. **Tidak ada direktori Actions**: Logika masih di Controller (pola E0), belum dipindah ke `app/Modules/{Modul}/Actions` seperti yang dianjurkan docs/06.
3. **Business calendar**: Hanya form tambah tanggal tunggal; belum ada tampilan grid jam buaka mingguan lengkap.
4. **Halaman publik (FR-SET-03)**: `public.whatsapp_number` tersimpan tetapi tampilan publik belum menampilkan jam buka dan kontak lengkap (ditanunda ke E3).

## Saran di luar lingkup (tidak dikerjakan)

- CAPTCHA dan pembatasan laju form publik (FR-BKG-10, N-06) – ditunda ke E3
- Impor data master dari CSV/Excel (FR-INV-11) – ditunda ke E6/E9
- Notifikasi otomatis ke Owner saat ada permintaan persetujuan harga

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0) telah dijalankan.
2. Jalankan `php artisan migrate` untuk menambahkan migrasi E1 (kunci workshop_settings).
3. Pastikan ada setidaknya satu cabang di tabel `branches` (seed E0 sudah membuatnya).
4. Login sebagai Owner atau Admin.
5. Buka `http://localhost:8000/settings` untuk mengelola pengaturan bengkel.
6. Buka `http://localhost:8000/settings/calendar` untuk mengatur jam buka dan hari libur.
7. Buka `http://localhost:8000/services` untuk mengelola katalog layanan (tambah, ubah, nonaktifkan).
8. Coba sebagai Admin mengubah harga layanan → harus muncul permintaan persetujuan di `/approval-requests`.
9. Login sebagai Owner, buka `/approval-requests`, setujui atau tolak perubahan harga.
10. Coba akses halaman layanan sebagai Mekanik/Kasir → harus ditolak 403 (hanya lihat).
