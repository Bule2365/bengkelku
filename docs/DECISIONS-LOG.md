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
