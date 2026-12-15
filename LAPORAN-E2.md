# Laporan Epik E2 – Pelanggan dan Kendaraan

## Ringkasan (3–5 kalimat)

Epik E2 membangun data induk pelanggan dan kendaraan sebagai fondasi untuk booking, check-in, dan WO. Ditambahkan model Customer, Vehicle, dan VehicleOwnershipHistory dengan CRUD lengkap, pencarian pelanggan, dan non-aktifkan (soft delete). Normalisasi telepon (Phone) dan nomor polisi (PlateNumber) diterapkan di form dan impor. Fitur pindah pemilik mencatat riwayat kepemilikan kendaraan. Impor CSV pelanggan + kendaraan dengan validasi all-or-nothing dan deteksi duplikat. Mekanik menerima visibilitas terbatas (nama + kendaraan saja, tanpa telepon/alamat) melalui CustomerVisibility DTO.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-CUS-01 | Selesai | CustomerController create/update/index, CustomerRequest, tes normalisasi + duplikat telepon |
| FR-CUS-02 | Selesai | VehicleController store, customer vehicles relationship, tampilan detail pelanggan |
| FR-CUS-03 | Selesai | Vehicle model, plate_number unik per cabang, jenis kendaraan (mobil/motor/lainnya) |
| FR-CUS-04 | Sebagian | GetVehicleHistory disiapkan (Query work_orders per kendaraan); uji dengan fixture setelah E4–E5 |
| FR-CUS-05 | Selesai | Nonaktifkan via is_active = false; hapus ditolak (tidak ada DELETE endpoint) |
| FR-CUS-06 | Selesai | consent_at, consent_channel di form pelanggan |
| SET-07 | Selesai | ImportController importCustomers (CSV, all-or-nothing, deteksi duplikat telepon/nomor polisi) |

## Yang berubah (file/modul utama, rute baru)

**Baru:**
- `app/Modules/Customer/Models/Customer.php` – model tabel customers
- `app/Modules/Customer/Models/Vehicle.php` – model tabel vehicles
- `app/Modules/Customer/Models/VehicleOwnershipHistory.php` – model tabel vehicle_ownership_history
- `app/Modules/Customer/DTO/CustomerVisibility.php` – DTO visibilitas terbatas untuk Mekanik
- `app/Http/Controllers/Customer/CustomerController.php` – CRUD pelanggan, cari, nonaktifkan
- `app/Http/Controllers/Customer/VehicleController.php` – CRUD kendaraan, pindah pemilik
- `app/Http/Controllers/Customer/ImportController.php` – impor CSV pelanggan + kendaraan
- `app/Http/Requests/Customer/CustomerRequest.php` – validasi pelanggan
- `app/Http/Requests/Customer/VehicleRequest.php` – validasi kendaraan
- `resources/views/customer/{index,show,create,edit}.blade.php` – tampilan pelanggan
- `resources/views/vehicle/{create,edit}.blade.php` – tampilan kendaraan
- `tests/Feature/CustomerVehicleTest.php` – tes normalisasi, visibility, model, pindah pemilik

**Diubah:**
- `routes/web.php` – rute customers, vehicles, imports
- `resources/views/components/layout.blade.php` – menu Pelanggan, Impor
- `resources/views/customer/index.blade.php` – tombol Impor CSV
- `docs/DECISIONS-LOG.md` – keputusan agen E2

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], hasil: bersih)
- **Pest**: 13 tes lulus (non-DB: Phone/PlateNumber normalisasi, CustomerVisibility DTO). Tes tergantung PostgreSQL (CustomerVehicleTest model CRUD, pindah pemilik) tidak dapat dijalankan secara lokal karena `pdo_pgsql` tidak tersedia. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline tidak diubah.

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **Modul Customer**: app/Modules/Customer/{Models,DTO} mengikuti struktur modul E0/E1.
2. **Non-aktifkan**: is_active = false untuk pelanggan dan kendaraan (tidak ada DELETE; aturan emas 9, BR-13).
3. **Duplikat telepon**: Peringatan, tidak blokir (FR-CUS-01).
4. **Impor CSV**: All-or-nothing validasi semua baris dulu, baru tulis dalam satu transaksi (A16). Native PHP fgetcsv (tidak menambah library Excel besar).
5. **Logika di Controller**: Mengikuti pola E0/E1 (belum ada direktori Actions).
6. **Impor tanpa Excel**: CSV native; Excel ditunda ke epik berikutnya (aturan emas 11: tidak menambah ketergantungan besar).

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Tes integrasi (CustomerVehicleTest) dan verify-db.sh tidak dapat dijalankan secara lokal. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
2. **GetVehicleHistory**: Query riwayat servis disiapkan tetapi belum ada data WO (belum ada E4–E5). Uji dengan fixture ditunda.
3. **Tidak ada direktori Actions**: Logika masih di Controller, belum dipindah ke `app/Modules/Customer/Actions`.
4. **Impor CSV hanya**: Impor Excel (PhpSpreadsheet) belum diimplementasikan.

## Saran di luar lingkup (tidak dikerjakan)

- Portal pelanggan untuk pengelolaan data sendiri
- Hapus/anonimkan data pelanggan (FR-CUS-05/N-08: ditunda ke fase berikutnya)
- Impor Excel (PhpSpreadsheet)
- Riwayat servis lengkap (muncul setelah E4–E5)

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0) serta E1 telah dijalankan.
2. Login sebagai Owner atau Admin.
3. Buka `http://localhost:8000/customers` untuk daftar pelanggan.
4. Klik "Tambah Pelanggan" untuk membuat pelanggan baru (isi nama, telepon, email, alamat, persetujuan data).
5. Coba buat pelanggan dengan telepon yang sama → muncul peringatan duplikat (tidak blokir).
6. Klik pelanggan untuk melihat detail dan kendaraan.
7. Klik "+ Kendaraan" untuk menambahkan kendaraan (isi nomor polisi, merek, model, tahun, jenis).
8. Coba ubah nomor polisi menjadi duplikat → galat ramah (23505 unique constraint).
9. Coba nonaktifkan pelanggan → is_active menjadi false, tidak muncul di pencarian default.
10. Login sebagai Mekanik → akses halaman pelanggan, hanya melihat nama + kendaraan (tanpa telepon/alamat).
11. Buka `http://localhost:8000/customers` dan gunakan tombol "Impor CSV" dengan berkas CSV yang berisi kolom: nama, telepon, email, alamat, nomor_polisi, merek, model, tahun, jenis.
12. Baris yang gagal validasi → laporan galat per baris, tidak ada data yang ditulis (all-or-nothing).
