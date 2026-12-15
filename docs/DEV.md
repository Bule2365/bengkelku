# Dokumentasi Pengembangan – Sistem Manajemen Bengkel (MVP)

## Stack Terpilih

| Komponen | Versi | Alasan |
|----------|-------|--------|
| PHP | 8.4 | Didukung Laravel 11, performa baik |
| Laravel | 11.x | LTS, ekosistem matang, Livewire bawaan |
| Livewire | 3.x | UI reaktif tanpa SPA terpisah |
| Tailwind CSS | 3.x | Styling cepat, responsif 360px–desktop |
| PostgreSQL | 16 | Constraint, trigger, JSONB, advisory lock |
| Pest | 3.x | Testing framework bawaan Laravel |
| Pint | 1.x | Code formatter Laravel |
| Larastan | 3.x | Analisis statis PHP |

## Perintah Setup dan Operasi

### 1. Inisialisasi dari nol

```bash
# Clone repositori
git clone <repo-url>
cd bengkel_ku

# Salin konfigurasi
cp .env.example .env
php artisan key:generate

# Jalankan Docker Compose
make up

# Tunggu database siap, lalu jalankan migrasi baseline
make migrate

# Buat Owner pertama
php artisan bengkel:create-owner

# Jalankan tes
make test

# Verifikasi database kosong (verify-db.sh)
make db-verify

# Lint kode
make lint
```

### 2. Perintah Harian

| Perintah | Keterangan |
|----------|------------|
| `make up` | Menyalurkan semua layanan Docker |
| `make down` | Menghentikan layanan Docker |
| `make migrate` | Menjalankan migrasi baseline ke database |
| `make test` | Menjalankan seluruh tes Pest |
| `make db-verify` | Menjalankan verify-db.sh pada database kosong |
| `make lint` | Memeriksa formatting dengan Pint |
| `make ci` | Menjalankan lint, test, dan db-verify |

### 3. Migrasi Baseline (DB-first)

Satu migrasi (`database/migrations/2026_12_12_000000_baseline_schema.php`) menjalankan `db/01_schema.sql` lalu `db/02_seed.sql` sebagai SQL mentah via `DB::unprepared()`. Migrasi berjalan di luar transaksi framework (`$withinTransaction = false`) karena file SQL mengandung `BEGIN`/`COMMIT` sendiri.

File `db/` tidak pernah diubah. Perubahan skema setelah baseline dilakukan dengan migrasi baru yang dicatat di `db/CHANGELOG.md`.

### 4. Akun Database Runtime

Aplikasi menggunakan akun database dengan hak SELECT/INSERT/UPDATE/DELETE dan EXECUTE fungsi. Tidak ada hak DDL (CREATE/ALTER/DROP/TRUNCATE) dan tidak ada hak menonaktifkan trigger.

### 5. Pembangun UI

```bash
npm run dev      # development mode dengan hot reload
npm run build    # production build
```

## Struktur Repositori

```
app/
  Modules/
    Identity/     # Autentikasi, pengguna, peran, izin
    Settings/     # Pengaturan bengkel
    Approval/     # Antrean persetujuan Owner
    Audit/        # Audit log
    Service/      # Katalog layanan
    Support/      # DbContext, ErrorMapper, StatusMachine, dll.
  Http/
    Controllers/  # Kontroler HTTP
    Middleware/   # Middleware auth dan active
    Requests/     # Form Request validasi
  Providers/      # Service providers
database/
  migrations/     # Migrasi baseline dan tambahan
db/
  01_schema.sql   # Skema dasar (tidak diubah)
  02_seed.sql     # Data awal (tidak diubah)
  03_smoke_test.sql
  04_journey_test.sql
  CHECKSUMS.sha256
  CHANGELOG.md
docs/
  00-..08.md      # Spesifikasi
  DEV.md          # File ini
  DECISIONS-LOG.md # Keputusan agen
prompts/          # Prompt epik E0–E9
scripts/          # verify-db.sh, check-repo-rules.sh, check-e0.sh
tests/            # Unit, Feature, Db, Concurrency
```

## Konvensi Kode

- `declare(strict_types=1)` di semua file PHP
- Nama kelas, metode, variabel dalam Bahasa Inggris
- Teks UI, pesan galat, dokumentasi dalam Bahasa Indonesia
- Satu Action satu operasi publik (`handle`)
- Logika bisnis di Action, bukan Livewire/Controller
- Semua tulis data melalui `DbContext::transaction()`
- Uang selalu integer rupiah (value object `Money`)
- Tidak ada `Model::unguard()`

## Pengujian

- Pest dengan PostgreSQL nyata
- Setiap Action minimal satu tes Pest
- Matriks otorisasi diuji per peran × izin
- `verify-db.sh` harus lulus 32 uji asap + 35 uji perjalanan

## CI

Setiap push/pull request menjalankan:
1. `scripts/check-repo-rules.sh`
2. `vendor/bin/pint --test`
3. `scripts/verify-db.sh` pada database kosong
4. `vendor/bin/pest`
