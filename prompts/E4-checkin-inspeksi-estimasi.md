# Prompt Epik E4 – Check-in, Inspeksi, Estimasi, dan Persetujuan

## Peran dan tujuan
Alur penerimaan kendaraan sampai persetujuan pelanggan tercatat. Ini inti perlindungan dari sengketa biaya (BR-01).

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` FR-SVC-01..07, FR-BKG-08; `docs/04-model-data-dan-algoritma.md` A4, A5, A6; `docs/03-rbac-dan-status.md` Bagian 6.2 dan 6.3 (estimasi dan WO); `docs/05-layar-ui.md` (SVC-01, 03, 04, 05, 06, 07, wireframe SVC-03/05); `docs/07-skenario-uji.md` (UAT-04..07); `db/01_schema.sql` bagian work_orders, estimates, approvals dan trigger terkait.

## Prasyarat
E0..E3 selesai. Modul stok (E6) BELUM ada: gunakan antarmuka (lihat Rincian butir 6).

## Lingkup
Kebutuhan (ID eksplisit): FR-SVC-01, FR-SVC-02 (S), FR-SVC-03, FR-SVC-04, FR-SVC-05, FR-SVC-06, FR-SVC-07, FR-BKG-08. Layar: SVC-01, SVC-03 (tab Ringkasan, Inspeksi, Estimasi, Lampiran, Riwayat; tab Item/Pemakaian hanya baca), SVC-04, SVC-05, SVC-06, SVC-07.

## Di luar lingkup
Pengerjaan, QC, penyerahan (E5); reservasi nyata dan pemakaian sparepart (E6.2); pembayaran.

## Rincian pekerjaan
1. **Check-in** (A4): dari booking Confirmed atau walk-in (cari/buat pelanggan dan kendaraan). Satu transaksi: intake + WO `draft` + booking → `checked_in` + `last_odometer`. Walk-in: tampilkan peringatan bila slot penuh tetapi tetap diterima (D-02). Lampiran foto (S): unggah privat sesuai `docs/08` Bagian 6.
2. **Inspeksi**: form berdasarkan templat (`inspection.template`) + catatan temuan + foto. Mekanik hanya pada WO yang ditugaskan (restriction `assigned_only`); Admin lihat.
3. **Estimasi** (A5): buat versi, tambah item jasa/sparepart dengan harga snapshot (jasa dari `services`, barang dari `spareparts.sell_price`), total otomatis, hanya saat Draft. Mekanik boleh mengusulkan item tanpa mengubah harga (D-03). Kirim (ADM): Draft → Sent; WO Draft → Awaiting Approval.
4. **Catat persetujuan** (SVC-06): setuju/tolak, nama pemutus, kanal, waktu, bukti opsional. Setuju → alur A6 butir 1–2 (sinkron item WO dengan snapshot harga jual dan HPP; WO → Approved). Tolak → WO dibatalkan sesuai A5 (alasan; tanpa biaya, D-11).
5. **Revisi** (A5, N-05): versi kumulatif; yang lama `superseded` hanya saat revisi disetujui; item tambahan ditandai `is_additional`; revisi ditolak mengembalikan WO ke In Progress (butuh E5 untuk In Progress; uji dengan fixture status).
6. **Antarmuka stok sementara**: buat `Inventory\Contracts\StockReservationService` dengan metode `reserveForWorkOrder(WorkOrder $wo): ReservationResult` (berisi daftar kekurangan). Sediakan `NullStockReservationService` (tidak mereservasi, mengembalikan "tanpa kekurangan") yang dipakai sampai E6.2, di-bind lewat container. A6 butir 3–4 memanggil antarmuka ini; E6.2 mengganti implementasinya. Jangan menulis ke tabel stok dari modul Service.
7. **WO detail (SVC-03)**: tab dan riwayat status dari `status_history`; aksi yang tampil hanya transisi sah (`StatusMachine`) sesuai peran.

## Aturan bisnis kritis
BR-01 (WO tidak boleh Approved tanpa persetujuan: database menolak), BR-02, BR-09 (snapshot harga), item estimasi terkunci setelah Sent, satu estimasi approved dan satu terbuka per WO, Mekanik tidak mengubah harga, nomor WO dari `fn_next_doc_no`.

## Tes wajib
UAT-04..07; WO Draft dibuat otomatis saat check-in; walk-in dihitung kapasitas; estimasi terkunci setelah Sent; Approved tanpa persetujuan ditolak; revisi kumulatif dan urutan `superseded` benar; penolakan awal membatalkan WO; penolakan revisi mempertahankan versi lama; snapshot harga tidak berubah ketika harga katalog berubah; otorisasi dan `assigned_only`; `NullStockReservationService` terikat dan dapat diganti.

## Kriteria selesai khusus
Admin dapat check-in kendaraan, mekanik mengisi inspeksi, estimasi dikirim dan persetujuan tercatat dengan bukti, WO menjadi Approved dengan item WO ber-snapshot.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
