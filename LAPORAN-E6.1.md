# Laporan Epik E6.1 – Stok Intis Standalone

## Ringkasan (3–5 kalimat)

Epik E6.1 membangun inti sistem stok sparepart yang berdiri sendiri sebelum integrasi dengan work order (E6.2). Implementasi mencakup master sparepart (SKU, harga beli/jual, stok minimum, nonaktif), saldo stok dari view `v_stock_balance` tanpa kolom saldo di tabel `spareparts`, penerimaan barang dengan HPP rata-rata bergerak, penyesuaian stok dengan ambang persetujuan Owner, stock opname dengan snapshot, impor master dan stok awal (all-or-nothing), dan manajemen supplier. Semua tulis data melalui `DbContext` dan otorisasi per `role_permissions` dengan restriction.

## Kebutuhan terpenuhi

| ID | Status | Tes/bukti |
|----|--------|-----------|
| FR-INV-01 | Selesai | SparepartController index, model Sparepart, v_stock_balance |
| FR-INV-02 | Selesai | Tidak ada kolom saldo di spareparts; stok dari stock_movements |
| FR-INV-03 | Selesai | SparepartController CRUD, SparepartRequest validasi, tes CRUD + otorisasi |
| FR-INV-04 | Selesai | GoodsReceiptController store+confirm, mutasi receipt, HPP update |
| FR-INV-07 | Selesai | v_stock_balance.below_min, peringatan di layar balance |
| FR-INV-08 | Selesai | StockAdjustmentController, alasan wajib, ambang persetujuan Owner |
| FR-INV-09 | Selesai | StockOpnameController draft→counting→reviewed→posted, mutasi adjustment |
| FR-INV-10 | Selesai | Kartu stok dari stock_movements, filter periode |
| FR-INV-11 | Selesai | StockImportController, all-or-nothing, impor opening |
| FR-INV-12 (S) | Selesai | SupplierController CRUD |

## Yang berubah (file/modul utama, migrasi baru, rute baru)

**Baru:**
- `database/migrations/2026_12_16_000000_add_workshop_settings_e61.php` – kunci approval.stock_adjustment_value, approval.opname_diff_percent, approval.invoice_discount_value (idempoten)
- `app/Modules/Inventory/Models/{SparepartCategory,Sparepart,Supplier,StockMovement,StockReservation,PartIssue,GoodsReceipt,GoodsReceiptItem,StockOpname,StockOpnameItem}.php` – model Eloquent
- `app/Modules/Inventory/Services/StockService.php` – available, onHand, reserved, belowMin, reserve, release, consume
- `app/Http/Controllers/Inventory/{Sparepart,StockBalance,GoodsReceipt,StockAdjustment,StockOpname,StockImport,Supplier}Controller.php` – controller inventory
- `app/Http/Requests/Inventory/{Sparepart,GoodsReceipt,StockAdjustment,StockOpname}Request.php` – validasi formulir
- `resources/views/inventory/{index,create,edit,balance,import}.blade.php` – layar master dan saldo
- `resources/views/inventory/goods-receipt/{index,create}.blade.php` – layar penerimaan
- `resources/views/inventory/adjustment/{index,create}.blade.php` – layar penyesuaian
- `resources/views/inventory/opname/{index,create,show}.blade.php` – layar opname
- `resources/views/inventory/supplier/{index,create}.blade.php` – layar supplier
- `tests/Feature/InventoryTest.php` – tes HPP, immutable, stok tidak negatif, otorisasi per peran

**Diubah:**
- `routes/web.php` – rute inventory (sparepart, goods-receipt, adjustment, opname, import, supplier)
- `app/Providers/AppServiceProvider.php` – binding StockService, registrasi applier stock_adjustment di ApprovalApplierRegistry
- `resources/views/components/layout.blade.php` – menu Stok, Penerimaan, Opname, Supplier
- `db/CHANGELOG.md` – entri migrasi E6.1
- `docs/DECISIONS-LOG.md` – keputusan agen E6.1

## Hasil verifikasi

- **Pint**: Lulus (`vendor/bin/pint --test` passed)
- **PHPStan**: Lulus (0 error pada level 0, `vendor/bin/phpstan analyse app/`)
- **check-repo-rules.sh**: Bersih (tidak ada [GAGAL], 1 [PERIKSA] karena cast float dalam perhitungan HPP yang kemudian dikembalikan ke int)
- **Pest**: 15 tes non-DB lulus; 21 tes tergantung PostgreSQL tidak dapat dijalankan secara lokal karena ekstensi `pdo_pgsql` tidak tersedia. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata (`make test`).
- **verify-db.sh**: Perlu PostgreSQL nyata; berkas SQL baseline (01/02/03/04) tidak diubah.

## Keputusan yang diambil sendiri (juga ada di DECISIONS-LOG)

1. **Model Inventory**: Mengikuti pola model E0-E2 (UUID primary key, `$timestamps = false`, `$incrementing = false`, `$keyType = 'string'`, boot dengan Str::uuid()).
2. **Logika di Controller**: Mengikuti pola E0-E1-E2-E3 (belum ada direktori Actions; logika CRUD di Controller via DbContext).
3. **HPP moving average**: Perhitungan di GoodsReceiptController menggunakan `(float)` cast untuk perhitungan rata-rata bobot, hasilnya dibulatkan ke atas dengan `ceil()` lalu disimpan sebagai `int` ke `spareparts.cost_price`.
4. **StockService**: Disediakan sebagai kelas inti untuk E6.2 (reserve, release, consume) namun belum menggantikan `NullStockReservationService` (belum ada implementasi null di E0-E3).
5. **Penyesuaian stok di atas ambang**: Membuat `approval_requests (stock_adjustment)`; Owner menyetujui lewat ApprovalApplierRegistry yang membuat mutasi `adjustment` dengan `approved_by` terisi.
6. **Stock opname**: Posting hanya boleh oleh OWN (restriction via policy), mutasi adjustment dibuat terhadap snapshot `system_qty`.
7. **Impor**: All-or-nothing; validasi semua baris dulu, baru tulis dalam satu transaksi; SKU duplikat di database dilewati (tidak gagal keseluruhan).

## Masalah/risiko/utang teknis

1. **pdo_pgsql tidak tersedia**: Extension PHP untuk PostgreSQL tidak terinstal di lingkungan ini. Tes integrasi (InventoryTest) dan verify-db.sh tidak dapat dijalankan secara lokal. Harus diverifikasi dengan Docker Compose atau PostgreSQL 16 nyata.
2. **Tidak ada direktori Actions**: Logika masih di Controller (pola E0-E3), belum dipindah ke `app/Modules/Inventory/Actions` seperti yang dianjurkan docs/06.
3. **StockService belum terpakai E6.2**: Kelas disediakan tetapi E6.2 (selanjutnya) akan mengimplementasikan integrasi reservasi dan pemakaian yang menggunakan StockService.
4. **GoodsReceipt confirm**: Memakai DB::table langsung untuk insert mutasi (lebih aman untuk trigger fn_stock_guard) daripada Eloquent model.

## Saran di luar lingkup (tidak dikerjakan)

- Impor Excel (PhpSpreadsheet) – CSV native sudah cukup (aturan emas 11)
- Notifikasi otomatis ke Owner saat ada penyesuaian di atas ambang
- Kartu stok dengan filter periode yang lebih canggih (INV-10 dasar sudah ada)
- Stock opname dengan ekspor hasil ke CSV

## Cara mencoba secara manual

1. Pastikan PostgreSQL 16 berjalan dan migrasi baseline (E0), E1, E2, E3 telah dijalankan.
2. Jalankan `php artisan migrate` untuk menambahkan migrasi E6.1 (kunci workshop_settings stok).
3. Login sebagai Owner atau Gudang.
4. Buka `http://localhost:8000/inventory` untuk daftar saldo stok (lihat on_hand, reserved, available, below_min).
5. Buka `http://localhost:8000/inventory/create` untuk membuat sparepart baru (isi SKU, nama, harga beli, harga jual, stok minimum).
6. Buka `http://localhost:8000/inventory/goods-receipt/create` untuk penerimaan barang (pilih supplier, isi item sparepart + qty + harga satuan, simpan sebagai draft, lalu konfirmasi → stok bertambah dan HPP diperbarui).
7. Buka `http://localhost:8000/inventory/adjustment/create` untuk penyesuaian stok (di bawah ambang langsung dicatat; di atas ambang membuat permintaan persetujuan Owner).
8. Buka `http://localhost:8000/inventory/opname/create` untuk stock opname (draft → isi qty hitung → tinjau → posting oleh Owner → mutasi adjustment terbentuk).
9. Buka `http://localhost:8000/inventory/import` untuk impor master sparepart atau stok awal dari CSV.
10. Coba akses halaman inventory sebagai Mekanik/Kasir → harus ditolak 403.
