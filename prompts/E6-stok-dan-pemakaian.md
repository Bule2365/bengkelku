# Prompt Epik E6 – Stok Sparepart dan Pemakaian (dua tahap)

> Epik ini dikerjakan DUA KALI dengan prasyarat berbeda. Tahap **E6.1** setelah E3; tahap **E6.2** setelah E5. Jangan mencampur; kirim laporan akhir tiap tahap. Epik ini menyangkut stok dan uang: kirim RENCANA dulu (Varian B di `00-kickoff.md`) sebelum menulis kode.

## Peran dan tujuan
Stok yang akurat dan teraudit: master, barang masuk, mutasi, opname, penyesuaian, impor; lalu integrasi dengan WO (reservasi, permintaan pemakaian, konfirmasi Gudang, daftar kekurangan).

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` Bagian 1.4 (FR-SVC-10, 11) dan 1.5 (FR-INV-01..13); `docs/04-model-data-dan-algoritma.md` A6 butir 3–4, A7, A8, A9, A13, A14, A16, A17; `docs/03-rbac-dan-status.md` Bagian 5, 6.6, 6.7; `docs/05-layar-ui.md` (MEK-03, INV-01..10); `docs/07-skenario-uji.md` (UAT-08, 10, 14, 15, 21, 25, 26); `db/01_schema.sql` bagian stok (stock_movements, stock_reservations, part_issues, views, trigger).

---
## E6.1 – Inti stok (prasyarat: E0..E3)

### Lingkup
FR-INV-01, FR-INV-02, FR-INV-03, FR-INV-04, FR-INV-07, FR-INV-08, FR-INV-09, FR-INV-10, FR-INV-11, FR-INV-12 (S). Layar: INV-01, 02, 03, 05, 06, 07, 08, 10.

### Rincian pekerjaan
1. **Master sparepart** (INV-03): CRUD (SKU unik per cabang, harga bilangan bulat, stok minimum, nonaktif). Harga beli: izin `purchase_price.*`. TIDAK ada kolom saldo.
2. **Saldo dan kartu stok** (INV-01, INV-02): baca dari `v_stock_balance` dan `stock_movements`; penanda `below_min`.
3. **Penerimaan barang** (INV-05, A8): draft → konfirmasi (Idempotency-Key). Satu transaksi: mutasi `receipt`, HPP rata-rata bergerak diperbarui (setengah ke atas; kasus `on_hand = 0`), nomor `GR`.
4. **Retur dan penyesuaian** (INV-06, A14): alasan wajib; nilai ≤ ambang → langsung; > ambang → `approval_requests (stock_adjustment)`; daftarkan penerap di registri E0 (Owner menyetujui → mutasi dibuat, `approved_by` terisi).
5. **Stock opname** (INV-07, A13): draft → counting (snapshot `system_qty`) → reviewed → posted (hanya OWN) → mutasi `adjustment` terhadap snapshot.
6. **Impor** (INV-08, A16): impor master dan stok awal (`opening`, `ref_type='opening_import'`); all-or-nothing; cegah impor ganda.
7. **Supplier** (INV-10, S).
8. **Antarmuka**: implementasikan metode inti yang NANTI dipakai E6.2 sebagai kelas `Inventory\Services\StockService` (hitung `available`, `reserve`, `release`, `issue`), tetapi belum menggantikan `NullStockReservationService`.

### Tes wajib (E6.1)
HPP rata-rata (stok 0, stok > 0, pembulatan setengah ke atas); stok tidak negatif di bawah konkurensi (dua keluaran paralel melebihi stok → satu gagal); mutasi tak dapat diubah/dihapus; penyesuaian di bawah dan di atas ambang; opname memakai snapshot meski ada mutasi saat penghitungan; impor valid/invalid; kartu stok sesuai; UAT-14, 15, 21; otorisasi per peran (Gudang vs Owner vs Admin).

---
## E6.2 – Integrasi work order (prasyarat: E0..E5, E6.1)

### Lingkup
FR-SVC-10, FR-SVC-11, FR-INV-05, FR-INV-06, FR-INV-13. Layar: MEK-03, INV-04, INV-09, banner "siap dilanjutkan" di WO dan dasbor.

### Rincian pekerjaan
1. **Reservasi** (A6 butir 3–4, FR-INV-05): ganti `NullStockReservationService` dengan implementasi nyata: untuk tiap item barang reservasi `min(sisa_kebutuhan, available)` dengan kunci baris sparepart; ada kekurangan → WO `approved/in_progress → waiting_for_parts` (SYS). Implementasikan `releaseForWorkOrder` (FR-INV-06).
2. **Permintaan pemakaian** (MEK-03, A7): Mekanik membuat `part_issues` (requested) untuk item barang WO yang ditugaskan; batas qty terhadap item.
3. **Konfirmasi Gudang** (INV-04, A7): kunci sparepart, syarat `on_hand − reservasi_lain ≥ qty` (galat domain `STOK_DIRESERVASI_WO_LAIN`), mutasi `wo_usage` (unit_cost = HPP saat ini, ref `work_order`), `part_issues` confirmed, reservasi dikurangi atau `consumed`. Tolak dengan alasan.
4. **Daftar kekurangan** (INV-09): dari `v_stock_shortage`.
5. **Barang masuk melengkapi reservasi** (A8 butir 4): setelah penerimaan dikonfirmasi, coba lengkapi reservasi WO Waiting for Parts (WO tertua dulu); tandai "siap dilanjutkan".
6. **Syarat QC**: ganti `NullPartUsageChecker` dengan implementasi nyata (`PEMAKAIAN_BELUM_TERCATAT`).
7. Pembatalan WO: pastikan reservasi `released` dan `part_issues` requested ditolak (A9).

### Tes wajib (E6.2)
Reservasi parsial dan kekurangan muncul di daftar; WO Waiting for Parts otomatis; penerimaan barang melengkapi reservasi; konfirmasi ditolak bila mengambil stok reservasi WO lain (UAT-25); pemakaian mengurangi stok dan tercatat dengan referensi WO (UAT-10); daftar kekurangan hilang setelah barang masuk (UAT-26); UAT-08; QC ditolak bila pemakaian belum tercatat; pembatalan WO melepas reservasi; konkurensi dua WO berebut stok terakhir.

## Aturan bisnis kritis (kedua tahap)
BR-05, BR-06, BR-07, FR-INV-02 (tanpa kolom saldo), stok tidak negatif, HPP satu fungsi teruji, semua mutasi bereferensi.

## Kriteria selesai khusus
E6.1: Gudang menerima barang, melihat stok dan kartu stok, opname, dan impor stok awal. E6.2: dari estimasi disetujui hingga stok keluar terkonfirmasi, dengan kekurangan terlihat dan tidak ada stok negatif.

## Laporan akhir
Satu laporan per tahap (format `AGENTS.md` Bagian 8).
