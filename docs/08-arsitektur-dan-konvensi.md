# 08 – Arsitektur, Konvensi Kode, Lingkungan, dan Keamanan

## 1. Keputusan arsitektur

| ID | Keputusan | Alasan |
| --- | --- | --- |
| ADR-01 | Modular monolith, satu basis data | Tim kecil; transaksi lintas modul (stok, WO, invoice) harus atomik |
| ADR-02 | PostgreSQL 16 | Constraint, trigger, partial unique index, jsonb, kunci baris, advisory lock dipakai langsung oleh aturan bisnis |
| ADR-03 | Laravel (PHP) + Livewire + Tailwind CSS + Pest, satu basis kode tanpa SPA terpisah | Paling cepat untuk aplikasi formulir dan tabel; autentikasi, validasi, penjadwal, antrean siap pakai |
| ADR-04 | Aturan kritis dua lapis: database sebagai pengaman, aplikasi untuk pesan dan validasi dini | Bug di UI atau API tidak dapat melanggar aturan |
| ADR-05 | Mesin status di tabel `status_transitions`; aplikasi membacanya untuk menampilkan aksi sah | Sumber kebenaran tunggal |
| ADR-06 | Stok = ledger mutasi tak berubah; saldo dari `v_stock_balance`; snapshot saldo hanya bila terbukti lambat | Audit; koreksi lewat mutasi pembalik |
| ADR-07 | Kapasitas: maksimal N kendaraan per slot + advisory lock; strategi lain cukup mengganti `fn_slot_load` | Lulus uji balapan |
| ADR-08 | Sesi cookie, kata sandi Argon2id/bcrypt, TOTP untuk Owner, pembatasan login | NFR-06 |
| ADR-09 | Berkas di penyimpanan privat di luar webroot; DB hanya menyimpan path; akses lewat URL bertanda tangan berumur pendek | Data pribadi |
| ADR-10 | Penjadwal (scheduler/queue) untuk kedaluwarsa Pending dan tugas harian | FR-BKG |
| ADR-11 | MVP tanpa notifikasi otomatis; admin memakai tautan `wa.me` dari layar | Menjaga scope |

Pustaka yang disarankan (boleh diganti yang setara dan matang; catat pilihan di `docs/DEV.md`): PDF `barryvdh/laravel-dompdf`; impor/ekspor `openspout/openspout` atau `maatwebsite/excel`; 2FA Laravel Fortify atau `pragmarx/google2fa`; CAPTCHA Cloudflare Turnstile atau hCaptcha lewat interface `CaptchaVerifier`; UUID bawaan Laravel.

## 2. Struktur repositori

```
app/
  Modules/
    Identity/  Settings/  Customer/  Booking/  Service/  Inventory/  Billing/  Approval/  Reporting/
      Actions/     # satu kelas satu operasi (handle)
      Models/      # Eloquent; sesuai tabel di db/
      Policies/    # otorisasi dari role_permissions
      Livewire/    # komponen UI modul
      Data/        # DTO dan Value Object
      Queries/     # pembacaan kompleks (view, laporan)
  Support/         # DbContext, DomainError, ErrorMapper, StatusMachine, Money, Phone, PlateNumber, Clock
database/migrations/   # baseline membaca db/*.sql, lalu migrasi tambahan
db/                    # 01_schema.sql, 02_seed.sql, 03_smoke_test.sql  (JANGAN DIUBAH)
docs/                  # spesifikasi (00..08), DEV.md, DECISIONS-LOG.md
prompts/               # prompt epik
scripts/               # verify-db.sh, backup, dsb.
tests/                 # Unit, Feature, Db, Concurrency
```

## 3. Integrasi framework dengan skema yang sudah ada (DB-first)

1. **Migrasi baseline**: satu migrasi membaca `db/01_schema.sql` lalu `db/02_seed.sql` dan menjalankannya sebagai SQL mentah. Kedua file mengandung `BEGIN; ... COMMIT;`, jadi migrasi harus berjalan di luar transaksi migrasi framework (mis. `public $withinTransaction = false;`) ATAU file dijalankan lewat `psql` pada langkah setup dev/CI. Pilih yang berhasil dan dokumentasikan di `docs/DEV.md`. Jangan mengubah isi file `db/`.
2. Ekstensi `pg_trgm` diperlukan. Pastikan peran database yang menjalankan migrasi boleh `CREATE EXTENSION` (di produksi dapat disiapkan sekali oleh administrator).
3. **Akun database aplikasi** untuk runtime: hak SELECT/INSERT/UPDATE/DELETE pada tabel dan EXECUTE fungsi; TANPA hak DDL (CREATE/ALTER/DROP/TRUNCATE) dan tanpa hak menonaktifkan trigger. Migrasi memakai akun terpisah.
4. **Model Eloquent**: kunci primer `uuid`, `$incrementing = false`, `$keyType = 'string'`; `public $timestamps = false` (kolom waktu dan `*_by` diisi database/trigger). Model tabel append-only (`stock_movements`, `audit_logs`, `status_history`, `approvals`, `invoice_items`) hanya menyediakan INSERT dan baca; jangan memanggil `update()`/`delete()`.
5. **Pengguna dan autentikasi**: model pengguna memakai tabel `users` bawaan skema (kolom `password_hash`, bukan `password`; `getAuthPassword()` mengembalikan `password_hash`). Kolom `failed_login_count`, `locked_until`, `two_factor_*` dipakai untuk pembatasan login dan 2FA. Jangan membuat tabel `users` bawaan framework.
6. **Enum** database dipetakan ke PHP backed enum; label Indonesia di satu tempat.
7. **Uang** selalu `int` rupiah di PHP (value object `Money`); jangan memakai float. Kuantitas sebagai string desimal atau `numeric`; pembulatan HPP dan pajak setengah ke atas dengan fungsi tunggal yang diuji.
8. **Pembaca status**: kelas `StatusMachine` membaca `status_transitions` (cache per permintaan) untuk aksi sah per peran.
9. **Penanganan galat DB**: `ErrorMapper` menerjemahkan `QueryException` menurut `06 Bagian 3`; tidak ada pesan SQL mentah ke pengguna.
10. **DbContext**: satu-satunya jalan menulis data. Membuka transaksi, menyetel `app.user_id/app.reason/app.ip`, menjalankan closure, commit/rollback.

## 4. Konvensi kode

- PHP `declare(strict_types=1)`; format otomatis (Laravel Pint); analisis statis (PHPStan/Larastan) pada level yang disepakati di `DEV.md`.
- Nama kelas, metode, dan variabel dalam Bahasa Inggris; teks UI, pesan galat, komentar bisnis, dan dokumentasi dalam Bahasa Indonesia.
- Satu Action satu operasi publik (`handle`). Logika bisnis tidak di Livewire/Controller. Livewire/Controller: validasi input, panggil Action, tampilkan hasil.
- Validasi input di Form Request atau aturan Livewire; aturan bisnis di Action.
- Tidak ada query langsung ke tabel modul lain; pakai Action/Query milik modul itu.
- Commit kecil dan bermakna (Conventional Commits, mis. `feat(booking): tolak slot penuh`). Satu cabang per epik: `epik/E3-booking-jadwal`.
- Setiap Action baru punya minimal satu tes Pest. Setiap aturan bisnis di `02-kebutuhan.md` punya tes.
- Tidak ada rahasia di repositori. `.env.example` lengkap tanpa nilai sensitif.

## 5. Lingkungan

| Lingkungan | Isi |
| --- | --- | 
| Lokal | Docker Compose: aplikasi, PostgreSQL 16, penangkap email (mis. Mailpit). Perintah standar di `Makefile` atau skrip: `up`, `down`, `migrate`, `seed`, `test`, `db-verify`, `lint` |
| CI | Tiap push: `scripts/check-repo-rules.sh`, lint, analisis statis, buat DB kosong, jalankan `scripts/verify-db.sh` (HARUS 32/32), migrasi tambahan, seluruh tes Pest. Gagal = tidak boleh digabung |
| Staging | Struktur sama dengan produksi, tanpa data nyata. Deploy dari cabang utama. Dipakai demo dan UAT |
| Produksi | HTTPS wajib; DB tidak terbuka ke publik; akun DB runtime tanpa hak DDL; deploy dengan persetujuan |
| Cadangan | Dump harian terenkripsi + salinan di luar server; retensi 30 hari; lampiran ikut; uji restore sebelum go-live dan tiap kuartal |
| Pemantauan | Log terstruktur dengan `request_id`; uptime monitor; peringatan galat 5xx dan job gagal; peringatan khusus bila `DATA_TIDAK_DAPAT_DIUBAH` muncul |
| Rahasia | Variabel lingkungan atau secret manager |

## 6. Daftar periksa keamanan (NFR-06, NFR-07)

- CSRF aktif di semua form; XSS: keluaran di-escape (hindari HTML mentah dari input pengguna); injeksi SQL: parameter terikat, jangan menyusun SQL dari input.
- Mass assignment: `$fillable` eksplisit atau DTO; tidak ada `Model::unguard()`.
- IDOR: setiap pembacaan/penulisan memeriksa kepemilikan (`branch_id`, WO yang ditugaskan untuk mekanik).
- Unggah berkas: validasi tipe MIME dan ekstensi, ukuran maksimum, nama acak, simpan di luar webroot, sajikan lewat URL bertanda tangan; jangan mengeksekusi berkas unggahan.
- Pembatasan laju: login, form publik, impor. Kunci per IP dan per identitas.
- Header keamanan (HSTS, X-Content-Type-Options, frame-ancestors); cookie sesi `Secure`, `HttpOnly`, `SameSite=Lax`.
- Kata sandi: hash kuat; kebijakan panjang minimal; tidak pernah dicatat di log.
- Log tidak memuat kata sandi, token, atau data pribadi berlebihan.
- Peran dan izin diperiksa SERVER-side di setiap Action; pengujian otorisasi dibangkitkan dari `role_permissions`.
- Data pribadi: catat persetujuan, batasi akses menurut peran, jangan menampilkan telepon/alamat ke Mekanik (restriction).

## 7. Keputusan teknis yang dicatat agen

Agen mencatat di `docs/DEV.md`: versi PHP/Laravel/Livewire/PostgreSQL yang dipakai, perintah setup dan tes, pustaka yang dipilih beserta alasan singkat, cara menjalankan migrasi baseline, dan masalah yang ditemui. Keputusan produk yang diambil sendiri oleh agen dicatat di `docs/DECISIONS-LOG.md`.
