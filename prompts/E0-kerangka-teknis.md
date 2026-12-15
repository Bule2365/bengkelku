# Prompt Epik E0 – Kerangka Teknis dan Fondasi

## Peran dan tujuan
Kamu membangun fondasi yang dipakai semua epik: proyek Laravel DB-first, pembungkus transaksi, otorisasi dari `role_permissions`, autentikasi, audit log, antrean persetujuan Owner, layout dasar, dan CI. Tidak ada fitur bisnis di epik ini.

## Baca dulu (wajib)
`AGENTS.md`; `docs/08-arsitektur-dan-konvensi.md` (seluruhnya); `docs/03-rbac-dan-status.md`; `docs/04-model-data-dan-algoritma.md` Bagian 1–4 dan A17; `docs/06-kontrak-operasi-dan-api.md` Bagian 1 dan 3; `docs/07-skenario-uji.md` Bagian 1 dan 3 (E0); `db/*.sql`.

## Prasyarat
Tidak ada. Ini epik pertama.

## Lingkup (kerjakan)
Kebutuhan (ID eksplisit): FR-AUTH-01, FR-AUTH-02, FR-AUTH-03, FR-AUTH-04, FR-AUTH-05, FR-AUTH-06 (layar audit), FR-AUTH-07 (S), FR-APR-01, FR-APR-02, FR-SET-04 (layanan penomoran), NFR-06, NFR-07, NFR-12, NFR-14.
Layar: AUT-01, AUT-02, SET-05, OWN-05 (kerangka), OWN-06, layout dasar.

## Di luar lingkup
Fitur booking, pelanggan, servis, stok, pembayaran. Pengaturan bengkel (E1). Penerapan jenis permintaan persetujuan tertentu (E1/E6/E7 mendaftarkan penerapnya).

## Rincian pekerjaan

1. **Inisialisasi proyek**
   - Buat proyek Laravel di akar repositori tanpa menimpa `AGENTS.md`, `db/`, `docs/`, `prompts/`, `scripts/`. Pasang Livewire, Tailwind CSS, Pest, Pint, Larastan.
   - Locale `id`, zona waktu aplikasi `Asia/Jakarta` (basis data tetap `timestamptz`), format rupiah.
   - `docker-compose.yml` (aplikasi, PostgreSQL 16, penangkap email), `.env.example`, `Makefile` atau skrip dengan perintah: `up`, `down`, `migrate`, `test`, `db-verify`, `lint`.
   - CI (mis. `.github/workflows/ci.yml` bila repositori di GitHub, atau `scripts/ci.sh` generik): `scripts/check-repo-rules.sh`, lint, analisis statis, buat DB kosong, `scripts/verify-db.sh`, migrasi, Pest. Gagal = tidak boleh digabung.
   - `docs/DEV.md` (versi, perintah, cara menjalankan) dan `docs/DECISIONS-LOG.md` (awal).

2. **Migrasi baseline DB-first** (`docs/08` Bagian 3)
   - Satu migrasi menjalankan `db/01_schema.sql` lalu `db/02_seed.sql`. Tangani `BEGIN/COMMIT` di dalam file (`$withinTransaction = false` atau jalankan lewat `psql`). Dokumentasikan pilihan di `DEV.md`.
   - `scripts/verify-db.sh` lulus pada DB kosong. Tambahkan langkahnya ke CI.
   - Buat peran DB runtime tanpa hak DDL; dokumentasikan.
   - Jangan mengubah file `db/`. Buat `db/CHANGELOG.md` (kosong) untuk migrasi tambahan nanti.

3. **Support** (`app/Support`)
   - `DbContext::transaction($user, $reason, $callback)`: membuka transaksi, `set_config('app.user_id'|'app.reason'|'app.ip', ..., true)` dengan parameter terikat, commit/rollback. Satu-satunya jalur tulis.
   - `DomainError` (kode, pesan Indonesia, HTTP status) dan `ErrorMapper` sesuai `06 Bagian 3` (membaca awalan kode sebelum `:` pada pesan `QueryException`, serta SQLSTATE 23505/23514).
   - `StatusMachine`: membaca `status_transitions`, `allowedTransitions($entityType, $from, $roles)`.
   - `DocumentNumber` memanggil `fn_next_doc_no`.
   - Value object: `Money` (int rupiah, pembulatan setengah ke atas), `Phone` (normalisasi 62...), `PlateNumber`.

4. **Identitas dan akses**
   - Model `User`, `Role`, `Permission` memetakan tabel skema (`docs/08` poin 4–5). Login dengan username atau email, `failed_login_count` dan `locked_until` untuk pembatasan percobaan, `last_login_at`.
   - Ganti kata sandi sendiri; Owner mereset (FR-AUTH-05). Hash Argon2id atau bcrypt.
   - TOTP untuk Owner (FR-AUTH-07, S).
   - Perintah artisan `bengkel:create-owner` untuk membuat Owner pertama (kata sandi diminta interaktif; TIDAK ada kata sandi bawaan di seed).
   - `Authorizer`/Policy: membaca `role_permissions` (gabungan semua peran pengguna) dan `restriction`; cache per permintaan. Fasad atau directive agar `can('booking.create')` bekerja di Blade dan Livewire. Menyediakan antarmuka `RestrictionRule` agar epik berikutnya mendaftarkan aturan pembatasan (mis. `assigned_only`).
   - Middleware: autentikasi, status akun aktif, cabang pengguna.

5. **Layout dan komponen**
   - Shell responsif (360 px sampai desktop), navigasi menurut peran (`docs/05` Bagian 2), halaman 403/404/500 ramah.
   - Komponen: `StatusBadge` (pemetaan `docs/05` Bagian 6), `ReasonDialog` (alasan wajib), tabel berfilter dan paginasi, notifikasi flash, input rupiah, pemilih tanggal.

6. **Audit dan persetujuan**
   - OWN-06 daftar `audit_logs` (filter pelaku, entitas, periode; nilai lama/baru) — hanya baca.
   - OWN-05 daftar `approval_requests` Pending, tampil pengaju, alasan, `payload`; aksi setuju/tolak dengan catatan (A17). Sediakan **registri penerap** (`ApprovalApplier` per `request_type`) yang epik lain isi (E1 `price_change`; E6 `stock_adjustment`, `opname_post` tidak dipakai; E7 `discount`, `payment_void`, `invoice_cancel`). Permintaan tanpa penerap terdaftar tidak boleh disetujui (pesan jelas).
   - Keputusan hanya sekali; penerapan dan pembaruan status permintaan dalam satu transaksi.

7. **Pengguna dan peran** (SET-05, hanya Owner): buat, nonaktifkan, ubah peran (banyak peran), reset kata sandi.

## Aturan bisnis kritis
- Semua tulis lewat `DbContext`. Tidak ada UPDATE/DELETE ke tabel append-only.
- Otorisasi di server untuk setiap Action dan rute.
- Tidak ada kata sandi, token, atau rahasia di repositori atau log.

## Tes wajib
- Pest + PostgreSQL nyata; `verify-db.sh` di CI.
- Login benar/salah, pembatasan percobaan, akun nonaktif, ganti kata sandi.
- **Matriks otorisasi dibangkitkan dari `role_permissions`**: untuk setiap peran × izin, uji diizinkan atau ditolak; uji gabungan beberapa peran.
- `DbContext` menyetel `app.user_id`; audit log memuat pelaku dan alasan saat harga diubah (gunakan tabel `services` sebagai contoh).
- `ErrorMapper`: setiap kode di `06 Bagian 3` terpetakan; `DATA_TIDAK_DAPAT_DIUBAH` menghasilkan 500 + log alarm.
- Penomoran dokumen berurutan di bawah paralelisme (dua proses paralel tidak menghasilkan nomor sama).
- Antrean persetujuan: setujui/tolak sekali saja; tanpa penerap terdaftar ditolak.
- Layout dapat dipakai di 360 px (uji manual atau tes browser).
- UAT-16 (pengguna mencoba fungsi di luar perannya → ditolak 403 dan tidak tampil di menu) dan UAT-17 (penelusuran audit atas perubahan harga dan stok) dijalankan sebagai tes otomatis.

## Kriteria selesai khusus
- Owner dapat login di staging/lokal, membuat pengguna dan peran, menu menyesuaikan peran, perubahan tercatat di audit log.
- CI hijau (check-repo-rules, lint, statis, verify-db lulus semua, Pest).
- `scripts/check-e0.sh` (gerbang penerimaan manusia) lolos. Jalankan sendiri sebelum melapor dan tempel hasilnya di laporan. Berkas yang diperiksanya: `app/Support/DbContext.php`, `ErrorMapper.php`, `StatusMachine.php`, `docs/DEV.md`, `docs/DECISIONS-LOG.md`, `db/CHANGELOG.md`, `tests/Pest.php`, `docker-compose.yml`, `.env.example`, konfigurasi CI, dan migrasi baseline yang membaca `db/01_schema.sql`; semua nama ini WAJIB persis seperti itu.
- `docs/DEV.md` memungkinkan orang lain menjalankan proyek dari nol dalam beberapa perintah.

## Laporan akhir
Format `AGENTS.md` Bagian 8. Sertakan versi stack, cara menjalankan migrasi baseline, dan daftar pustaka yang dipilih.
