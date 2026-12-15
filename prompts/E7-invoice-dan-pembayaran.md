# Prompt Epik E7 – Invoice dan Pembayaran

> Menyangkut uang. Kirim RENCANA dulu (Varian B) sebelum menulis kode.

## Peran dan tujuan
Menerbitkan invoice dari WO Completed, mencatat pembayaran manual (tunai, transfer, QRIS), status invoice otomatis, bukti cetak, pembatalan dan void dengan persetujuan Owner, rekap kas.

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` Bagian 1.6; `docs/01-keputusan-final-v1.md` (D-08, D-10, D-13, N-03, N-07); `docs/04-model-data-dan-algoritma.md` A11, A12, A17; `docs/03-rbac-dan-status.md` Bagian 5, 6.4, 6.5; `docs/05-layar-ui.md` (PAY-01..06); `docs/07-skenario-uji.md` (UAT-12, 13); `db/01_schema.sql` bagian invoices, payments dan trigger.

## Prasyarat
E0..E5 selesai (E6 tidak wajib untuk E7, tetapi item barang WO sudah memakai HPP dari E4/E6).

## Lingkup
FR-PAY-01, FR-PAY-02, FR-PAY-03, FR-PAY-04, FR-PAY-05, FR-PAY-06, FR-PAY-07, FR-PAY-08 (S). Layar: PAY-01..06. Penerap persetujuan `discount`, `payment_void`, `invoice_cancel`.

## Di luar lingkup
Payment gateway, pembayaran tempo/piutang lanjutan, uang muka, integrasi akuntansi.

## Rincian pekerjaan
1. **Terbit invoice** (A11): dari WO `completed`; item dari `work_order_items` (snapshot); diskon (di atas `approval.invoice_discount_value` oleh non-Owner → `approval_requests discount`, invoice belum terbit sampai disetujui); pajak dari `tax.vat_percent` dengan pembulatan setengah ke atas; `INV` nomor; WO → `invoiced`. Satu transaksi.
2. **Invoice terkunci** (FR-PAY-03): tidak ada tombol ubah; layar menampilkan "terkunci". Koreksi hanya lewat pembatalan.
3. **Pembayaran** (A12): `POST /invoices/{id}/payments` dengan Idempotency-Key; metode tunai/transfer/qris/lainnya; pembayaran sebagian; referensi; tidak melebihi sisa (galat database dipetakan). Status invoice dibaca dari database (trigger menghitung).
4. **Void dan batal** (A12, A17): Kasir mengajukan dengan alasan; Owner menyetujui di OWN-05; penerap `payment_void` (void → status dihitung ulang) dan `invoice_cancel` (syarat `paid_amount = 0`; invoice cancelled + WO `invoiced → completed`).
5. **Cetak/unduh PDF** (FR-PAY-06): invoice dan bukti pembayaran dengan nomor, rincian, pajak, metode, tanggal; identitas bengkel dari pengaturan.
6. **Daftar dan rekap**: PAY-01 siap ditagih dan belum bayar; PAY-05 rekap kas harian per metode (`v_daily_cash`; Kasir hanya rekap miliknya).
7. **Penyerahan** (dari E5): pastikan alur lengkap WO Completed → Invoiced → Paid → Penyerahan → Closed berjalan dengan tes ujung ke ujung.

## Aturan bisnis kritis
BR-10 (invoice tidak diedit), BR-11 (Paid hanya dari pembayaran Kasir), BR-12 (pendapatan dari pembayaran), tidak melebihi tagihan, Idempotency-Key mencegah catatan ganda, void/batal hanya dengan alasan dan persetujuan Owner, satu invoice aktif per WO.

## Tes wajib
UAT-12, 13; alur penuh sampai Closed; pembayaran sebagian lalu lunas; pembayaran melebihi ditolak; permintaan ulang dengan Idempotency-Key sama hanya satu catatan (uji paralel); void mengembalikan status; batal invoice ditolak bila masih ada pembayaran; perhitungan pajak dan pembulatan; diskon di atas ambang menunggu Owner; edit invoice terbit ditolak; otorisasi per peran (Kasir vs Owner vs Admin); PDF berisi nomor dan total benar.

## Kriteria selesai khusus
Kasir menerbitkan invoice tanpa mengetik ulang, mencatat pembayaran sebagian dan lunas, mencetak bukti; Owner menyetujui koreksi; semua tercatat di audit log.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
