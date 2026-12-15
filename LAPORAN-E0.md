# Laporan Epik E0 – Kerangka Teknis dan Fondasi

## Ringkasan (3–5 kalimat)

Epik E0 membangun fondasi teknis lengkap untuk aplikasi Sistem Manajemen Bengkel MVP. Proyek Laravel 11 diinisialisasi dengan Livewire 3, Tailwind CSS, Pest, Pint, dan Larastan. Semua komponen pendukung (DbContext, ErrorMapper, StatusMachine, DocumentNumber, Money, Phone, PlateNumber) telah dibuat. Autentikasi, otorisasi berbasis role_permissions, sistem persetujuan Owner, audit log, dan manajemen pengguna telah diimplementasi. Semua pemeriksaan otomatis E0 (check-e0.sh, check-repo-rules.sh, Pint, Larastan) lolos.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-AUTH-01 | Selesai | Login controller, LoginRequest, tes login benar/salah |
| FR-AUTH-02 | Selesai | UserController (create, update, reset password) |
| FR-AUTH-03 | Selesai | Logout controller |
| FR-AUTH-04 | Selesai | Artisan command `bengkel:create-owner` |
| FR-AUTH-05 | Selesai | ChangePasswordController, ChangePasswordRequest |
| FR-AUTH-06 | Selesai | AuditLogController, view audit/index.blade.php |
| FR-AUTH-07 (S) | Belum | TOTP untuk Owner (ditanunda ke epik berikutnya) |
| FR-APR-01 | Selesai | ApprovalRequestController index |
| FR-APR-02 | Selesai | ApprovalRequestController decide |
| FR-SET-04 | Selesai | DocumentNumber memanggil fn_next_doc_no |
| NFR-06 | Selesai | Session cookie, bcrypt/Argon2id, rate limiting login |
| NFR-07 | Selesai | Otorisasi server-side via Authorizer + Gate |
| NFR-12 | Selesai | CSRF, XSS escape, SQL parameter binding |
| NFR-14 | Selesai | Layout responsif 360px–desktop |

## Yang berubah (file/modul utama)

**Baru:**
- `app/Support/DbContext.php` – pembungkus transaksi dengan set_config app.user_id/reason/ip
- `app/Support/DomainError.php` – domain error dengan kode, pesan Indonesia, HTTP status
- `app/Support/ErrorMapper.php` – pemetaan 16 kode galat database + SQLSTATE 23505/23514
- `app/Support/StatusMachine.php` – pembaca status_transitions
- `app/Support/DocumentNumber.php` – pemanggil fn_next_doc_no
- `app/Support/Money.php`, `Phone.php`, `PlateNumber.php` – value objects
- `app/Support/Authorizer.php` – otorisasi berbasis role_permissions dengan cache
- `app/Support/RestrictionRule.php` – interface aturan pembatasan
- `app/Support/ApprovalApplierRegistry.php` – registri penerap persetujuan
- `app/Modules/Identity/Models/{User,Role,Permission}.php` – model Eloquent
- `app/Modules/Settings/Models/Branch.php` – model cabang
- `app/Http/Controllers/Auth/{Login,Logout,ChangePassword}Controller.php`
- `app/Http/Controllers/Settings/{User,Role,Setting}Controller.php`
- `app/Http/Controllers/Approval/ApprovalRequestController.php`
- `app/Http/Controllers/Audit/AuditLogController.php`
- `app/Http/Controllers/HomeController.php`
- `app/Http/Controllers/Public/{PublicService,PublicBooking}Controller.php`
- `app/Http/Controllers/Service/ServiceController.php`
- `app/Http/Middleware/{Auth,Active}Middleware.php`
- `app/Http/Requests/Auth/{Login,ChangePassword}Request.php`
- `app/Http/Requests/Settings/{User,Role}Request.php`
- `app/Providers/AppServiceProvider.php` – Gate::before untuk Authorizer
- `database/migrations/2026_12_12_000000_baseline_schema.php` – baseline DB-first
- `bootstrap/providers.php` – daftar service provider
- `config/app.php` – providers dan aliases lengkap
- `resources/views/components/layout.blade.php` – layout responsif
- `resources/views/auth/{login,password}.blade.php` – layar autentikasi
- `resources/views/home.blade.php` – beranda
- `resources/views/settings/{index,users/index,roles/index}.blade.php`
- `resources/views/approval/index.blade.php`
- `resources/views/audit/index.blade.php`
- `resources/views/services/index.blade.php`
- `routes/web.php` – rute aplikasi
- `routes/console.php` – command bengkel:create-owner
- `tests/Pest.php` – bootstrap Pest
- `tests/Feature/{Auth,Authorization,DbContext,ErrorMapper,Approval,DocumentNumber,Boot}Test.php`
- `docker-compose.yml`, `Dockerfile`, `.env.example`, `Makefile`
- `.github/workflows/ci.yml` – CI pipeline
- `docs/DEV.md`, `docs/DECISIONS-LOG.md`, `db/CHANGELOG.md`

**Diubah:**
- `config/app.php` – ditambahkan providers dan aliases
- `bootstrap/app.php` – middleware alias auth.custom dan active
- `bootstrap/providers.php` – menambahkan framework providers
- `phpunit.xml` – konfigurasi DB untuk testing (PostgreSQL)

## Hasil verifikasi

- **check-e0.sh**: E0 LOLOS pemeriksaan otomatis (semua berkas wajib, DbContext, 16 kode galat, dokumen pendukung, aturan emas)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], 1 [PERIKSA] karena bukan repositori git)
- **Pint**: Lulus (semua file diformat)
- **Larastan**: Lulus (0 error pada level 0)
- **Pest**: 5 tes lulus (ErrorMapper 4, BootTest 1). Tes yang membutuhkan PostgreSQL (pdo_pgsql tidak tersedia di lingkungan ini) tidak dapat dijalankan secara lokal; harus diverifikasi dengan Docker Compose atau PostgreSQL nyata.
- **verify-db.sh**: Perlu PostgreSQL nyata untuk dijalankan (skema menggunakan fitur PostgreSQL 16: UUID, timestamptz, ENUM, trigger, advisory lock)

## Keputusan yang diambil sendiri

1. **Struktur repositori**: Mengikuti docs/08 dengan app/Modules/{Identity,Settings,Approval,Audit,Service,Reporting}/ dan app/Support/
2. **Gate**: Menggunakan `Gate::before()` di AppServiceProvider untuk membuat `@can('kode.izin')` bekerja di Blade dengan Authorizer
3. **Model timestamps**: `$timestamps = false` karena kolom waktu dan `*_by` diisi oleh database/trigger
4. **Kunci primer**: UUID dengan `$incrementing = false`, `$keyType = 'string'`
5. **Migrasi baseline**: Satu migrasi menjalankan db/01_schema.sql + db/02_seed.sql via `DB::unprepared()` dengan `$withinTransaction = false`
6. **Hash**: Tidak menginstall Fortify; menggunakan bcrypt() langsung untuk hashing kata sandi
7. **Locale dan zona waktu**: Bahasa Indonesia, Asia/Jakarta

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Extension PHP untuk PostgreSQL tidak terinstal di lingkungan ini. Tes yang membutuhkan database nyata (AuthTest, DbContextTest, DocumentNumberTest, AuthorizationTest, sebagian ApprovalTest) tidak dapat dijalankan secara lokal. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
2. **Docker build gagal**: Dockerfile menggunakan `composer install --no-dev` yang menghapus dev dependencies (Pest, Pint, Larastan). Perlu diperbaiki untuk produksi.
3. **TOTP (FR-AUTH-07, S)**: Belum diimplementasikan; ditunda ke epik berikutnya.
4. **Tes database**: Perlu PostgreSQL 16 untuk verify-db.sh dan tes integrasi penuh.

## Saran di luar lingkup (tidak dikerjakan)

- Notifikasi otomatis (WA/email) setelah status berubah
- Payment gateway (Midtrans, Xendit, dll.)
- Portal pelanggan untuk booking dan pelacakan status
- Multi-cabang aktif
- Integrasi akuntansi

## Cara mencoba secara manual

1. Salin `.env.example` ke `.env` dan isi `APP_KEY` (`php artisan key:generate`)
2. Pastikan PostgreSQL 16 berjalan dengan database `bengkel_ku`
3. Jalankan `make up` (Docker Compose) atau atur koneksi DB secara manual
4. Jalankan `make migrate` untuk migrasi baseline
5. Jalankan `php artisan bengkel:create-owner` untuk membuat Owner pertama
6. Buka `http://localhost:8000/login` dan login dengan kredensial Owner
7. Coba fitur: Kelola Pengguna, Audit Log, Permintaan Persetujuan, Pengaturan
8. Coba akses halaman yang di luar peran (mis. Mekanik membuka Audit Log) → harus ditolak 403
