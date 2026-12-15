# 00 – Ringkasan Produk dan Glosarium

## 1. Apa yang dibangun

Aplikasi web manajemen bengkel (MVP, Rilis 1) untuk satu bengkel, siap multi-cabang. Mengganti pencatatan manual untuk: booking servis, penerimaan kendaraan, inspeksi, estimasi dan persetujuan pelanggan, work order, pemakaian sparepart dan stok, invoice dan pembayaran manual, dasbor dan laporan.

**Masalah yang diselesaikan MVP:** booking tidak teratur, stok tidak akurat, sengketa biaya karena persetujuan tidak tercatat, pemilik tidak punya gambaran real-time.

**Bukan bagian MVP** (jangan dibangun): chatbot, payment gateway/pembayaran online, pembelian online ke supplier dan PO, notifikasi otomatis WhatsApp/SMS/email, portal akun pelanggan, multi-cabang aktif, aplikasi mobile native, integrasi akuntansi, API supplier.

## 2. Alur utama

Booking (opsional) → Konfirmasi → Check-in (WO Draft dibuat) → Inspeksi → Estimasi → Persetujuan pelanggan (dicatat admin) → WO Approved + reservasi stok → Pengerjaan (mekanik) → Permintaan pemakaian sparepart → Konfirmasi Gudang (stok keluar) → Quality control → Completed → Invoice → Pembayaran → Penyerahan → WO Closed.

Pekerjaan tambahan di tengah servis: temuan → WO Pending Customer Decision → revisi estimasi (versi baru) → persetujuan baru → kembali In Progress.

## 3. Peran pengguna

OWN Owner, ADM Admin/Service Advisor, MEK Mekanik, GDG Petugas Gudang, KSR Kasir, PBL Pembelian (Fase 3), PLG Pelanggan (hanya halaman publik). Detail: `03-rbac-dan-status.md`.

## 4. Peta dokumen

| File | Isi | Dipakai untuk |
| --- | --- | --- |
| `01-keputusan-final-v1.md` | Nilai keputusan bisnis yang BERLAKU (D-01..D-20, N-01..N-11) | Menghilangkan keraguan "bagaimana seharusnya" |
| `02-kebutuhan.md` | Kebutuhan fungsional (FR), aturan bisnis (BR), nonfungsional (NFR) dengan kriteria penerimaan | Apa yang harus dibuat |
| `03-rbac-dan-status.md` | Matriks izin, pembatasan, ambang, mesin status | Otorisasi dan alur status |
| `04-model-data-dan-algoritma.md` | Modul, tabel, invarian, algoritma operasi kritis | Cara menulis logika bisnis |
| `05-layar-ui.md` | Inventaris layar, wireframe, label status | Antarmuka |
| `06-kontrak-operasi-dan-api.md` | Operasi per modul, endpoint HTTP, pemetaan galat | Antarmuka layanan |
| `07-skenario-uji.md` | UAT dan syarat pengujian otomatis | Verifikasi |
| `08-arsitektur-dan-konvensi.md` | Stack, struktur kode, konvensi, lingkungan, keamanan | Cara membangun |
| `../db/` | Skema, seed, uji asap PostgreSQL | SUMBER KEBENARAN data dan aturan inti |

## 5. Glosarium

| Istilah | Arti |
| --- | --- |
| Work order (WO) | Perintah kerja servis atas satu kendaraan. Dibuat sebagai Draft saat check-in |
| Intake / check-in | Penerimaan kendaraan di bengkel (dari booking atau walk-in) |
| Estimasi | Perkiraan biaya jasa dan sparepart yang disetujui pelanggan sebelum pengerjaan; berversi |
| Approval | Catatan persetujuan/penolakan estimasi oleh pelanggan (siapa, kapan, kanal). BUKAN approval_requests |
| approval_requests | Antrean persetujuan INTERNAL oleh Owner (penyesuaian stok, pembatalan invoice, dst.) |
| Mutasi stok | Satu catatan pergerakan stok. Append-only. Stok = jumlah mutasi |
| Reservasi stok | Stok dialokasikan ke item WO yang disetujui, belum dipakai |
| Part issue | Permintaan pemakaian sparepart oleh mekanik; dikonfirmasi Gudang menjadi mutasi keluar |
| Slot | Rentang waktu yang dapat dipesan; kapasitas = maksimal N kendaraan per slot |
| Snapshot harga | Harga disalin ke estimasi/WO/invoice saat dibuat; perubahan master tidak mengubah transaksi lama |
| Walk-in | Kendaraan datang tanpa booking |
| Rework | Pekerjaan ulang karena komplain; dibuat sebagai WO baru dengan `origin_wo_id` |
| HPP | Harga pokok; rata-rata bergerak (D-09) |
| UAT | User Acceptance Test oleh pengguna sebenarnya |
