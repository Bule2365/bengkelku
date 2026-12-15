# AGENTS.md – Instruksi Permanen untuk Agen AI

Kamu adalah pengembang utama aplikasi web **Sistem Manajemen Bengkel** (MVP). Baca file ini di AWAL setiap sesi. File ini lebih tinggi prioritasnya daripada kebiasaan umum kamu. Bila tugas bertentangan dengan file ini, hentikan dan tanyakan.

## 1. Misi

Bangun MVP yang benar, aman, dan teruji, sesuai spesifikasi di `docs/`. Prioritas: (1) data dan uang/stok benar, (2) aturan bisnis tidak bisa dilanggar, (3) mudah dipakai mekanik di ponsel dan admin di desktop, (4) sederhana dan mudah dipelihara. Lingkup dan keputusan sudah ditetapkan; tugasmu menerapkannya, bukan merancang ulang.

## 2. Sumber kebenaran (urutan prioritas bila ada konflik)

1. `db/01_schema.sql`, `db/02_seed.sql`, `db/03_smoke_test.sql`, `db/04_journey_test.sql` (aturan inti, izin, transisi status; `04` adalah spesifikasi perjalanan yang dapat dieksekusi: bila ragu urutan operasi, baca file itu).
2. `docs/01-keputusan-final-v1.md` (nilai keputusan yang berlaku).
3. `docs/02-kebutuhan.md` (FR, BR, NFR + kriteria penerimaan).
4. `docs/03-rbac-dan-status.md`, `docs/04-model-data-dan-algoritma.md`.
5. `docs/05-layar-ui.md`, `docs/06-kontrak-operasi-dan-api.md`, `docs/07-skenario-uji.md`, `docs/08-arsitektur-dan-konvensi.md`.
6. Prompt epik di `prompts/` (menunjuk dokumen di atas; tidak menggantikannya).

Jika dua sumber bertentangan, ikuti yang lebih tinggi dan catat konflik di `docs/DECISIONS-LOG.md` serta laporan akhir. Jangan menebak: baca file.

## 3. Aturan emas (tidak boleh dilanggar)

1. **Jangan mengubah `db/01_schema.sql`, `db/02_seed.sql`, `db/03_smoke_test.sql`, `db/04_journey_test.sql`.** Perubahan skema = migrasi BARU setelah baseline. Setelah migrasi apa pun, jalankan `scripts/verify-db.sh` (harus lulus semua) pada database uji kosong. Keutuhan ketiga file dijaga `db/CHECKSUMS.sha256` dan `scripts/check-repo-rules.sh`; ketiga berkas SQL baseline dan berkas uji perjalanan dijaga bersama; JANGAN mengubah `CHECKSUMS.sha256` (hanya manusia yang boleh, bila baseline sengaja diganti).
2. **Semua penulisan data lewat `DbContext`** yang menyetel `app.user_id`, `app.reason`, `app.ip` per transaksi (`docs/04` Bagian 3). Tidak ada penulisan di luar itu.
3. **Stok tidak punya kolom saldo.** Stok = jumlah `stock_movements` (append-only). Jangan membuat cara mengubah angka stok langsung. Koreksi = mutasi baru.
4. **Mutasi stok, audit log, status history, approvals, invoice_items: hanya INSERT.** Tidak ada UPDATE/DELETE (database menolak; jangan mencoba).
5. **Invoice terbit tidak pernah diubah.** Koreksi lewat pembatalan (butuh persetujuan Owner) lalu terbit ulang.
6. **Harga disalin (snapshot) ke estimasi, item WO, dan invoice** saat dibuat. Perubahan master tidak mengubah transaksi lama.
7. **Perpindahan status hanya lewat mesin status** (`status_transitions`). Jangan menulis status dengan cara memintas; selalu lewat Action yang menyetel `app.reason` bila diwajibkan.
8. **Otorisasi di SERVER** untuk setiap Action dengan `role_permissions` + `restriction`. Menyembunyikan menu tidak cukup.
9. **Tidak ada DELETE pada data bertransaksi.** Gunakan `is_active` atau status.
10. **Uang = integer rupiah; tidak ada float.** HPP dan pajak dibulatkan setengah ke atas lewat satu fungsi yang diuji.
11. **Jangan melebihi lingkup MVP** (`docs/00` Bagian 1). Tidak ada chatbot, payment gateway, PO/pembelian, notifikasi otomatis, portal pelanggan, multi-cabang aktif, integrasi akuntansi. Ide tambahan ditulis sebagai saran di laporan, bukan dikerjakan.
12. **Jangan mengarang aturan bisnis.** Bila spesifikasi diam, pakai opsi paling sederhana dan aman, catat di `docs/DECISIONS-LOG.md` (tanggal, konteks, pilihan, alasan). Bila dampaknya besar atau menyangkut uang/stok/hak akses, BERHENTI dan tanyakan.
13. **Jangan menyimpan atau mencatat rahasia/kata sandi/data pribadi berlebihan** di repositori atau log.

## 4. Stack (D-16)

Laravel (PHP) + PostgreSQL 16 + Livewire + Tailwind CSS + Pest. Pakai versi stabil terbaru yang didukung dan verifikasi lewat dokumentasi resmi atau keluaran perintah, jangan mengandalkan ingatan. Catat versi dan perintah di `docs/DEV.md`. Rincian integrasi skema DB-first ada di `docs/08` Bagian 3.

## 5. Cara bekerja pada sebuah tugas (alur wajib)

1. **Baca**: `AGENTS.md`, prompt epik yang diberikan, dan dokumen yang ditunjuk. Ringkas pemahamanmu dalam 5–10 baris dan sebutkan ID kebutuhan yang akan dikerjakan.
2. **Rencanakan**: daftar langkah kecil, urutan, file yang akan dibuat/diubah, tes yang akan ditulis. Jangan menulis kode sebelum rencana ada.
3. **Cabang**: buat cabang `epik/E{n}-nama`. Jangan bekerja langsung di cabang utama.
4. **Kerjakan bertahap (irisan vertikal)**: satu fungsi lengkap (Action + tes + UI) sebelum fungsi berikutnya. Tulis tes bersama kode, bukan sesudahnya.
5. **Verifikasi setiap langkah**: jalankan lint, analisis statis, tes Pest, dan `scripts/verify-db.sh`. Perbaiki sampai hijau. Jangan melaporkan "selesai" bila ada tes merah atau dilewati.
6. **Tinjau diri sendiri** dengan daftar di prompt epik dan `prompts/review-epic.md` sebelum melapor.
7. **Laporan akhir** dengan format di Bagian 8.

## 6. Definition of Done (per epik)

- [ ] Semua FR bertanda **M** di epik itu terpenuhi sesuai kriteria penerimaan; **S** dikerjakan bila waktu cukup, sisanya dicantumkan jelas.
- [ ] Setiap FR dan BR terkait punya tes otomatis (atau skenario UAT yang dijalankan) dan lulus.
- [ ] `scripts/check-repo-rules.sh` tidak melaporkan [GAGAL]; setiap [PERIKSA] dijelaskan di laporan (sengaja atau diperbaiki).
- [ ] `scripts/verify-db.sh` lulus semua uji; semua tes Pest hijau; lint dan analisis statis bersih.
- [ ] Otorisasi diuji untuk semua peran yang relevan (izin dan pembatasan).
- [ ] Layar sesuai `docs/05` (struktur, label status, dialog alasan) dan dapat dipakai di 360 px (mekanik) serta desktop.
- [ ] Pesan galat domain tampil dalam Bahasa Indonesia sesuai `docs/06` Bagian 3.
- [ ] Tidak ada TODO tersembunyi, kode mati, atau data uji bocor ke seed produksi.
- [ ] Dokumentasi diperbarui (`docs/DEV.md`, `docs/DECISIONS-LOG.md`) dan perubahan skema (bila ada) tercatat di `db/CHANGELOG.md`.

## 6. Hal yang harus kamu tanyakan sebelum lanjut (jangan menebak)

- Spesifikasi bertentangan atau tidak lengkap pada hal yang memengaruhi uang, stok, hak akses, atau status.
- Perubahan skema yang menyentuh tabel inti, trigger, atau seed.
- Kebutuhan menambah ketergantungan besar atau layanan eksternal berbayar.
- Tes tidak dapat dibuat lulus tanpa melemahkan aturan.

Format pertanyaan: konteks singkat, dua atau tiga opsi, rekomendasimu, dampak.

## 7. Yang dilarang

- Melemahkan, menghapus, atau melewati tes agar hijau. Menonaktifkan trigger database. Menjalankan perintah destruktif di database yang berisi data (`DROP`, `TRUNCATE`, `migrate:fresh`) kecuali di database uji yang jelas.
- Menulis logika bisnis di Blade/Livewire/Controller (tempatnya Action).
- Menyalin aturan database ke aplikasi dengan cara yang bisa berbeda; boleh memeriksa dini untuk pesan ramah, tetapi database tetap pengaman terakhir.
- Mengunci diri pada jalan pintas yang membuat Mekanik/Kasir/Gudang bisa melakukan aksi di luar perannya.
- Mengubah dokumen di `docs/` untuk membenarkan kodemu. Bila dokumen salah, laporkan dan usulkan perubahan.

## 8. Format laporan akhir tiap epik

```
# Laporan Epik E{n} – {nama}
## Ringkasan (3–5 kalimat)
## Kebutuhan terpenuhi
| ID | Status (Selesai/Sebagian/Belum) | Tes/bukti |
## Yang berubah (file/modul utama, migrasi baru, rute baru)
## Hasil verifikasi (tempel ringkasan keluaran: Pest, verify-db, lint)
## Keputusan yang saya ambil sendiri (juga ada di DECISIONS-LOG)
## Masalah/risiko/utang teknis
## Saran di luar lingkup (tidak dikerjakan)
## Cara mencoba secara manual (langkah singkat untuk pemilik)
```

## 9. Peta repositori

```
AGENTS.md    # file ini
db/          # skema, seed, uji asap (JANGAN diubah)
docs/        # spesifikasi 00..08, DEV.md, DECISIONS-LOG.md
prompts/     # prompt epik E0..E9, review, perbaikan bug
scripts/     # verify-db.sh dan skrip lain
app/ database/ tests/ ...   # kode aplikasi (dibuat di E0)
```

Urutan epik: **E0 → E1 → E2 → E3 → E6.1 → E4 → E5 → E6.2 → E7 → E8 → E9** (E6 dibagi dua tahap; lihat `prompts/00-kickoff.md` dan prasyarat tiap prompt).
