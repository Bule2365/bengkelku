# Laporan Epik E4 – Check-in, Inspeksi, Estimasi, dan Persetujuan

## Ringkasan (3–5 kalimat)

Epik E4 membangun alur penerimaan kendaraan hingga persetujuan pelanggan sebagai inti perlindungan dari sengketa biaya (BR-01). Implementasi mencakup check-in (intake + WO Draft dalam satu transaksi), inspeksi berbasis templat JSONB, estimasi versi dengan snapshot harga jasa dan sparepart, pencatatan persetujuan pelanggan (setuju/tolak) dengan bukti, dan sinkronisasi item WO dari estimasi yang disetujui. Antarmuka stok sementara (`NullStockReservationService`) disiapkan untuk diganti implementasi nyata di E6.2. Semua tulis data melalui `DbContext` dan otorisasi per `role_permissions` dengan restriction `assigned_only` untuk Mekanik.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-SVC-01 | Selesai | CheckInController, Intake + WO Draft dalam satu transaksi, walk-in |
| FR-SVC-02 (S) | Belum | Lampiran foto pada check-in dan inspeksi (S, ditunda) |
| FR-SVC-03 | Selesai | InspectionController, checklist JSONB, finding note |
| FR-SVC-04 | Selesai | EstimateController, item jasa/sparepart dengan harga snapshot, total otomatis |
| FR-SVC-05 | Selesai | CustomerDecisionController, setuju/tolak, nama, kanal, waktu, bukti |
| FR-SVC-06 | Selesai | EstimateRevisionController, revisi kumulatif, versi lama superseded |
| FR-SVC-07 | Selesai | WorkOrderController, sinkron item WO dari estimasi approved, WO Approved |
| FR-BKG-08 | Selesai | Check-in dari booking → booking checked_in |

## Yang berubah (file/modul utama, rute baru)

**Baru:**
- `app/Modules/Service/Models/{Intake,WorkOrder,Inspection,Estimate,EstimateItem,Approval,WorkOrderItem,Mechanic,WorkOrderMechanic,Complaint,Attachment}.php` – model Eloquent Service
- `app/Modules/Inventory/Contracts/StockReservationService.php` – interface reservasi stok
- `app/Modules/Inventory/Contracts/NullStockReservationService.php` – implementasi null (diganti E6.2)
- `app/Http/Controllers/Service/{CheckIn,WorkOrder,Inspection,Estimate,EstimateRevision,CustomerDecision}Controller.php` – controller E4
- `app/Http/Requests/Service/{CheckIn,Inspection,EstimateItem,CustomerDecision,WorkOrderTransition}Request.php` – validasi
- `resources/views/service/checkin/create.blade.php` – SVC-01 check-in
- `resources/views/service/work-orders/{index,show}.blade.php` – SVC-02, SVC-03 WO detail
- `resources/views/service/inspection/{create,edit}.blade.php` – SVC-04 inspeksi
- `resources/views/service/estimate/{create,revise}.blade.php` – SVC-05, SVC-07 estimasi dan revisi
- `resources/views/service/approval/create.blade.php` – SVC-06 keputusan pelanggan
- `tests/Feature/E4Test.php` – tes check-in, estimasi, persetujuan, revisi, otorisasi

**Diubah:**
- `routes/web.php` – rute service (check-in, work-orders, inspection, estimate, decision)
- `app/Providers/AppServiceProvider.php` – binding `StockReservationService` ke `NullStockReservationService`
- `resources/views/components/layout.blade.php` – menu Check-in, Work Order
- `db/CHANGELOG.md`, `docs/DECISIONS-LOG.md` – dokumentasi perubahan

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], 1 [PERIKSA] cast float HPP dari E6.1)
- **Pest**: 15 tes non-DB lulus; 13 tes E4 tergantung PostgreSQL tidak dapat dijalankan secara lokal karena `pdo_pgsql` tidak tersedia. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata (`make test`).
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline tidak diubah.

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **Model Service**: Mengikuti pola model E0-E3 (UUID PK, `$timestamps = false`, `$incrementing = false`, boot Str::uuid()).
2. **Logika di Controller**: Mengikuti pola E0-E3 (logika di Controller via DbContext, belum ada direktori Actions).
3. **NullStockReservationService**: Disediakan sebagai implementasi kosong untuk E4; E6.2 akan mengganti dengan implementasi nyata yang menulis ke `stock_reservations`.
4. **Snapshot harga**: Harga disalin dari `services.default_price` (jasa) dan `spareparts.sell_price` (barang) saat item estimasi dibuat; perubahan master tidak mengubah estimasi lama (BR-09).
5. **Revisi kumulatif**: Revisi menyalin semua item dari versi approved terakhir, item baru ditandai `is_additional`; versi lama ditandai `superseded` (N-05).
6. **Persetujuan penolakan**: Estimasi ditolak → WO dibatalkan tanpa biaya (D-11); estimasi disetujui → WO Approved + item WO dibuat dengan snapshot harga jual dan HPP.
7. **Restriction assigned_only**: Mekanik hanya dapat mengakses WO yang ditugaskan kepadanya melalui `work_order_mechanics`.

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Extension PHP untuk PostgreSQL tidak terinstal. Tes integrasi (E4Test) dan verify-db.sh tidak dapat dijalankan secara lokal.
2. **Tidak ada direktori Actions**: Logika masih di Controller, belum dipindah ke `app/Modules/Service/Actions` seperti dianjurkan docs/06.
3. **Lampiran foto (FR-SVC-02, S)**: Belum diimplementasikan (S, ditunda). Perlu penyimpanan file privat sesuai docs/08 Bagian 6.
4. **StatusHistory model**: Tidak dibuat model terpisah; status_history diakses langsung via DB::table di controller.
5. **Walk-in kapasitas**: Walk-in tidak diblokir saat slot penuh (D-02), hanya peringatan ditampilkan.

## Saran di luar lingkup (tidak dikerjakan)

- Lampiran foto pada check-in dan inspeksi (FR-SVC-02, S)
- Notifikasi otomatis ke pelanggan saat estimasi dikirim
- Portal pelanggan untuk menyetujui estimasi secara online
- Integrasi WhatsApp untuk pengiriman estimasi

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0), E1, E2, E3, E6.1 telah dijalankan.
2. Login sebagai Owner atau Admin.
3. Buka `http://localhost:8000/service/checkin` untuk check-in kendaraan (pilih pelanggan dan kendaraan, isi kilometer dan keluhan, WO Draft dibuat otomatis).
4. Buka `http://localhost:8000/service/work-orders` untuk daftar WO.
5. Klik WO untuk lihat detail (SVC-03): tab Ringkasan, Inspeksi, Estimasi, Item, Riwayat status.
6. Klik "Inspeksi" untuk mengisi daftar periksa dari templat dan catatan temuan.
7. Klik "Buat Estimasi" untuk menambahkan item jasa dan sparepart dengan harga snapshot.
8. Klik "Kirim Estimasi" (hanya Admin) untuk mengubah status ke sent dan WO ke awaiting_approval.
9. Buka "Catat Keputusan Pelanggan" untuk mencatat setuju/tolak dengan nama, kanal, dan bukti.
10. Jika disetujui: estimasi approved, WO approved, item WO dibuat dengan snapshot harga.
11. Jika ditolak: estimasi rejected, WO dibatalkan tanpa biaya.
12. Klik "Revisi Estimasi" untuk membuat versi baru kumulatif dari item sebelumnya.
13. Coba akses sebagai Mekanik → hanya WO yang ditugaskan yang terlihat (assigned_only).
