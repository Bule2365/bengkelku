# 06 – Kontrak Operasi, API HTTP, dan Pemetaan Galat

> Mendefinisikan operasi bisnis (Action) dan antarmuka HTTP. Stack default (Laravel + Livewire): UI memanggil kelas Action; rute HTTP/JSON WAJIB hanya untuk baris bertanda **HTTP: Ya**. Baris lain boleh tanpa rute HTTP, tetapi Action-nya WAJIB ada dengan nama, izin, dan perilaku yang sama. Algoritma rinci ada di `04-model-data-dan-algoritma.md` (kolom Algo).

## 1. Konvensi

- Kelas Action: `app/Modules/{Modul}/Actions/{NamaAksi}.php`, satu kelas satu operasi, metode `handle(...)`. Menjalankan otorisasi, membuka transaksi lewat `DbContext`, memanggil logika, mengembalikan DTO/model. UI dan HTTP hanya pemanggil tipis.
- Otorisasi: Policy membaca `role_permissions` (kode izin `sumberdaya.aksi`) dan `restriction`. Tolak dengan HTTP 403 / pesan jelas.
- HTTP: prefiks `/api/v1` untuk JSON; JSON UTF-8; waktu ISO 8601 beroffset; uang bilangan bulat rupiah; kuantitas string desimal; daftar berpaginasi (`page`, `per_page`, maksimum 100).
- Header `Idempotency-Key` WAJIB pada: POST booking publik, POST pembayaran, POST penerimaan barang, impor. Permintaan ulang dengan kunci sama mengembalikan hasil pertama.
- Badan galat JSON: `{ "code": "KAPASITAS_PENUH", "message": "...", "details": {...}, "request_id": "..." }`.

## 2. Operasi per modul

Kolom Izin memakai kode dari `03-rbac-dan-status.md`. "HTTP" = rute JSON/berkas wajib.

### 2.1 Publik dan akses (E0, E3)

| Action | HTTP | Izin | Kebutuhan / Algo |
| --- | --- | --- | --- |
| ListPublicServices | Ya: `GET /public/services` | publik | FR-SET-03 |
| ListPublicSlots | Ya: `GET /public/slots?date=&service_ids=` | publik | A1 |
| SubmitPublicBooking | Ya: `POST /public/bookings` (CAPTCHA, batas laju) | publik | FR-BKG-01, 10; A2 |
| Login, Logout, ChangePassword | Ya: `/auth/login`, `/auth/logout`, `/auth/password` | login | FR-AUTH-01, 05 |

### 2.2 Pelanggan dan kendaraan (E2)

| Action | HTTP | Izin | Kebutuhan |
| --- | --- | --- | --- |
| SearchCustomers, GetCustomer | Tidak | customer.view | FR-CUS-01, 02 |
| CreateCustomer, UpdateCustomer | Tidak | customer.create, customer.update | FR-CUS-01 |
| DeactivateCustomer, DeactivateVehicle | Tidak | customer.delete, vehicle.delete | FR-CUS-05 (nonaktif saja) |
| AddVehicle, UpdateVehicle, GetVehicleHistory | Tidak | vehicle.create, update, view | FR-CUS-02..04 |
| ImportCustomersAndVehicles | Ya: `POST /imports/customers` | customer.create | A16 |

### 2.3 Booking (E3)

| Action | HTTP | Izin | Kebutuhan / Algo |
| --- | --- | --- | --- |
| GetSchedule(from, to) | Tidak | booking.view | FR-BKG-06 |
| ListBookings, GetBooking | Tidak | booking.view | FR-BKG-03 |
| CreateBooking (admin) | Tidak | booking.create | FR-BKG-02 |
| RescheduleBooking | Tidak | booking.update | FR-BKG-03 |
| TransitionBooking(confirm, reject, cancel, noShow) | Tidak | booking.update atau booking.approve | FR-BKG-03, 07; A3 |
| ExpirePendingBookings (penjadwal) | Tidak | SYS | A15 |

### 2.4 Pelayanan servis (E4, E5)

| Action | HTTP | Izin | Kebutuhan / Algo |
| --- | --- | --- | --- |
| CheckIn (booking atau walk-in) | Tidak | intake.create | FR-SVC-01; A4 |
| ListWorkOrders, GetWorkOrder | Tidak | work_order.view (MEK: assigned_only) | FR-RPT-01 |
| AssignMechanics | Tidak | work_order.update | FR-SVC-08 |
| RecordInspection | Tidak | inspection.create/update | FR-SVC-03 |
| CreateEstimate / ReviseEstimate | Tidak | estimate.create | FR-SVC-04, 06; A5 |
| UpdateEstimateItems | Tidak | estimate.update (hanya draft) | FR-SVC-04 |
| SendEstimate | Tidak | estimate.update (ADM) | A5 |
| RecordCustomerDecision | Tidak | estimate.approve | FR-SVC-05; A5, A6 |
| StartWork, MarkItemDone, ReportAdditionalFinding | Tidak | work_order.update (MEK: assigned_only) | FR-SVC-09 |
| MoveToQualityControl | Tidak | work_order.update | A10 |
| RecordQualityControl | Tidak | quality_control.create | FR-SVC-12; A10 |
| ResumeFromWaitingForParts | Tidak | work_order.update atau part_usage.approve | FR-SVC-10 |
| RecordDelivery | Tidak | work_order.update | FR-SVC-13; A12 butir 4 |
| CancelWorkOrder | Tidak | work_order.update atau work_order.approve | FR-SVC-14; A9 |
| RecordComplaint | Tidak | work_order.create | FR-SVC-15 |
| UploadAttachment | Ya: `POST /attachments` | sesuai entitas | FR-SVC-02 |

### 2.5 Stok (E6)

| Action | HTTP | Izin | Kebutuhan / Algo |
| --- | --- | --- | --- |
| ListSpareparts, GetSparepart | Tidak | sparepart.view | FR-INV-01 |
| CreateSparepart, UpdateSparepart | Tidak | sparepart.create/update (harga beli: purchase_price.update) | FR-INV-01 |
| DeactivateSparepart | Tidak | sparepart.delete | FR-INV-01 |
| GetStockLedger | Tidak | stock_movement.view | FR-INV-10 |
| GetStockBalance, GetStockShortage | Tidak | sparepart.view | FR-INV-07, 13 |
| RequestPartIssue | Tidak | part_usage.create (MEK) | FR-SVC-11; A7 |
| ConfirmPartIssue, RejectPartIssue | Tidak | part_usage.approve (GDG) | FR-SVC-11; A7 |
| CreateGoodsReceipt, ConfirmGoodsReceipt | Tidak (Idempotency-Key) | goods_receipt.create, approve | FR-INV-04; A8 |
| AdjustStock, ReturnStock | Tidak | stock_adjustment.create | FR-INV-08; A14 |
| StartStockOpname, SaveCounts, TransitionOpname | Tidak | stock_opname.create/update; posting: stock_opname.approve | FR-INV-09; A13 |
| ImportSpareparts, ImportOpeningStock | Ya: `POST /imports/spareparts`, `POST /imports/opening-stock` | sparepart.create | FR-INV-11; A16 |
| Supplier CRUD | Tidak | supplier.* | FR-INV-12 |

### 2.6 Invoice dan pembayaran (E7)

| Action | HTTP | Izin | Kebutuhan / Algo |
| --- | --- | --- | --- |
| IssueInvoice | Tidak | invoice.create | FR-PAY-01, 02; A11 |
| ListInvoices, GetInvoice | Tidak | invoice.view | FR-PAY-05 |
| GetInvoicePdf, GetReceiptPdf | Ya: `GET /invoices/{id}/pdf`, `GET /payments/{id}/receipt` | invoice.view | FR-PAY-06 |
| RecordPayment | Ya: `POST /invoices/{id}/payments` (Idempotency-Key) | payment.create | FR-PAY-04; A12 |
| RequestPaymentVoid, RequestInvoiceCancel | Tidak | payment.create / invoice.create (membuat approval_requests) | FR-PAY-03, 07; A12 |
| GetDailyCash | Tidak | report_revenue.view (KSR: own_daily_cash_recap_only) | FR-PAY-08 |

### 2.7 Persetujuan, laporan, pengaturan (E0, E1, E8)

| Action | HTTP | Izin | Kebutuhan |
| --- | --- | --- | --- |
| ListApprovalRequests, DecideApprovalRequest | Tidak | izin `.approve` sesuai jenis (OWN) | FR-APR-01, 02; A17 |
| GetDashboard | Tidak | dashboard.view | FR-RPT-01, 02 |
| RevenueReport, StockReport, ServiceReport | Ya untuk ekspor CSV: `GET /reports/{revenue, stock, service}.csv` | report_revenue.view, report_stock.view, work_order.view | FR-RPT-03..05 |
| ListAuditLogs | Tidak | audit_log.view | FR-AUTH-06 |
| GetSettings, UpdateSettings | Tidak | workshop_setting.view/update | FR-SET-02, FR-BKG-05 |
| Service catalog CRUD | Tidak | service_catalog.* | FR-SET-01 |
| User CRUD, AssignRoles | Tidak | account.* | FR-AUTH-02, 04 |

## 3. Pemetaan galat database dan domain ke HTTP dan pesan pengguna

Aplikasi menangkap pengecualian basis data, membaca awalan kode di pesan (sebelum `:`), dan menerjemahkan. Pesan pengguna harus Bahasa Indonesia ringkas dan tanpa detail teknis.

| Kode | HTTP | Pesan pengguna (contoh) |
| --- | --- | --- |
| KAPASITAS_PENUH | 409 | Slot ini sudah penuh. Silakan pilih slot lain. |
| TRANSISI_STATUS_DITOLAK | 409 | Perubahan status ini tidak diizinkan dari status saat ini. |
| ALASAN_WAJIB | 422 | Alasan wajib diisi untuk aksi ini. |
| PERSETUJUAN_WAJIB, PENOLAKAN_WAJIB_DICATAT | 409 | Catat persetujuan atau penolakan pelanggan terlebih dahulu. |
| ESTIMASI_TERKUNCI | 409 | Estimasi sudah dikirim. Buat revisi untuk mengubahnya. |
| WO_TERKUNCI | 409 | Work order sudah ditagih dan tidak dapat diubah. |
| WO_BELUM_SELESAI | 409 | Invoice hanya dapat dibuat dari work order yang sudah selesai. |
| STOK_TIDAK_CUKUP, RESERVASI_MELEBIHI_STOK | 409 | Stok tidak mencukupi. |
| STOK_DIRESERVASI_WO_LAIN (domain) | 409 | Stok ini sudah dialokasikan untuk work order lain. |
| PEMBAYARAN_MELEBIHI_TAGIHAN | 422 | Jumlah melebihi sisa tagihan. |
| INVOICE_BATAL | 409 | Invoice sudah dibatalkan. |
| PEMBAYARAN_MASIH_ADA | 409 | Batalkan (void) pembayaran terlebih dahulu. |
| INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH | 409 | Invoice yang sudah terbit tidak dapat diubah. Batalkan lalu terbitkan ulang. |
| HAPUS_DITOLAK | 405 | Data yang sudah bertransaksi tidak dapat dihapus. Nonaktifkan saja. |
| ITEM_BELUM_SELESAI (domain) | 422 | Masih ada item pekerjaan yang belum selesai. |
| PEMAKAIAN_BELUM_TERCATAT (domain) | 422 | Pemakaian sparepart belum tercatat untuk semua item. |
| DATA_TIDAK_DAPAT_DIUBAH | 500 dan alarm | Terjadi kesalahan sistem. (Berarti ada bug: kode mencoba mengubah data append-only.) |
| SQLSTATE 23505 (unik) | 409 | Data sudah ada (misalnya nomor polisi atau SKU). |
| SQLSTATE 23514 (check) lainnya | 422 | Data tidak memenuhi aturan. |
| Tidak berwenang | 403 | Anda tidak memiliki akses untuk aksi ini. |
| Terlalu banyak percobaan | 429 | Terlalu banyak percobaan. Coba lagi nanti. |

Galat domain (bertanda "domain") dilempar aplikasi, bukan database.
