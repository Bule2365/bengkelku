# Laporan Epik E5 – Work Order, Progres, QC, dan Penyerahan

## Ringkasan (3–5 kalimat)

Epik E5 membangun eksekusi Work Order dari status approved hingga completed dan closed. Implementasi mencakup daftar WO dengan filter per status dan restriksi assigned_only untuk Mekanik, penugasan mekanik (work_order_mechanics), progres pengerjaan (mulai kerja, tandai item selesai, temuan tambahan), QC dengan lulus/gagal dan batasan tester_not_the_worker, penyerahan kendaraan yang memerlukan invoice paid (via Billing\Queries\InvoiceStatusForWorkOrder), pembatalan WO dengan pelesapan reservasi stok, dan komplain/rework. Antarmuka stok sementara (NullPartUsageChecker) disiapkan untuk E6.2.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-SVC-07 | Selesai | WorkOrderListController, v_stock_shortage, filter status/mekanik |
| FR-SVC-08 | Selesai | AssignMechanicsController, work_order_mechanics |
| FR-SVC-09 | Selesai | WorkOrderProgressController, started_at, is_done |
| FR-SVC-12 | Selesai | QualityControlController, qc_result, completed_at, tester_not_the_worker |
| FR-SVC-13 | Selesai | DeliveryController, invoice paid check, delivered_at/delivered_to/delivered_odometer |
| FR-SVC-14 | Selesai | CancelWorkOrderController, releaseForWorkOrder, part_issues rejected |
| FR-SVC-15 (S) | Selesai | ComplaintController, complaints, origin_wo_id via E4 check-in |

## Yang berubah (file/modul utama, rute baru)

**Baru:**
- `app/Http/Controllers/Service/WorkOrderListController.php` – SVC-02, MEK-01 daftar WO
- `app/Http/Controllers/Service/AssignMechanicsController.php` – SVC-08 penugasan mekanik
- `app/Http/Controllers/Service/WorkOrderProgressController.php` – MEK-02 progres (start, item done, additional finding)
- `app/Http/Controllers/Service/QualityControlController.php` – SVC-09 QC pass/fail
- `app/Http/Controllers/Service/DeliveryController.php` – SVC-10 penyerahan
- `app/Http/Controllers/Service/CancelWorkOrderController.php` – SVC-14 pembatalan
- `app/Http/Controllers/Service/ResumeFromWaitingForPartsController.php` – lanjut dari waiting_for_parts
- `app/Http/Controllers/Service/ComplaintController.php` – SVC-11 komplain
- `app/Modules/Service/Contracts/PartUsageChecker.php` – interface pemakaian sparepart
- `app/Modules/Service/Contracts/NullPartUsageChecker.php` – implementasi null (diganti E6.2)
- `app/Modules/Billing/Queries/InvoiceStatusForWorkOrder.php` – query status invoice untuk delivery
- `resources/views/service/work-orders/{index,show}.blade.php` – SVC-02, SVC-03
- `resources/views/service/assign-mechanics.blade.php` – SVC-08
- `resources/views/service/qc/create.blade.php` – SVC-09
- `resources/views/service/delivery/create.blade.php` – SVC-10
- `resources/views/service/cancel/create.blade.php` – SVC-14
- `resources/views/service/complaint/{index,create}.blade.php` – SVC-11
- `tests/Feature/E5Test.php` – tes progres, QC, delivery, cancel, complaint, otorisasi

**Diubah:**
- `routes/web.php` – rute E5 (progress, QC, delivery, cancel, complaint, resume, list)
- `app/Providers/AppServiceProvider.php` – binding PartUsageChecker ke NullPartUsageChecker
- `resources/views/components/layout.blade.php` – route Work Order diubah ke service.work-orders.list, menu Komplain
- `db/CHANGELOG.md`, `docs/DECISIONS-LOG.md` – dokumentasi

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], 1 [PERIKSA] cast float HPP dari E6.1)
- **Pest**: 15 tes non-DB lulus; tes E5 tergantung PostgreSQL tidak dapat dijalankan secara lokal karena `pdo_pgsql` tidak tersedia (polanya sama seperti E0-E4)
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline tidak diubah

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **PartUsageChecker**: Interface dengan metode `unmetItems(WorkOrder)`; NullPartUsageChecker mengembalikan array kosong; E6.2 akan mengganti dengan implementasi nyata.
2. **InvoiceStatusForWorkOrder**: Query kecil di `App\Modules\Billing\Queries` yang membaca status invoice dari tabel `invoices`; E7 akan melengkapi modul Billing penuh.
3. **QC satu UPDATE**: Saat QC lulus, `qc_result='pass'`, `status='completed'`, `completed_at` diisi dalam satu `update()` panggilan (CHECK database via trigger).
4. **tester_not_the_worker**: Mekanik yang mengerjakan WO tidak boleh menjadi penguji QC bila ada mekanik lain yang ditugaskan.
5. **Pembatalan WO**: Memanggil `StockReservationService::releaseForWorkOrder()` (interface sudah ada dari E4), dan menolak `part_issues` yang statusnya `requested`.
6. **Resume from waiting_for_parts**: Hanya GDG dan ADM yang boleh; transisi ke `in_progress` dengan `started_at` diisi.

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Tes integrasi E5Test dan verify-db.sh tidak dapat dijalankan secara lokal.
2. **Lampiran foto di progres (MEK-02)**: Belum diimplementasikan (S, ditunda); perlu penyimpanan file privat sesuai docs/08 Bagian 6.
3. **StatusHistory model**: Tidak dibuat model terpisah; diakses langsung via DB::table.
4. **MEK-02 mobile-first 3 ketukan**: UI sudah sederhana namun belum dioptimasi untuk 360 px secara ekstrim.
5. **Delivery memerlukan invoice paid**: E7 belum ada, sehingga tes delivery menggunakan fixture invoice (tidak ada tabel invoices sebenarnya sampai E7).

## Saran di luar lingkup (tidak dikerjakan)

- Lampiran foto pada progres dan QC
- Notifikasi otomatis ke pelanggan saat WO selesai atau dikirim
- Portal pelanggan untuk melacak progres WO
- Integrasi WhatsApp untuk pengiriman notifikasi

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0), E1, E2, E3, E6.1, E4 telah dijalankan.
2. Login sebagai Owner atau Admin.
3. Buka `http://localhost:8000/service/work-orders/list` untuk daftar WO dengan filter status.
4. Klik WO untuk lihat detail (SVC-03): informasi WO, daftar pekerjaan, aksi cepat.
5. Klik "Tugaskan Mekanik" (SVC-08) untuk menugaskan satu atau lebih mekanik ke WO.
6. Saat WO approved, klik "Mulai Pengerjaan" untuk mengubah ke in_progress dan mengisi started_at.
7. Klik kotak centang di setiap item pekerjaan untuk menandai selesai (is_done, done_at).
8. Klik "Temuan Tambahan" untuk melaporkan temuan baru (WO → pending_customer_decision).
9. Saat semua item selesai, klik "Ke QC" (SVC-09): pilih Lulus/Gagal, isi catatan.
   - Lulus: QC lulus, WO completed, completed_at terisi.
   - Gagal: WO kembali in_progress, catatan wajib.
10. Jika WO completed dan invoice paid (via E7), buka "Serahkan Kendaraan" (SVC-10): isi penerima dan KM, WO closed.
11. Jika perlu batalkan: buka "Batalkan WO" (SVC-14), isi alasan, reservasi dilepas dan part_issues ditolak.
12. Buat komplain via "Komplain" menu (SVC-11), lalu buat WO baru dengan origin_wo_id untuk rework.
13. Coba akses sebagai Mekanik → hanya WO yang ditugaskan yang terlihat (assigned_only).
