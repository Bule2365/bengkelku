# Laporan Epik E6.2 – Stok Integrasi Work Order

## Ringkasan (3–5 kalimat)

Epik E6.2 mengintegrasikan stok sparepart dengan Work Order (melengkapi E6.1 yang sudah menjadi inti stok standalone). Implementasi mencakup reservasi stok saat WO approved/in_progress (DatabaseStockReservationService menggantikan NullStockReservationService), permintaan pemakaian sparepart oleh mekanik (part_issues), konfirmasi pemakaian oleh Gudang dengan pengecekan ketersediaan stok dan galat domain STOK_DIRESERVASI_WO_LAIN, daftar kekurangan stok dari v_stock_shortage, pengisian reservasi WO menunggu sparepart setelah barang masuk, dan ganti NullPartUsageChecker dengan DatabasePartUsageChecker untuk syarat QC (PEMAKAIAN_BELUM_TERCATAT). Semua tulis data melalui DbContext dan otorisasi per role_permissions.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-SVC-10 | Selesai | PartIssueController, PartIssueConfirmController |
| FR-SVC-11 | Selesai | Konfirmasi gudang, STOK_DIRESERVASI_WO_LAIN, part_issues confirmed |
| FR-INV-05 | Selesai | DatabaseStockReservationService.reserveForWorkOrder |
| FR-INV-06 | Selesai | releaseForWorkOrder di CancelWorkOrderController |
| FR-INV-13 | Selesai | StockShortageController, v_stock_shortage |

## Yang berubah (file/modul utama, rute baru)

**Baru:**
- `app/Modules/Inventory/Services/DatabaseStockReservationService.php` – implementasi nyata reservasi stok (menggantikan Null)
- `app/Modules/Service/Contracts/DatabasePartUsageChecker.php` – implementasi nyata pemakaian sparepart (menggantikan Null)
- `app/Modules/Service/Models/PartIssue.php` – model part_issues
- `app/Http/Controllers/Service/PartIssueController.php` – MEK-03 ajukan pemakaian
- `app/Http/Controllers/Service/PartIssueConfirmController.php` – INV-04 konfirmasi gudang
- `app/Http/Controllers/Service/StockShortageController.php` – INV-09 daftar kekurangan
- `resources/views/service/part-issue/{index,confirm}.blade.php` – layar pemakaian dan konfirmasi
- `resources/views/service/stock-shortage/index.blade.php` – layar kekurangan stok
- `tests/Feature/E62Test.php` – tes reservasi, konfirmasi, kekurangan, pembatalan, konkurensi

**Diubah:**
- `app/Providers/AppServiceProvider.php` – binding StockReservationService → DatabaseStockReservationService, PartUsageChecker → DatabasePartUsageChecker
- `app/Http/Controllers/Service/CustomerDecisionController.php` – pakai StockReservationService lewat container
- `app/Http/Controllers/Service/WorkOrderController.php` – pakai StockReservationService lewat container
- `app/Http/Controllers/Inventory/GoodsReceiptController.php` – inject StockReservationService, isi reservasi WO waiting_for_parts setelah konfirmasi penerimaan (A8 butir 4)
- `routes/web.php` – rute E6.2 (part-issues, confirm, stock-shortage)
- `resources/views/components/layout.blade.php` – menu Konfirmasi Pemakaian, Kekurangan Stok
- `db/CHANGELOG.md`, `docs/DECISIONS-LOG.md` – dokumentasi

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], 1 [PERIKSA] cast float HPP dari E6.1)
- **Pest**: 15 tes non-DB lulus; tes E6.2 tergantung PostgreSQL tidak dapat dijalankan secara lokal karena `pdo_pgsql` tidak tersedia (polanya sama seperti E0-E5)
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline tidak diubah

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **DatabaseStockReservationService**: reserveForWorkOrder mengunci baris sparepart (lockForUpdate), reserve `min(sisa_kebutuhan, available)`, jika shortage → WO waiting_for_parts. Release melepaskan semua reservasi aktif per WO.
2. **DatabasePartUsageChecker**: unmetItems mengembalikan work_order_item_id di mana confirmed part_issues qty < item qty. Digunakan QC sebagai syarat (PEMAKAIAN_BELUM_TERCATAT).
3. **Konfirmasi Gudang**: Cek `on_hand − reservasi_lain ≥ qty`. Jika gagal → STOK_DIRESERVASI_WO_LAIN, part_issue ditolak. Jika berhasil → buat mutasi `wo_usage`, konfirmasi part_issue, kurangi reservasi atau tandai consumed.
4. **Barang masuk melengkapi reservasi**: Setelah goods_receipt dikonfirmasi, coba reserve ulang WO waiting_for_parts (terlama dulu). Jika tidak ada shortage, tandai siap dilanjutkan via status_history.
5. **Pembatalan WO**: Sudah diimplementasi di E5 (CancelWorkOrderController), sekarang menggunakan DatabaseStockReservationService untuk release reservasi dan menolak part_issues requested.

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Tes integrasi E62Test dan verify-db.sh tidak dapat dijalankan secara lokal.
2. **Banner "siap dilanjutkan"**: Logika di GoodsReceiptController menandai via status_history, namun tampilan banner di view WO belum diimplementasikan secara eksklusif.
3. **MEK-03 mobile-first 3 ketukan**: UI part-issue sudah sederhana namun belum dioptimasi untuk 360 px secara ekstrim.
4. **StockService (E6.1) vs DatabaseStockReservationService (E6.2)**: Dua kelas berbeda dengan method overlap (reserve/release). DatabaseStockReservationService adalah yang digunakan untuk integrasi WO.

## Saran di luar lingkup (tidak dikerjakan)

- Auto-resume WO ke in_progress saat reservasi terpenuhi (butuh intervensi GDG/ADM lewat endpoint resume)
- Notifikasi otomatis ke mekanik saat stok tersedia
- Export daftar kekurangan stok ke CSV

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0), E1, E2, E3, E6.1, E4, E5 telah dijalankan.
2. Login sebagai Owner atau Admin.
3. Buat WO dengan estimasi yang disetujui (E4), pastikan ada item barang di WO.
4. Buka `http://localhost:8000/service/work-orders/list`, pilih WO yang statusnya approved.
5. Buka `http://localhost:8000/service/work-orders/{wo}/part-issues` (MEK-03): ajukan pemakaian sparepart dengan qty yang melebihi stok tersedia → akan terlihat kekurangan.
6. Buka `http://localhost:8000/service/stock-shortage` (INV-09): lihat daftar WO dengan kekurangan sparepart.
7. Terima barang melalui `http://localhost:8000/inventory/goods-receipt/create`, konfirmasi penerimaan → stok bertambah dan reservasi WO waiting_for_parts terpenuhi.
8. Buka `http://localhost:8000/service/part-issues/confirm` (Gudang): konfirmasi atau tolak permintaan pemakaian. Jika stok sudah di-reservasi WO lain, akan ditolak dengan STOK_DIRESERVASI_WO_LAIN.
9. Setelah pemakaian dikonfirmasi, QC tidak akan ditolak karena PEMAKAIAN_BELUM_TERCATAT.
10. Batalkan WO → reservasi dilepas dan part_issues requested ditolak.
11. Coba dua WO berebut stok terakhir → satu berhasil reserve, satu mendapat shortage.
