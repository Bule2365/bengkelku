# Catatan Keputusan (DECISIONS-LOG)

## E0 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-12 | Arsitektur | Modular monolith, satu basis data PostgreSQL 16 | Transaksi lintas modul harus atomik (ADR-01) |
| 2026-12-12 | Stack | Laravel 11 + Livewire 3 + Tailwind + Pest | Cepat untuk aplikasi formulir dan tabel (ADR-03) |
| 2026-12-12 | Migrasi baseline | Satu migrasi menjalankan db/01_schema.sql + db/02_seed.sql via DB::unprepared() | File SQL memiliki BEGIN/COMMIT sendiri, perlu $withinTransaction = false |
| 2026-12-12 | Gate | Gate::before diarahkan ke Authorizer | Membuat @can('kode.izin') bekerja di Blade dan Livewire |
| 2026-12-12 | Autentikasi | Login custom dengan tabel users skema, password_hash | Tidak membuat tabel users bawaan framework (docs/08 poin 5) |
| 2026-12-12 | Locale/Zona | Bahasa Indonesia, Asia/Jakarta | Kebutuhan pengguna lokal (docs/04) |

## E1 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-15 | Migrasi pengaturan | Migrasi baru (tidak mengedit db/02_seed.sql) untuk kunci workshop_settings E1 | Baseline SQL dan seed tidak boleh diubah (AGENTS.md aturan emas 1) |
| 2026-12-15 | Settings class | Kelas Settings di app/Support dengan cache per request (tag 'settings') dan default aman bila kunci hilang | Memuatnya ulang per request boros; default mencegah error saat kunci belum diisi owner |
| 2026-12-15 | Perubahan harga katalog | ADM mengajukan approval_requests (price_change); Owner menyetujui lewat ApprovalApplierRegistry; harga baru diterapkan setelah disetujui | BR-09: harga katalog tidak mengubah WO/estimasi/invoice lama; restriction price_change_needs_owner di B4 |
| 2026-12-15 | Logika di Controller | Logika CRUD diletakkan di Controller via DbContext (mengikuti pola E0) | Konsisten dengan kode E0 yang ada; belum ada direktori Actions dalam implementasi E0 |
| 2026-12-15 | Non-aktifkan layanan | Pakai is_active = false (tidak ada DELETE) | AGENTS.md aturan emas 9: tidak ada DELETE pada data bertransaksi |

## E2 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-15 | Modul Customer | app/Modules/Customer/{Models,DTO} untuk customer, vehicle, vehicle_ownership_history | Konsisten struktur modul dari E0/E1 (Identity, Settings) |
| 2026-12-15 | Non-aktifkan pelanggan/kendaraan | is_active = false (tidak ada DELETE) | AGENTS.md aturan emas 9; BR-13 pelanggan/kendaraan bertransaksi tidak dihapus |
| 2026-12-15 | Duplikat telepon | Peringatan, tidak blokir impor/pembuatan | FR-CUS-01: duplikat telepon memberi PERINGATAN bukan blokir |
| 2026-12-15 | Impor CSV | All-or-nothing: validasi semua baris dulu, baru tulis dalam satu transaksi | FR-CUS import SET-07 / A16: tidak ada impor sebagian diam-diam |
| 2026-12-15 | Logika di Controller | Logika CRUD di Controller via DbContext (pola E0/E1) | Konsisten; belum ada direktori Actions |
| 2026-12-15 | Impor tanpa library Excel | PHP fgetcsv native untuk CSV; Excel ditunda | Tidak menambah ketergantungan besar (AGENTS.md aturan emas 11) |
