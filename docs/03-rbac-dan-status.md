# 03 – Hak Akses (RBAC) dan Mesin Status

> Sumber kebenaran data: `db/02_seed.sql` (peran, izin, transisi). Dokumen ini dihasilkan dari database yang sudah diuji dan HARUS konsisten dengan seed. Bila ada perbedaan, seed yang berlaku.

## 1. Prinsip

- Hak akses per peran, bukan per orang. Satu akun boleh punya beberapa peran; hak = gabungan semua peran (FR-AUTH-04).
- Pembatasan ditegakkan di SERVER (Policy/Gate). Menyembunyikan menu saja tidak cukup (NFR-07).
- Hak minimal. Aksi sensitif (penyesuaian stok, pembatalan invoice, perubahan harga, koreksi pembayaran) selalu masuk audit log dan meminta alasan.
- Pemisahan tugas bila orangnya cukup. Bila hanya ada satu orang, Owner menyetujui dan tetap tercatat.

## 2. Peran

| Kode | Peran | Tanggung jawab |
| --- | --- | --- |
| OWN | Owner / Administrator | Seluruh pengaturan, persetujuan, laporan, manajemen akun |
| ADM | Admin / Service Advisor | Booking, pelanggan, check-in, estimasi, WO, komunikasi |
| MEK | Mekanik | Inspeksi, pengerjaan, progres, permintaan pemakaian sparepart |
| GDG | Petugas Gudang | Master sparepart, barang masuk, stok, opname, konfirmasi pengeluaran |
| KSR | Kasir | Invoice, pembayaran |
| PBL | Pembelian | Aktif di Fase 3; di MVP izinnya ada tetapi tidak ada layar |
| PLG | Pelanggan | Hanya halaman publik; tidak punya akun di MVP |

## 3. Matriks hak akses

Aksi: **L** lihat (`.view`), **B** buat (`.create`), **U** ubah (`.update`), **H** hapus/nonaktifkan (`.delete`), **S** setujui/konfirmasi (`.approve`). Tanda `*` = dibatasi (lihat Bagian 4). `-` = tanpa akses. Kode izin = `sumberdaya.aksi`, contoh `booking.create`. Kolom Fase: 2 = MVP, 3 = dinonaktifkan sampai Fase 3.

| Sumber daya (kode) | OWN | ADM | MEK | GDG | KSR | PBL | Fase |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Akun dan peran (`account`) | L B U H | - | - | - | - | - | 2 |
| Audit log (`audit_log`) | L | - | - | - | - | - | 2 |
| Booking (`booking`) | L B U S | L B U S | L | - | - | - | 2 |
| Pelanggan (`customer`) | L B U H* | L B U | L* | - | L | - | 2 |
| Dasbor operasional (`dashboard`) | L | L* | L* | L* | L* | - | 2 |
| Estimasi (`estimate`) | L S | L B U S* | L B U* | - | L | - | 2 |
| Penerimaan barang (`goods_receipt`) | L | - | - | L B U S | - | L B | 2 |
| Inspeksi (`inspection`) | L | L | L B U* | - | - | - | 2 |
| Check-in kendaraan (`intake`) | L | L B U | L | - | - | - | 2 |
| Invoice (`invoice`) | L S* | L | - | - | L B S* | - | 2 |
| Pemakaian sparepart pada WO (`part_usage`) | L | L | L B | L S | - | - | 2 |
| Pembayaran (`payment`) | L S* | L | - | - | L B S* | - | 2 |
| PR dan PO (Fase 3) (`purchase_order`) | L S | - | - | L B | - | L B U S* | 3 |
| Harga beli sparepart (`purchase_price`) | L B U | - | - | L B U | - | L | 2 |
| Quality control (`quality_control`) | L | L B | L B* | - | - | - | 2 |
| Laporan pendapatan dan laba (`report_revenue`) | L | - | - | - | L* | - | 2 |
| Laporan stok (`report_stock`) | L | - | - | L | - | L | 2 |
| Katalog layanan dan harga (`service_catalog`) | L B U H | L B U* | L | - | L | - | 2 |
| Master sparepart (`sparepart`) | L B U H | L | L | L B U H | - | L | 2 |
| Penyesuaian stok (`stock_adjustment`) | L S | - | - | L B | - | - | 2 |
| Mutasi stok dan kartu stok (`stock_movement`) | L | L | - | L B | - | L | 2 |
| Stock opname (`stock_opname`) | L S | - | - | L B U | - | - | 2 |
| Supplier (`supplier`) | L B U H | - | - | L B U | - | L B U | 2 |
| Kendaraan (`vehicle`) | L B U H* | L B U | L | - | L | - | 2 |
| Work order (`work_order`) | L U S | L B U S* | L U* | L | L | - | 2 |
| Pengaturan bengkel (`workshop_setting`) | L B U | L | - | - | - | - | 2 |

Catatan penerapan:
- Tabel `role_permissions` menyimpan izin dan kolom `restriction`. Policy membaca keduanya; `restriction` tidak NULL berarti aturan Bagian 4 berlaku untuk aksi itu.
- Pengguna tanpa peran tidak punya akses apa pun. Akun nonaktif (`users.is_active = false`) tidak dapat login.
- Menu dan tombol hanya ditampilkan bila izin ada DAN transisi status yang sah tersedia (Bagian 6).

## 4. Pembatasan (kolom `restriction`)

| Kode pembatasan | Aturan |
| --- | --- |
| `approval_limited_by_value_D06` | Fase 3: persetujuan PR/PO sampai batas nilai tertentu (keputusan D-06). (berlaku untuk: PBL:purchase_order.approve) |
| `approved_only_via_revision` | Admin mencatat persetujuan pelanggan. Estimasi berstatus Approved tidak diubah; perubahan lewat revisi (versi baru). (berlaku untuk: ADM:estimate.approve, ADM:work_order.approve) |
| `approver_not_routine_input` | Owner menyetujui pembatalan atau koreksi; bukan penginput rutin. (berlaku untuk: OWN:invoice.approve, OWN:payment.approve) |
| `assigned_only` | Hanya pada WO yang ditugaskan kepada pengguna tersebut (work_order_mechanics). (berlaku untuk: MEK:inspection.update, MEK:work_order.update) |
| `assigned_only_no_price_change` | Hanya WO yang ditugaskan. Tidak boleh mengubah harga item estimasi. (berlaku untuk: MEK:estimate.update) |
| `assigned_wo_name_vehicle_only` | Mekanik hanya melihat nama dan kendaraan pada WO yang ditugaskan kepadanya. Tanpa telepon dan alamat. (berlaku untuk: MEK:customer.view) |
| `cancel_needs_reason_and_owner_approval` | Kasir membatalkan invoice dengan alasan lewat approval_requests (invoice_cancel); Owner memutuskan. (berlaku untuk: KSR:invoice.approve) |
| `own_daily_cash_recap_only` | Kasir hanya melihat rekap kas harian miliknya. (berlaku untuk: KSR:report_revenue.view) |
| `price_change_needs_owner` | Admin boleh mengubah deskripsi dan durasi layanan; perubahan HARGA membuat permintaan persetujuan Owner (approval_requests.request_type = price_change). (berlaku untuk: ADM:service_catalog.update) |
| `soft_delete_only` | Hanya menonaktifkan (is_active = false). Tidak pernah DELETE; database menolak DELETE (HAPUS_DITOLAK). (berlaku untuk: OWN:customer.delete, OWN:vehicle.delete) |
| `tester_not_the_worker` | Penguji QC tidak boleh mekanik yang mengerjakan WO yang sama bila ada orang lain; bila tidak ada, Admin yang menguji. (berlaku untuk: MEK:quality_control.create) |
| `void_needs_reason_and_owner_approval` | Kasir mengoreksi pembayaran dengan alasan lewat approval_requests (payment_void); Owner memutuskan. (berlaku untuk: KSR:payment.approve) |
| `widget_by_role` | Hanya widget sesuai tugas: Admin jadwal dan WO; Mekanik WO miliknya; Gudang stok; Kasir invoice belum bayar. (berlaku untuk: ADM:dashboard.view, GDG:dashboard.view, KSR:dashboard.view, MEK:dashboard.view) |

## 5. Ambang persetujuan Owner

Nilai disimpan di `workshop_settings` (per cabang). Nilai di bawah adalah default sementara (N-03) dan dapat diubah Owner.

| Tindakan | Ambang | Kunci pengaturan | Penyetuju |
| --- | --- | --- | --- |
| Penyesuaian stok | Nilai (qty x unit_cost) di atas ambang, ATAU selisih opname di atas persentase | `approval.stock_adjustment_value` (Rp500.000), `approval.opname_diff_percent` (5) | Owner |
| Pembatalan invoice | Semua kasus | – | Owner |
| Koreksi (void) pembayaran | Semua kasus | – | Owner |
| Perubahan harga jasa atau sparepart oleh non-Owner | Semua kasus | – | Owner |
| Diskon pada invoice | Di atas batas | `approval.invoice_discount_value` (Rp100.000) | Owner |

Alur: pengguna membuat baris `approval_requests` (status `pending`, `payload` berisi nilai usulan, `reason` wajib). Owner memutuskan; bila disetujui, aplikasi menerapkan aksi dalam SATU transaksi bersama pembaruan status permintaan. Bila Owner sendiri yang mengajukan, permintaan dapat langsung disetujui oleh dirinya dan tetap tercatat.

## 6. Mesin status

Aturan umum: perpindahan yang tidak tercantum **ditolak database** (`TRANSISI_STATUS_DITOLAK`, trigger `fn_status_guard`). Setiap perpindahan tercatat di `status_history` (pelaku dari `app.user_id`, alasan dari `app.reason`). Kolom Peran adalah panduan untuk UI dan Policy (database tidak memeriksa peran); `SYS` = dijalankan sistem/penjadwal. Kolom Alasan = ya berarti `app.reason` WAJIB diisi (`ALASAN_WAJIB`). Baris bertanda **[v1.1]** adalah penyempurnaan dari draf B4 v0.1.

Cara menampilkan aksi yang sah di UI: `SELECT to_status, requires_reason FROM status_transitions WHERE entity_type = :tipe AND from_status = :statusSaatIni AND allowed_roles && :peranPengguna`.


### 6.1 Booking (`entity_type = booking`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | pending | ADM,SYS | - | Pelanggan mengajukan lewat web (SYS) atau admin |
| (baru) | confirmed | ADM | - | Admin menginput booking |
| pending | confirmed | ADM | - | Konfirmasi admin |
| pending | cancelled | ADM,SYS | ya | Ditolak/dibatalkan atau kedaluwarsa otomatis |
| confirmed | rescheduled | ADM | - |  |
| rescheduled | confirmed | ADM | - | Jadwal baru tersimpan |
| confirmed | cancelled | ADM | ya |  |
| confirmed | checked_in | ADM | - | Kendaraan datang |
| confirmed | no_show | ADM | - | Lewat batas toleransi |

### 6.2 Estimasi (`entity_type = estimate`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | draft | ADM,MEK | - |  |
| draft | sent | ADM | - | Mencatat waktu dan kanal |
| sent | approved | ADM | - | Wajib ada catatan persetujuan (BR-01) |
| sent | rejected | ADM | ya |  |
| approved | superseded | ADM | - | Revisi pekerjaan tambahan |
| sent | superseded | ADM | - | **[v1.1]** Revisi sebelum pelanggan memutuskan |

### 6.4 Invoice (`entity_type = invoice`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | issued | KSR | - | Terkunci (BR-10) |
| issued | partially_paid | KSR,SYS | - |  |
| issued | paid | KSR,SYS | - |  |
| partially_paid | paid | KSR,SYS | - |  |
| issued | cancelled | KSR,OWN | ya | Butuh persetujuan Owner |
| partially_paid | cancelled | KSR,OWN | ya | Void pembayaran dahulu |
| paid | partially_paid | SYS | - | **[v1.1]** Pembayaran di-void, dihitung ulang |
| paid | issued | SYS | - | **[v1.1]** Seluruh pembayaran di-void |
| partially_paid | issued | SYS | - | **[v1.1]** Pembayaran di-void |

### 6.5 Pembayaran (`entity_type = payment`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | recorded | KSR | - |  |
| recorded | voided | KSR,OWN | ya | Butuh persetujuan Owner |

### 6.6 Stock opname (`entity_type = stock_opname`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | draft | GDG | - |  |
| draft | counting | GDG | - |  |
| counting | reviewed | GDG | - | Semua hitungan terisi |
| reviewed | posted | OWN | - | Membuat mutasi penyesuaian |
| draft | cancelled | GDG,OWN | - |  |
| counting | cancelled | GDG,OWN | - |  |
| reviewed | cancelled | GDG,OWN | - |  |

### 6.3 Work order (`entity_type = work_order`)

| Dari | Ke | Peran | Alasan | Catatan |
| --- | --- | --- | --- | --- |
| (baru) | draft | ADM | - | Dibuat saat check-in [USULAN T2: dahulu setelah inspeksi] |
| draft | awaiting_approval | ADM | - | Estimasi dikirim |
| awaiting_approval | approved | ADM | - | Persetujuan tercatat (BR-01) |
| awaiting_approval | cancelled | ADM,OWN | ya | Estimasi ditolak |
| approved | waiting_for_parts | SYS,ADM | - | Stok tersedia tidak cukup |
| waiting_for_parts | in_progress | GDG,ADM | - | Sparepart tersedia |
| approved | in_progress | MEK | - | Mekanik mulai kerja |
| in_progress | waiting_for_parts | SYS,ADM | - | **[v1.1]** Kekurangan sparepart saat pengerjaan/pekerjaan tambahan |
| in_progress | pending_customer_decision | MEK,ADM | - | Temuan tambahan |
| pending_customer_decision | in_progress | ADM | - | Revisi estimasi disetujui (BR-02) |
| pending_customer_decision | cancelled | ADM,OWN | ya | Pelanggan menolak; lihat D-11 |
| in_progress | quality_control | MEK | - | Semua item dikerjakan (BR-08) |
| quality_control | in_progress | ADM,MEK | - | QC gagal |
| quality_control | completed | ADM,MEK | - | QC lulus |
| completed | invoiced | KSR | - | Invoice terbit |
| invoiced | closed | KSR,ADM | - | Lunas dan kendaraan diserahkan |
| draft | cancelled | ADM,OWN | ya |  |
| approved | cancelled | ADM,OWN | ya |  |
| waiting_for_parts | cancelled | ADM,OWN | ya |  |
| in_progress | cancelled | ADM,OWN | ya |  |
| invoiced | completed | OWN | ya | Invoice dibatalkan |

### 6.7 Mutasi stok (append-only)

Mutasi stok TIDAK PERNAH diubah atau dihapus (trigger `fn_immutable`). Koreksi = mutasi baru yang membalik.

| `movement_type` | Arah | Referensi wajib (`ref_type`) |
| --- | --- | --- |
| opening | masuk | `opening_import` (dokumen impor stok awal; satu-satunya jenis yang boleh tanpa referensi) |
| receipt | masuk | `goods_receipt` |
| wo_usage | keluar | `work_order` |
| supplier_return | keluar | `supplier_return` |
| customer_return | masuk | `work_order` (batal pakai) |
| adjustment | masuk atau keluar | `stock_opname` atau `adjustment`; `reason` wajib |

### 6.8 Status Fase 3 (disiapkan, belum dibuat)

Permintaan pembelian: Draft, Submitted, Approved/Rejected, Converted to PO. Purchase Order: Draft, Ordered, Partially Received, Received, Closed/Cancelled. Jangan dibangun di MVP.

