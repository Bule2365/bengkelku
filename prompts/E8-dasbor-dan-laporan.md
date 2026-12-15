# Prompt Epik E8 – Dasbor dan Laporan

## Peran dan tujuan
Memberi pemilik dan staf gambaran real-time yang benar. Angka harus cocok dengan data.

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` Bagian 1.7; `docs/05-layar-ui.md` (OWN-01..04); `docs/03-rbac-dan-status.md` (dashboard, report_*, pembatasan widget); `docs/07-skenario-uji.md` (UAT-18); `docs/04-model-data-dan-algoritma.md` A13 butir 4 dan bagian KPI di bawah.

## Prasyarat
E0..E7 selesai.

## Lingkup
FR-RPT-01, FR-RPT-02, FR-RPT-03, FR-RPT-04 (S), FR-RPT-05 (S; kerjakan setelah semua M selesai). Layar: OWN-01, OWN-02, OWN-03, OWN-04.

## Rincian pekerjaan
1. **Dasbor** (OWN-01): booking hari ini, kendaraan sedang dikerjakan, WO belum selesai, WO menunggu sparepart, stok menipis, invoice belum bayar. Widget menurut peran (`widget_by_role`): ADM jadwal dan WO; MEK WO miliknya; GDG stok dan kekurangan; KSR invoice belum bayar; OWN semuanya.
2. **Laporan pendapatan vs piutang** (OWN-02): per periode; pendapatan = pembayaran `recorded` (bukan voided) pada periode; piutang = sisa tagihan invoice berstatus issued/partially_paid; tulis definisi di layar; tidak menghitung invoice belum bayar sebagai pendapatan. Laba kotor sederhana = Σ(`unit_price − cost_price`) × qty pada item invoice, dengan catatan bahwa jasa memakai `cost_price = 0`.
3. **Laporan stok dan pemakaian** (OWN-03, S): nilai stok (Σ on_hand × cost_price), pemakaian per periode, ekspor CSV.
4. **Laporan servis** (OWN-04, S): jumlah WO per status, rata-rata waktu pengerjaan dari `status_history` (mulai kerja → Completed), tren sederhana.
5. **KPI** (halaman atau bagian laporan Owner), definisi tertulis:
   - Booking melalui sistem per minggu (sumber `web`).
   - **Persentase booking dilayani = booking dalam periode yang akhirnya `checked_in` ÷ booking yang pernah `confirmed` dalam periode yang sama** (berbasis kohort, bukan status saat ini).
   - Rata-rata waktu tunggu = intake.`arrived_at` → mulai inspeksi.
   - Waktu penyelesaian = `started_at` → `completed_at`.
   - Akurasi stok dari opname (A13 butir 4).
   - Kejadian stok kosong = jumlah transisi ke `waiting_for_parts` per bulan.
   - Waktu pemrosesan pembayaran = invoice `issued_at` → pembayaran lunas terakhir.
   - Persentase WO dengan persetujuan tercatat (harus 100%).
6. **View baru** lewat migrasi tambahan bila perlu (mis. `v_revenue_daily`); jangan mengubah view bawaan.
7. Kinerja: query dasbor < 2 detik pada data uji NFR-01 (buat seeder data uji besar di lingkungan non-produksi); tambahkan indeks lewat migrasi bila perlu.

## Aturan bisnis kritis
BR-12; angka dasbor sama dengan data transaksi; Kasir hanya melihat rekap kas miliknya.

## Tes wajib
UAT-18; setiap angka dasbor diuji terhadap data fixture dengan hasil yang dihitung manual; pendapatan tidak memuat invoice belum bayar atau pembayaran voided; KPI kohort booking dilayani (booking yang sudah check-in tetap terhitung); widget per peran; ekspor CSV; kinerja pada data besar.

## Kriteria selesai khusus
Owner melihat pendapatan vs piutang, stok menipis, WO tertunda, dan KPI dengan definisi tertulis; angka dapat ditelusuri ke data.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
