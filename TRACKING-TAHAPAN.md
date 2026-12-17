# Tracking Pengerjaan Tahapan – Sistem Manajemen Bengkel MVP

File ini adalah panduan untuk AI Agent (atau model lainnya) yang akan melanjutkan pengerjaan proyek ini. Setiap tahapan sesuai urutan epik di `AGENTS.md Bagian 9`. Baca file ini sebelum memulai tahapan apa pun.

## Konteks Proyek

- **Aplikasi**: Sistem Manajemen Bengkel (MVP)
- **Stack**: Laravel 11 (PHP 8.4) + PostgreSQL 16 + Livewire 3 + Tailwind CSS + Pest
- **Sumber kebenaran**: `AGENTS.md`, `db/01_schema.sql`, `db/02_seed.sql`, `docs/00..08`, `prompts/E0..E9`
- **Aturan emas**: 13 aturan di `AGENTS.md Bagian 3` (tidak boleh dilanggar)
- **Urutan epik**: E0 → E1 → E2 → E3 → E6.1 → E4 → E5 → E6.2 → E7 → E8 → E9

## Status Tahapan

| No | Epik | Nama | Status | Verifikasi |
|----|------|------|--------|------------|
| 1 | E0 | Kerangka Teknis dan Fondasi | ✅ Selesai | check-e0.sh lolos, Pint passed, Larastan 0 error |
| 2 | E1 | Pengaturan dan Katalog | ✅ Selesai | — |
| 3 | E2 | Pelanggan dan Kendaraan | ✅ Selesai | — |
| 4 | E3 | Booking dan Jadwal | ✅ Selesai | — |
| 5 | E6.1 | Stok Intis Standalone | ✅ Selesai | Pint passed, PHPStan 0 error, check-repo-rules bersih |
| 6 | E4 | Check-in, Inspeksi, Estimasi | ✅ Selesai | Pint passed, PHPStan 0 error, check-repo-rules bersih |
| 7 | E5 | Work Order dan Progres | ✅ Selesai | Pint passed, PHPStan 0 error, check-repo-rules bersih |
| 8 | E6.2 | Stok Integrasi WO | ✅ Selesai | Pint passed, PHPStan 0 error, check-repo-rules bersih |
| 9 | E7 | Invoice dan Pembayaran | ⏳ Menunggu | — |
| 10 | E8 | Dasbor dan Laporan | ⏳ Menunggu | — |
| 11 | E9 | Migrasi, UAT, GoLive | ⏳ Menunggu | — |

---

## Tahap 1: E0 – Kerangka Teknis dan Fondasi (SELESAI)

**Konteks**: Fondasi yang dipakai semua epik. Tidak ada fitur bisnis di epik ini.

**Tujuan**: Proyek Laravel DB-first, pembungkus transaksi (DbContext), otorisasi dari `role_permissions`, autentikasi, audit log, antrean persetujuan Owner, layout dasar, dan CI.

**Dokumen yang harus dibaca sebelum memulai:**
- `AGENTS.md` (seluruhnya, terutama Bagian 3 Aturan Emas, Bagian 5 Alur Kerja, Bagian 6 DoD)
- `docs/08-arsitektur-dan-konvensi.md` (seluruhnya)
- `docs/03-rbac-dan-status.md` (Bagian 1–6)
- `docs/04-model-data-dan-algoritma.md` (Bagian 1–4 dan A17)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 1 dan 3)
- `docs/07-skenario-uji.md` (Bagian 1 dan 3 untuk E0)
- `prompts/E0-kerangka-teknis.md`
- `db/01_schema.sql`, `db/02_seed.sql`

**Kebutuhan (ID eksplisit):**
FR-AUTH-01, 02, 03, 04, 05, 06, 07(S); FR-APR-01, 02; FR-SET-04; NFR-06, 07, 12, 14

**Layar:** AUT-01, AUT-02, SET-05, OWN-05 (kerangka), OWN-06, layout dasar

**File utama yang dibuat:**
- `app/Support/DbContext.php`, `DomainError.php`, `ErrorMapper.php`, `StatusMachine.php`, `DocumentNumber.php`, `Money.php`, `Phone.php`, `PlateNumber.php`, `Authorizer.php`, `RestrictionRule.php`, `ApprovalApplierRegistry.php`
- `app/Modules/Identity/Models/{User,Role,Permission}.php`
- `app/Modules/Settings/Models/Branch.php`
- `app/Http/Controllers/{Auth,Settings,Approval,Audit,Home,Service,Public}/*.php`
- `app/Http/Middleware/{Auth,Active}Middleware.php`
- `app/Http/Requests/{Auth,Settings}/*.php`
- `database/migrations/2026_12_12_000000_baseline_schema.php`
- `resources/views/{layouts,auth,settings,approval,audit,services}/*.blade.php`
- `routes/web.php`, `routes/console.php`
- `docker-compose.yml`, `Dockerfile`, `.env.example`, `Makefile`, `.github/workflows/ci.yml`
- `docs/DEV.md`, `docs/DECISIONS-LOG.md`, `db/CHANGELOG.md`
- `tests/Feature/{Auth,Authorization,DbContext,ErrorMapper,Approval,DocumentNumber,Boot}Test.php`

**Verifikasi wajib sebelum melaporkan selesai:**
1. `scripts/check-e0.sh` lolos (semua [OK])
2. `scripts/check-repo-rules.sh` tidak ada [GAGAL]
3. `vendor/bin/pint --test` passed
4. `vendor/bin/phpstan analyse app/` 0 error
5. Tes Pest lulus
6. Laporan akhir format `AGENTS.md Bagian 8` (disimpan di `LAPORAN-E0.md`)

---

## Tahap 2: E1 – Pengaturan dan Katalog

**Konteks**: Master data layanan dan sparepart. Digunakan oleh E2–E9.

**Tujuan:** Membuat manajemen workshop settings, katalog layanan (services), kategori sparepart, dan master sparepart.

**Dokumen yang harus dibaca:**
- `prompts/E1-pengaturan-dan-katalog.md`
- `docs/02-kebutuhan.md` (FR-SET-01..04, FR-INV-01..03)
- `docs/05-layar-ui.md` (layar SET-01..05, INV-01..03)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.7 Service catalog CRUD)
- `db/01_schema.sql` (tabel: workshop_settings, services, sparepart_categories, spareparts)

**Aksi utama:**
- Buat modul Settings dengan katalog layanan CRUD
- Buat modul Inventory untuk sparepart categories dan spareparts
- Semua tulis lewat `DbContext::transaction()`
- Harga disimpan sebagai snapshot (tidak mengubah transaksi lama)
- Otorisasi per `role_permissions` (service_catalog, sparepart, purchase_price)

**Verifikasi:** Pest tests untuk setiap Action, `check-repo-rules.sh` bersih, `verify-db.sh` lulus

---

## Tahap 3: E2 – Pelanggan dan Kendaraan

**Konteks:** Master pelanggan dan kendaraan. Digunakan oleh booking, check-in, dan WO.

**Tujuan:** Manajemen pelanggan (customers) dan kendaraan (vehicles) dengan ownership history.

**Dokumen yang harus dibaca:**
- `prompts/E2-pelanggan-dan-kendaraan.md`
- `docs/02-kebutuhan.md` (FR-CUS-01..05)
- `docs/05-layar-ui.md` (layar pelanggan dan kendaraan)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.2)
- `db/01_schema.sql` (tabel: customers, vehicles, vehicle_ownership_history)

**Aksi utama:**
- Customer CRUD dengan soft delete (is_active)
- Vehicle CRUD dengan plate_number unik per cabang
- Ownership history untuk pelacakan perubahan pemilik
- Restriction: `assigned_wo_name_vehicle_only` untuk MEK

**Verifikasi:** Pest tests, otorisasi diuji per role

---

## Tahap 4: E3 – Booking dan Jadwal

**Konteks:** Booking pelanggan (web dan admin), jadwal slot, dan check-in.

**Tujuan:** Sistem booking dengan kapasitas slot, konfirmasi, dan check-in.

**Dokumen yang harus dibaca:**
- `prompts/E3-booking-dan-jadwal.md`
- `docs/02-kebutuhan.md` (FR-BKG-01..07, 10, 15)
- `docs/05-layar-ui.md` (layar booking)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.1, 2.3)
- `db/01_schema.sql` (tabel: bookings, booking_services, intakes)
- `docs/04-model-data-dan-algoritma.md` (A1, A2, A3, A4, A15)

**Aksi utama:**
- Booking publik (web) dan admin
- Kapasitas slot dengan advisory lock (`fn_slot_load`, `fn_check_capacity`)
- Transisi status booking lewat `status_transitions`
- Intake (check-in) dari booking atau walk-in

**Verifikasi:** Tes kapasitas slot, tes transisi status, otorisasi booking per role

---

## Tahap 5: E6.1 – Stok Intis Standalone

**Konteks:** Inti stok yang berdiri sendiri, sebelum integrasi dengan WO.

**Tujuan:** Implementasi stock movements (append-only), stock reservations, dan view stok (v_stock_balance, v_stock_shortage).

**Dokumen yang harus dibaca:**
- `prompts/E6-stok-dan-pemakaian.md` (bagian E6.1)
- `docs/02-kebutuhan.md` (FR-INV-04..10, 13)
- `docs/03-rbac-dan-status.md` (Bagian 6.6–6.7)
- `db/01_schema.sql` (tabel: stock_movements, stock_reservations, part_issues, goods_receipts, goods_receipt_items, stock_opnames, stock_opname_items)

**Aksi utama:**
- Stock movements dengan direction (1/-1), movement_type, ref_type/ref_id
- Guard: stok tidak boleh negatif (fn_stock_guard)
- Reservasi aktif tidak boleh melebihi stok fisik (fn_reservation_guard)
- View v_stock_balance dan v_stock_shortage
- Goods receipt dan stock opname (draft → counting → reviewed → posted)

**PENTING:** Jangan menambah kolom saldo ke spareparts. Stok = jumlah stock_movements.

**Verifikasi:** `verify-db.sh` harus lulus semua (32 uji asap + 35 uji perjalanan)

---

## Tahap 6: E4 – Check-in, Inspeksi, Estimasi

**Konteks:** Alur servis dari check-in hingga estimasi disetujui.

**Tujuan:** Intake, inspeksi, estimasi (draft → sent → approved/rejected), dan approval pelanggan.

**Dokumen yang harus dibaca:**
- `prompts/E4-checkin-inspeksi-estimasi.md`
- `docs/02-kebutuhan.md` (FR-SVC-01..06)
- `docs/03-rbac-dan-status.md` (Bagian 6.2 Estimasi)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.4)
- `db/01_schema.sql` (tabel: inspections, estimates, estimate_items, approvals)

**Aksi utama:**
- Check-in (booking atau walk-in) → intake + WO draft
- Inspeksi dengan checklist JSONB
- Estimasi versi 1 dengan item (jasa/barang), harga snapshot
- Kirim estimasi (draft → sent)
- Persetujuan pelanggan (approvals) → estimasi approved
- WO awaiting_approval → approved (butuh estimasi approved)

**Verifikasi:** Tes total estimasi otomatis, tes item terkunci setelah sent, tes persetujuan wajib

---

## Tahap 7: E5 – Work Order dan Progres

**Konteks:** Eksekusi WO dari approved hingga completed.

**Tujuan:** Manajemen WO, pengerjaan mekanik, QC, dan delivery.

**Dokumen yang harus dibaca:**
- `prompts/E5-work-order-dan-progres.md`
- `docs/02-kebutuhan.md` (FR-SVC-07..15)
- `docs/03-rbac-dan-status.md` (Bagian 6.3 Work Order)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.4)
- `db/01_schema.sql` (tabel: work_orders, work_order_items, mechanics, work_order_mechanics, complaints)

**Aksi utama:**
- WO transisi: draft → awaiting_approval → approved → waiting_for_parts/in_progress → quality_control → completed → invoiced → closed
- Assign mekanik ke WO (work_order_mechanics)
- Item WO terkunci setelah invoiced/closed
- QC (quality_control) dengan qc_result pass/fail
- Delivery dan penyerahan kendaraan

**Restriction:** `assigned_only` untuk MEK:work_order.update, `tester_not_the_worker` untuk QC

**Verifikasi:** Tes mesin status WO, otorisasi per mekanik (assigned_only)

---

## Tahap 8: E6.2 – Stok Integrasi WO

**Konteks:** Integrasi stok dengan work order (reservasi dan pemakaian).

**Tujuan:** Reservasi sparepart saat WO approved, part_issues (requested → confirmed), dan mutasi keluar stok.

**Dokumen yang harus dibaca:**
- `prompts/E6-stok-dan-pemakaian.md` (bagian E6.2)
- `docs/02-kebutuhan.md` (FR-INV-07, 08; FR-SVC-11)
- `docs/03-rbac-dan-status.md` (Bagian 4: pembatasan stok)
- `db/01_schema.sql` (tabel: stock_reservations, part_issues, work_order_items)

**Aksi utama:**
- Reservasi aktif terikat ke work_order_item (unique index)
- Mekanik request part_usage (status: requested)
- Gudang konfirmasi (status: confirmed) → buat stock_movement wo_usage
- Reservasi berkurang atau berstatus consumed setelah pemakaian
- v_stock_shortage menampilkan kekurangan per WO

**Verifikasi:** Tes reservasi parsial, tes pemakaian melebihi stok ditolak, tes reservasi melepas saat WO batal

---

## Tahap 9: E7 – Invoice dan Pembayaran

**Konteks:** Tagihan dan pembayaran pelanggan.

**Tujuan:** Invoice dari WO completed, pembayaran, dan status turunan (issued → partially_paid → paid).

**Dokumen yang harus dibaca:**
- `prompts/E7-invoice-dan-pembayaran.md`
- `docs/02-kebutuhan.md` (FR-PAY-01..08)
- `docs/03-rbac-dan-status.md` (Bagian 6.4 Invoice, 6.5 Pembayaran)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.6)
- `db/01_schema.sql` (tabel: invoices, invoice_items, payments)

**Aksi utama:**
- IssueInvoice hanya dari WO Completed
- Invoice_items immutable (hanya INSERT)
- Pembayaran tidak boleh melebihi total invoice (fn_payment_guard)
- Invoice terbit tidak boleh diubah (BR-10); koreksi lewat pembatalan + terbit ulang
- Void pembayaran butuh persetujuan Owner (approval_requests payment_void)
- Status invoice diturunkan dari pembayaran (fn_invoice_recalc)

**Verifikasi:** Tes invoice locked, tes pembayaran melebihi tagihan ditolak, tes void + terbit ulang

---

## Tahap 10: E8 – Dasbor dan Laporan

**Konteks:** Reporting untuk Owner, Admin, Mekanik, Gudang, Kasir.

**Tujuan:** Dasbor operasional dan laporan (revenue, stock, service).

**Dokumen yang harus dibaca:**
- `prompts/E8-dasbor-dan-laporan.md`
- `docs/02-kebutuhan.md` (FR-RPT-01..05)
- `docs/05-layar-ui.md` (layar dasbor)
- `docs/06-kontrak-operasi-dan-api.md` (Bagian 2.7)
- `db/01_schema.sql` (view: v_daily_cash)

**Aksi utama:**
- Dasbor dengan widget per role (widget_by_role restriction)
- Laporan pendapatan (revenue), stok, dan service
- Ekspor CSV untuk laporan
- Restriction: `own_daily_cash_recap_only` untuk KSR

**Verifikasi:** Otorisasi laporan per role, widget ditampilkan sesuai peran

---

## Tahap 11: E9 – Migrasi, UAT, GoLive

**Konteks:** Persiapan produksi, UAT, dan peluncuran.

**Tujuan:** Migrasi data, uji terima pengguna, dan golive.

**Dokumen yang harus dibaca:**
- `prompts/E9-migrasi-uat-dan-golive.md`
- `docs/08-arsitektur-dan-konvensi.md` (Bagian 5 Lingkungan)
- `docs/DEV.md`

**Aksi utama:**
- Pengaturan produksi (HTTPS, DB tanpa hak DDL)
- Cadangan dan restore
- UAT skenario dari `docs/07-skenario-uji.md`
- Dokumentasi akhir untuk pemilik bengkel

**Verifikasi:** Semua tes lulus, staging stabil, UAT disetujui pemilik

---

## Alur Kerja Wajib per Tahapan (dari AGENTS.md Bagian 5)

1. **Baca** – AGENTS.md, prompt epik, dan dokumen yang ditunjuk. Ringkas pemahaman 5–10 baris, sebutkan ID kebutuhan.
2. **Rencanakan** – Daftar langkah kecil, urutan, file yang dibuat/diubah, tes. Jangan menulis kode sebelum rencana ada.
3. **Cabang** – Buat cabang `epik/E{n}-nama`. Jangan bekerja langsung di cabang utama.
4. **Kerjakan bertahap** – Satu fungsi lengkap (Action + tes + UI) sebelum berikutnya. Tulis tes bersama kode.
5. **Verifikasi setiap langkah** – Lint (Pint), analisis statis (Larastan), tes Pest, `scripts/verify-db.sh`. Perbaiki sampai hijau.
6. **Tinjau diri sendiri** – Daftar di prompt epik dan `prompts/review-epic.md`.
7. **Laporan akhir** – Format `AGENTS.md Bagian 8`.

## Aturan Emas (tidak boleh dilanggar)

1. Jangan mengubah `db/01_schema.sql`, `db/02_seed.sql`, `db/03_smoke_test.sql`, `db/04_journey_test.sql`
2. Semua penulisan data lewat `DbContext` (app.user_id, app.reason, app.ip)
3. Stok tidak punya kolom saldo; stok = jumlah stock_movements (append-only)
4. Mutasi stok, audit_logs, status_history, approvals, invoice_items: hanya INSERT
5. Invoice terbit tidak pernah diubah; koreksi lewat pembatalan (Owner) lalu terbit ulang
6. Harga snapshot ke estimasi, item WO, dan invoice saat dibuat
7. Status hanya lewat mesin status (`status_transitions`) + app.reason bila wajib
8. Otorisasi di SERVER untuk setiap Action dengan role_permissions + restriction
9. Tidak ada DELETE pada data bertransaksi; pakai is_active atau status
10. Uang = integer rupiah; tidak ada float
11. Jangan melebihi lingkup MVP (tidak ada chatbot, payment gateway, PO, notifikasi otomatis, portal pelanggan, multi-cabang, integrasi akuntansi)
12. Jangan mengarang aturan bisnis; bila spesifikasi diam, pakai opsi paling sederhana dan aman, catat di DECISIONS-LOG.md
13. Jangan menyimpan atau mencatat rahasia/kata sandi/data pribadi berlebihan

## Perintah Verifikasi

```bash
# Lint
vendor/bin/pint --test

# Static analysis
vendor/bin/phpstan analyse app/

# Tes
vendor/bin/pest

# Repository rules
bash scripts/check-repo-rules.sh

# E0 acceptance (hanya untuk E0)
bash scripts/check-e0.sh

# verify-db (butuh PostgreSQL kosong)
DATABASE_URL=postgresql://... bash scripts/verify-db.sh
```

## Format Laporan Akhir (per epik)

```
# Laporan Epik E{n} – {nama}
## Ringkasan (3–5 kalimat)
## Kebutuhan terpenuhi
| ID | Status | Tes/bukti |
## Yang berubah (file/modul utama, migrasi baru, rute baru)
## Hasil verifikasi (Pest, verify-db, lint)
## Keputusan yang diambil sendiri (juga di DECISIONS-LOG)
## Masalah/risiko/utang teknis
## Saran di luar lingkup (tidak dikerjakan)
## Cara mencoba secara manual
```

---

**Catatan:** File ini akan diperbarui setelah setiap tahapan selesai. AI Agent berikutnya harus membaca file ini dan `AGENTS.md` sebelum memulai kerja.
