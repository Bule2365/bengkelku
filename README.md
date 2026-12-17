# Sistem Manajemen Bengkel (MVP)

Aplikasi manajemen bengkel (Minimum Viable Product) berbasis **Laravel 11**, **PostgreSQL 16**, **Livewire 3**, dan **Tailwind CSS**. Sistem ini dirancang untuk membantu pemilik bengkel, admin, mekanik, petugas gudang, dan kasir dalam mengelola operasional harian mulai dari booking pelanggan, inspeksi, estimasi, work order, stok sparepart, invoice, hingga pembayaran.

Sistem dibangun dengan pendekatan **DB-first**: skema basis data (`db/01_schema.sql`, `db/02_seed.sql`) adalah sumber kebenaran utama dan tidak boleh diubah langsung. Setiap perubahan skema dilakukan melalui migrasi baru yang dicatat di `db/CHANGELOG.md`.

---

## Stack Teknologi

| Komponen | Versi | Keterangan |
|----------|-------|------------|
| PHP | 8.4 | Didukung Laravel 11 |
| Laravel | 11.x | Framework utama |
| Livewire | 3.x | UI reaktif tanpa SPA terpisah |
| Tailwind CSS | 3.x | Styling responsif (360px–desktop) |
| PostgreSQL | 16 | Basis data utama dengan constraint, trigger, JSONB, advisory lock |
| Pest | 3.x | Framework pengujian |
| Pint | 1.x | Pemformatan kode |
| PHPStan/Larastan | 3.x | Analisis statis |
| Docker Compose | — | Lingkungan pengembangan (app, PostgreSQL 16, Mailpit) |

---

## Fitur yang Tersedia (per Epik)

### E0 – Kerangka Teknis dan Fondasi
- Autentikasi (login, logout, ganti kata sandi) dengan pembatasan laju dan kunci akun
- Manajemen pengguna dan peran (RBAC) berbasis `role_permissions` + `restriction`
- Audit log (OWN-06)
- Antrean persetujuan Owner (OWN-05, kerangka)
- Pembungkus transaksi `DbContext` (menetapkan `app.user_id`, `app.reason`, `app.ip`)
- Pemetaan galat domain (`ErrorMapper`) dengan 16 kode galat dalam Bahasa Indonesia
- Mesin status (`StatusMachine`) berbasis `status_transitions`
- Value object: `Money` (integer rupiah), `Phone`, `PlateNumber`
- Artisan command `bengkel:create-owner`
- Docker Compose, `.env.example`, `Makefile`, CI workflow
- `docs/DEV.md`, `docs/DECISIONS-LOG.md`, `db/CHANGELOG.md`

### E1 – Pengaturan dan Katalog
- Pengaturan bengkel (`workshop_settings`): jam buka, kapasitas slot, templat inspeksi, ambang persetujuan
- Katalog layanan (CRUD layanan, harga, durasi, aktif/nonaktif)
- Kalender bisnis (hari libur, jam khusus)
- Persetujuan perubahan harga oleh Owner
- Kategori sparepart dan master sparepart (SKU, harga beli, harga jual, stok minimum)
- Penerimaan barang (goods receipt) dan stock opname

### E2 – Pelanggan dan Kendaraan
- Manajemen pelanggan (CRUD, pencarian, nonaktifkan, konsentrasi data pribadi)
- Manajemen kendaraan (nomor polisi, merek, model, tahun, kilometer)
- Riwayat kepemilikan kendaraan
- Impor pelanggan dari CSV

### E3 – Booking dan Jadwal
- Booking publik melalui web (PUB-01, PUB-02)
- Manajemen booking oleh admin (konfirmasi, penundaan, pembatalan)
- Daftar slot berdasarkan kapasitas dan jam buka
- Perlindungan form publik (rate limiting, CAPTCHA siap pakai)
- Penjadwal otomatis pembatalan booking kedaluwarsa (tiap 5 menit)

### E6.1 – Stok Intis Standalone
- Stok sebagai ledger mutasi append-only (`stock_movements`), tidak ada kolom saldo
- Stok reservasi (`stock_reservations`)
- View stok: `v_stock_balance`, `v_stock_shortage`
- Penerimaan barang, stock opname (draft → counting → reviewed → posted)
- Penyesuaian stok dengan ambang persetujuan Owner

### E4 – Check-in, Inspeksi, Estimasi
- Check-in (booking atau walk-in) → intake + WO Draft
- Inspeksi dengan daftar periksa JSONB
- Estimasi versi 1 dengan item jasa/barang, harga snapshot
- Kirim estimasi (draft → sent), WO berubah ke awaiting_approval
- Persetujuan pelanggan (approvals) → estimasi approved

### E5 – Work Order dan Progres
- Mesin status WO: draft → awaiting_approval → approved → waiting_for_parts/in_progress → quality_control → completed → invoiced → closed
- Assign mekanik ke WO (work_order_mechanics)
- Item WO terkunci setelah invoiced/closed
- QC (quality_control) dengan hasil lulus/gagal
- Delivery dan penyerahan kendaraan
- Komplain/pekerjaan ulang (origin_wo_id)

### E6.2 – Stok Integrasi WO
- Reservasi sparepart terikat ke work_order_item
- Mekanik request part_usage (requested → confirmed)
- Gudang konfirmasi → buat stock_movement wo_usage
- Reservasi berkurang atau berstatus consumed setelah pemakaian
- v_stock_shortage menampilkan kekurangan per WO

### E7 – Invoice dan Pembayaran
- IssueInvoice hanya dari WO Completed
- Invoice_items immutable (hanya INSERT), harga snapshot
- Pembayaran tidak boleh melebihi total tagihan (fn_payment_guard)
- Status invoice otomatis: issued → partially_paid → paid (fn_invoice_recalc)
- Invoice terbit tidak dapat diubah (BR-10); koreksi lewat pembatalan + terbit ulang
- Void pembayaran butuh persetujuan Owner (approval_requests payment_void)
- Cetak PDF invoice
- Idempotency-Key untuk pencatatan pembayaran

### E8 – Dasbor dan Laporan
- Dasbor operasional dengan widget menyesuaikan peran (OWN semua, ADM jadwal/WO, MEK WO miliknya, GDG stok/kekurangan, KSR invoice belum bayar)
- Laporan pendapatan vs piutang per periode (pendapatan hanya dari pembayaran `recorded`, bukan voided)
- Laporan stok dan pemakaian dengan ekspor CSV
- Laporan servis (jumlah WO per status, rata-rata waktu penyelesaian)
- KPI: booking per minggu, persentase booking dilayani, rata-rata waktu tunggu, waktu penyelesaian, akurasi stok, kejadian stok kosong, waktu pemrosesan pembayaran, persentase WO dengan persetujuan

### E9 – Migrasi, UAT, Pelatihan, dan Go-Live
- Skrip backup harian terenkripsi (`scripts/backup.sh`) + retensi 30 hari
- Skrip pemulihan (`scripts/restore.sh`) + runbook (`docs/runbook-pemulihan.md`)
- Daftar periksa keamanan 13 item (`docs/hasil-pemeriksaan-keamanan.md`)
- Checklist go-live, kriteria Go/No-Go, rencana mundur (`docs/golive.md`)
- Templat CSV impor (pelanggan, kendaraan, sparepart, stok awal) + laporan rekonsiliasi
- Lembar UAT UAT-01..26 + skrip seed data demo (`database/seeders/UatDemoSeeder.php`)
- Skrip uji beban dasar (`scripts/load-test.sh`) untuk NFR-01, NFR-02
- Panduan pengguna per role (`docs/panduan/{owner,admin,mekanik,gudang,kasir}.md`) + kartu cepat mekanik

---

## Struktur Repositori

```
app/
  Modules/
    Identity/     # Autentikasi, pengguna, peran, izin
    Settings/     # Pengaturan bengkel, layanan
    Customer/     # Pelanggan, kendaraan
    Booking/      # Booking, jadwal
    Service/      # Check-in, inspeksi, estimasi, WO, progres, QC, delivery
    Inventory/    # Stok, sparepart, penerimaan, opname
    Billing/      # Invoice, pembayaran
    Approval/     # Antrean persetujuan Owner
    Reporting/    # Dasbor, laporan
  Support/        # DbContext, DomainError, ErrorMapper, StatusMachine, Money, Phone, PlateNumber, Authorizer, Settings
  Http/
    Controllers/  # Kontroler HTTP
    Middleware/   # Middleware auth dan active
    Requests/     # Form Request validasi
  Providers/      # Service providers
database/
  migrations/     # Migrasi baseline dan tambahan
  seeders/        # Seeder data demo UAT
db/
  01_schema.sql   # Skema dasar (TIDAK DIUBAH)
  02_seed.sql     # Data awal (TIDAK DIUBAH)
  03_smoke_test.sql
  04_journey_test.sql
  CHECKSUMS.sha256
  CHANGELOG.md
docs/
  00-..08.md      # Spesifikasi
  DEV.md          # Dokumentasi pengembangan
  DECISIONS-LOG.md # Keputusan agen
  runbook-pemulihan.md
  hasil-pemeriksaan-keamanan.md
  golive.md
  templat-csv-impor.md
  lembar-uat.md
  panduan/        # Panduan pengguna per role
prompts/          # Prompt epik E0 sampai E9
scripts/          # verify-db.sh, backup.sh, restore.sh, load-test.sh, check-repo-rules.sh, check-e0.sh
tests/            # Unit, Feature, Db, Concurrency
docker-compose.yml
Dockerfile
.env.example
Makefile
```

---

## Peran Pengguna dan Hak Akses

| Peran | Kode | Hak Akses Utama |
|-------|------|-----------------|
| Owner | OWN | Semua pengaturan, persetujuan, laporan, manajemen akun, audit log |
| Admin | ADM | Booking, pelanggan, check-in, estimasi, WO, jadwal |
| Mekanik | MEK | Inspeksi, pengerjaan, progres WO (hanya WO yang ditugaskan) |
| Petugas Gudang | GDG | Master sparepart, penerimaan, stok, konfirmasi pemakaian |
| Kasir | KSR | Invoice, pembayaran, rekap kas milik sendiri |
| Pelanggan | PBL | Booking publik (tidak login) |

**Aturan penting:**
- Otorisasi dilakukan di SERVER untuk setiap Action, tidak hanya menyembunyikan menu.
- Mekanik hanya dapat mengubah WO yang ditugaskan kepadanya (restriction `assigned_only`).
- Kasir hanya melihat rekap kas miliknya (restriction `own_daily_cash_recap_only`).
- Tidak ada DELETE pada data bertransaksi; gunakan `is_active` atau status.

---

## Cara Menjalankan Secara Lokal

### Dengan Docker Compose (Direkomendasikan)

```bash
# 1. Salin konfigurasinya
cp .env.example .env
php artisan key:generate

# 2. Jalankan layanan Docker
make up

# 3. Jalankan migrasi baseline
make migrate

# 4. Buat Owner pertama
php artisan bengkel:create-owner

# 5. Buka aplikasi
# http://localhost:8000/login
```

### Tanpa Docker (Langsung di Lokal)

```bash
# 1. Pastikan PHP 8.4, Composer, PostgreSQL 16, dan Node.js terinstal
# 2. Salin konfigurasinya
cp .env.example .env
php artisan key:generate

# 3. Konfigurasikan database di .env (DB_CONNECTION=pgsql, dll.)

# 4. Instal dependensi
composer install
npm install && npm run build

# 5. Jalankan migrasi
php artisan migrate

# 6. Buat Owner pertama
php artisan bengkel:create-owner

# 7. Jalankan server
php artisan serve
```

---

## Perintah Utama (Makefile)

| Perintah | Keterangan |
|----------|------------|
| `make up` | Menyalurkan semua layanan Docker |
| `make down` | Menghentikan layanan Docker |
| `make migrate` | Menjalankan migrasi baseline ke database |
| `make test` | Menjalankan seluruh tes Pest |
| `make db-verify` | Menjalankan verify-db.sh pada database kosong |
| `make lint` | Memeriksa formatting dengan Pint |
| `make ci` | Menjalankan lint, test, dan db-verify |

---

## Perintah Verifikasi

```bash
# Lint kode
vendor/bin/pint --test

# Analisis statis
vendor/bin/phpstan analyse app/

# Tes
vendor/bin/pest

# Aturan repositori
bash scripts/check-repo-rules.sh

# Verifikasi basis data (butuh PostgreSQL kosong)
bash scripts/verify-db.sh
```

---

## Cadangan dan Pemulihan

```bash
# Cadangan harian (teserapkan via scheduler/cron)
BACKUP_ENCRYPTION_KEY=kunci-rahasia bash scripts/backup.sh

# Pemulihan dari cadangan (hanya di lingkungan uji/staging)
BACKUP_FILE=/path/to/backup.sql.gz.enc \
  BACKUP_ENCRYPTION_KEY=kunci-rahasia \
  bash scripts/restore.sh
```

---

## Uji Beban Dasar

```bash
BASE_URL=http://localhost:8000 TOKEN="Bearer xxx" \
  CONCURRENT=20 REQUESTS=100 \
  bash scripts/load-test.sh
```

---

## Aturan Emas (Tidak Boleh Dilanggar)

1. Jangan mengubah `db/01_schema.sql`, `db/02_seed.sql`, `db/03_smoke_test.sql`, `db/04_journey_test.sql`.
2. Semua penulisan data lewat `DbContext` (`app.user_id`, `app.reason`, `app.ip`).
3. Stok tidak punya kolom saldo; stok = jumlah `stock_movements` (append-only).
4. Mutasi stok, audit_logs, status_history, approvals, invoice_items: hanya INSERT.
5. Invoice terbit tidak pernah diubah; koreksi lewat pembatalan (Owner) lalu terbit ulang.
6. Harga disalin (snapshot) ke estimasi, item WO, dan invoice saat dibuat.
7. Status hanya lewat mesin status (`status_transitions`) + `app.reason` bila wajib.
8. Otorisasi di SERVER untuk setiap Action dengan `role_permissions` + `restriction`.
9. Tidak ada DELETE pada data bertransaksi; gunakan `is_active` atau status.
10. Uang = integer rupiah; tidak ada float.
11. Jangan melebihi lingkup MVP (tidak ada chatbot, payment gateway, PO/pembelian, notifikasi otomatis, portal pelanggan, multi-cabang aktif, integrasi akuntansi).
12. Jangan mengarang aturan bisnis; catat keputusan di `docs/DECISIONS-LOG.md`.
13. Jangan menyimpan atau mencatat rahasia/kata sandi/data pribadi berlebihan di repositori atau log.

---

## Dokumentasi Tambahan

- `docs/DEV.md` – Panduan pengembangan (stack, perintah, struktur, konvensi, CI)
- `docs/DECISIONS-LOG.md` – Catatan keputusan agen
- `docs/panduan/` – Panduan pengguna per role (Owner, Admin, Mekanik, Gudang, Kasir)
- `docs/golive.md` – Checklist go-live, kriteria Go/No-Go, rencana mundur
- `docs/runbook-pemulihan.md` – Panduan pemulihan basis data
- `docs/lembar-uat.md` – Lembar UAT UAT-01..26
- `docs/templat-csv-impor.md` – Templat CSV impor dan panduan kolom
- `LAPORAN-E{n}.md` – Laporan akhir setiap epik (E0–E9)

---

## Lisensi

Proyek ini dikembangkan sebagai bagian dari MVP Sistem Manajemen Bengkel.
