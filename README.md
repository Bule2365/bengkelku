# Sistem Manajemen Bengkel

Aplikasi manajemen bengkel (MVP) berbasis Laravel 11, PostgreSQL 16, dan Tailwind CSS. Sistem ini dirancang untuk membantu pemilik bengkel, admin, mekanik, petugas gudang, dan kasir dalam mengelola operasional harian mulai dari booking pelanggan hingga invoice dan pembayaran.

## Stack Teknologi

- Laravel 11 (PHP 8.4)
- PostgreSQL 16
- Tailwind CSS
- Pest (pengujian)
- Pint (pemformatan kode)
- PHPStan (analisis statis)
- Docker Compose (lingkungan pengembangan)

## Fitur yang Tersedia

### E0 – Kerangka Teknis dan Fondasi
- Autentikasi (login, logout, ganti kata sandi)
- Manajemen pengguna dan peran (RBAC)
- Audit log
- Antrean persetujuan Owner
- Dokumentasi teknis dan CI

### E1 – Pengaturan dan Katalog
- Pengaturan bengkel (jam buka, kapasitas slot, templat inspeksi)
- Katalog layanan (CRUD layanan, harga, durasi)
- Kalender bisnis (hari libur, jam khusus)
- Persetujuan perubahan harga oleh Owner

### E2 – Pelanggan dan Kendaraan
- Manajemen pelanggan (CRUD, pencarian, nonaktifkan)
- Manajemen kendaraan (nomor polisi, merek, model, tahun)
- Riwayat kepemilikan kendaraan
- Impor pelanggan dari CSV

### E3 – Booking dan Jadwal
- Booking publik melalui web
- Manajemen booking oleh admin
- Daftar slot berdasarkan kapasitas dan jam buka
- Perlindungan form publik (CAPTCHA, honeypot, rate limiting)
- Penjadwal otomatis pembatalan booking kedaluwarsa

## Struktur Repositori

```
app/               # Kode aplikasi (controllers, models, support, modules)
database/          # Migrasi dan seeder
db/                # Skema SQL, seed, dan uji basis data (tidak diubah)
docs/              # Spesifikasi dan dokumentasi keputusan
prompts/           # Prompt epik E0 sampai E9
resources/         # Tampilan Blade dan aset frontend
routes/            # Rute web dan konsol
tests/             # Uji Pest
scripts/           # Verifikasi basis data dan aturan repositori
```

## Cara Menjalankan Secara Lokal

1. Salin `.env.example` ke `.env` dan isi konfigurasi yang diperlukan.
2. Hasilkan kunci aplikasi: `php artisan key:generate`
3. Pastikan PostgreSQL 16 berjalan dan buat database.
4. Jalankan migrasi: `php artisan migrate`
5. Buat Owner pertama: `php artisan bengkel:create-owner`
6. Jalankan server pengembangan: `php artisan serve`
7. Buka `http://localhost:8000/login` dan masuk dengan kredensial Owner.

## Peran Pengguna

- Owner: seluruh pengaturan, persetujuan, laporan, dan manajemen akun.
- Admin: booking, pelanggan, check-in, estimasi, dan WO.
- Mekanik: inspeksi, pengerjaan, dan progres WO.
- Petugas Gudang: master sparepart, penerimaan, dan stok.
- Kasir: invoice dan pembayaran.

## Dokumentasi

Spesifikasi lengkap tersedia di direktori `docs/`. Laporan akhir setiap epik tersedia sebagai berkas `LAPORAN-E{n}.md` di root repositori.

## Lisensi

Proyek ini dikembangkan sebagai bagian dari MVP Sistem Manajemen Bengkel.