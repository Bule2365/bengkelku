# 01 – Keputusan Final v1 (nilai yang BERLAKU)

> Status: dipakai sebagai keputusan sementara (default "Usulan") sampai pemilik mengubahnya. Jika agen menemukan hal yang tidak tercakup di sini atau di dokumen lain, JANGAN mengarang: pakai nilai paling sederhana yang konsisten dengan dokumen, catat di `docs/DECISIONS-LOG.md` (buat bila belum ada), lalu lanjutkan atau tanyakan bila berdampak besar.
> Perubahan nilai di masa depan dilakukan lewat pengaturan (`workshop_settings`) bila tertulis kolom "Kunci", selain itu lewat perubahan dokumen terlebih dahulu.

## 1. Keputusan bisnis (D-01 s.d. D-14)

| ID | Keputusan | Cara diterapkan |
| --- | --- | --- |
| D-01 | Melayani mobil dan motor (dan lainnya) | `vehicles.vehicle_type` enum (mobil, motor, lainnya); pilihan di form kendaraan dan booking publik |
| D-02 | Walk-in diterima tanpa booking; dihitung terhadap kapasitas | Intake tanpa `booking_id`; `fn_slot_load` menghitungnya |
| D-03 | Mekanik mengusulkan item estimasi; Admin menyusun akhir dan mengirim | MEK boleh membuat/mengubah estimasi Draft pada WO yang ditugaskan (tanpa ubah harga); hanya ADM yang menandai Sent dan mencatat persetujuan |
| D-04 | Pelanggan mengajukan lewat web (Pending), Admin mengonfirmasi | Booking publik status `pending`; admin → `confirmed` |
| D-05 | Kapasitas = maksimal N kendaraan per slot | Kunci `capacity.max_per_slot` (contoh 3), `capacity.slot_minutes` (60). Hanya ganti isi `fn_slot_load` bila aturan berubah |
| D-06 | Persetujuan pembelian | Ditunda ke Fase 3; tidak dibangun |
| D-07 | Persetujuan pelanggan dicatat oleh Admin | Tabel `approvals`: nama pemutus, kanal (lisan, whatsapp, telepon, tertulis), waktu, bukti opsional (lampiran), catatan |
| D-08 | Metode bayar: tunai, transfer, QRIS, lainnya (dicatat manual) | enum `payment_method`; tanpa integrasi gateway |
| D-09 | HPP rata-rata bergerak, dibulatkan ke rupiah terdekat (setengah ke atas) | Kunci `costing.method` = moving_average; lihat algoritma di 04 |
| D-10 | PPN dapat diatur | Kunci `tax.vat_percent` (default 0). Pajak = pembulatan(setengah ke atas)((subtotal − diskon) × persen / 100), tampil terpisah di invoice. Persentase ditetapkan pemilik/konsultan pajak |
| D-11 | Tidak ada biaya inspeksi otomatis bila estimasi ditolak | WO dibatalkan tanpa invoice. Bila pemilik ingin biaya, itu perubahan scope |
| D-12 | Komplain dicatat; durasi garansi tidak ditegakkan sistem | `complaints` + WO baru dengan `origin_wo_id`; keterangan garansi berupa teks bebas |
| D-13 | Tidak ada pembayaran tempo di MVP | Penyerahan kendaraan hanya setelah invoice `paid` (BR-14) |
| D-14 | Tidak ada uang muka pesanan khusus | Tidak dibangun |

## 2. Keputusan teknis dan anggaran (D-15 s.d. D-20)

| ID | Keputusan | Catatan |
| --- | --- | --- |
| D-15 | Pengembang = AI agent; pemilik/penanggung jawab teknis meninjau | Agen bekerja per epik, di cabang Git terpisah, dengan tes otomatis |
| D-16 | Laravel (PHP) + PostgreSQL 16 + Livewire + Tailwind CSS + Pest | Pakai versi stabil terbaru yang didukung; catat versi di `docs/DEV.md` |
| D-17 | Hosting belum ditetapkan | Bangun agnostik: Docker Compose untuk dev dan produksi; HTTPS di depan aplikasi |
| D-18 | Kanal notifikasi | Fase 3; tidak dibangun |
| D-19 | Anggaran dan batas waktu | Belum ditetapkan; tidak memengaruhi kode |
| D-20 | Product owner harian | Manusia yang menerima laporan akhir tiap epik dan menyetujui merge |

## 3. Keputusan tambahan (N-01 s.d. N-11)

| ID | Keputusan | Kunci pengaturan / penerapan |
| --- | --- | --- |
| N-01 | Booking Pending kedaluwarsa otomatis setelah 24 jam | `booking.pending_expiry_minutes` = 1440; penjadwal membatalkan dengan alasan "kedaluwarsa" (peran SYS) |
| N-02 | Toleransi sebelum No-show: 30 menit | `booking.noshow_tolerance_minutes` = 30; ditandai Admin (tidak otomatis) |
| N-03 | Ambang persetujuan Owner | `approval.stock_adjustment_value` = 500000, `approval.opname_diff_percent` = 5, `approval.invoice_discount_value` = 100000 |
| N-04 | Konfirmasi pengeluaran sparepart oleh Petugas Gudang | Bila satu orang merangkap Mekanik dan Gudang, konfirmasi tetap dicatat atas nama pengguna yang melakukannya |
| N-05 | Revisi estimasi memuat SEMUA item (kumulatif); item tambahan diberi `is_additional` pada item WO | Versi lama tetap terlihat (status `superseded`) |
| N-06 | Form booking publik dilindungi CAPTCHA + pembatasan laju (+ honeypot) | OTP nomor HP TIDAK dibangun; interface `CaptchaVerifier` agar penyedia dapat diganti |
| N-07 | Kendaraan tidak diserahkan sebelum lunas | sama dengan D-13 |
| N-08 | Data pribadi: pencatatan persetujuan (`customers.consent_at`), akses menurut peran, masa simpan ditetapkan pemilik | Fitur hapus/anonimkan data pelanggan di luar MVP; catat sebagai Fase berikutnya |
| N-09 | Data operasional awal (jam buka, hari libur, bay, durasi) diisi pemilik lewat layar pengaturan | Seed hanya memberi nilai contoh |
| N-10 | Templat inspeksi: daftar periksa yang dapat diatur di layar pengaturan | Disimpan sebagai pengaturan; bawaan: rem, oli, ban, aki, lampu, AC, suspensi |
| N-11 | Tanpa pembulatan harga; nomor dokumen `JENIS-TAHUN-NNNNNN` | `fn_next_doc_no(branch, 'BKG' atau 'WO' atau 'INV' atau 'GR' atau 'OPN')` |

## 4. Aturan umum untuk nilai yang belum diputuskan

1. Pakai nilai di tabel ini.
2. Jika tidak ada, pilih opsi paling sederhana dan aman, tulis di `DECISIONS-LOG.md` (tanggal, konteks, pilihan, alasan).
3. Jangan menambah fitur di luar lingkup (Bagian 1 file 00) walau terlihat berguna. Catat sebagai saran di laporan akhir.
