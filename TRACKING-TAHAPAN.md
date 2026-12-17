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
| 9 | E7 | Invoice dan Pembayaran | ✅ Selesai | Pint passed, Larastan 0 error, check-repo-rules bersih, 2 tes tahan (DB test butuh PostgreSQL) |
| 10 | E8 | Dasbor dan Laporan | ✅ Selesai | Pint passed, Larastan 0 error, check-repo-rules bersih |
| 11 | E9 | Migrasi, UAT, GoLive | ✅ Selesai | Skrip backup/restore, runbook, checklist keamanan, golive.md, templat CSV, lembar UAT, seed:uat, load-test.sh, panduan per role |

Semua 11 tahapan telah selesai dan di-merge ke branch `main`.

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
6. Harga disalin (snapshot) ke estimasi, item WO, dan invoice saat dibuat
7. Status hanya lewat mesin status (`status_transitions`) + app.reason bila wajib
8. Otorisasi di SERVER untuk setiap Action dengan role_permissions + restriction
9. Tidak ada DELETE pada data bertransaksi; pakai is_active atau status
10. Uang = integer rupiah; tidak ada float
11. Jangan melebihi lingkup MVP (tidak ada chatbot, payment gateway, PO, notifikasi otomatis, portal pelanggan, multi-cabang, integrasi akuntansi)
12. Jangan mengarang aturan bisnis; catat keputusan di DECISIONS-LOG.md
13. Jangan menyimpan atau mencatat rahasia/kata sandi/data pribadi berlebihan di repositori atau log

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
