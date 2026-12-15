# 07 – Skenario Uji dan Syarat Pengujian Otomatis

## 1. Tingkat pengujian

| Tingkat | Cakupan | Alat |
| --- | --- | --- |
| Basis data | 32 uji aturan inti + 35 uji perjalanan ujung ke ujung (algoritma A2..A14, A17 dieksekusi ke database) | `db/03_smoke_test.sql` dan `db/04_journey_test.sql` via `scripts/verify-db.sh` (HARUS lulus semua setelah migrasi apa pun) |
| Unit | Algoritma A1..A17 (slot, HPP, pajak, pencocokan item, normalisasi telepon dan nomor polisi, pemetaan galat) | Pest |
| Otorisasi | Setiap peran × setiap izin sesuai `role_permissions`, termasuk pembatasan | Pest, dibangkitkan dari database |
| Fitur/Integrasi | Alur ujung ke ujung per epik lewat Action dan HTTP | Pest (PostgreSQL nyata, bukan SQLite) |
| Konkurensi | Booking slot terakhir, reservasi stok, pembayaran ganda | Pest dengan proses paralel |
| Keamanan | CSRF, XSS, IDOR, batas laju, unggah berkas | Pest + pemeriksaan manual |
| UAT | Skenario bisnis di bawah, oleh pengguna sebenarnya | Manusia |

Aturan: tes memakai basis data PostgreSQL 16 yang dimigrasi dari `db/` (bukan mock). Tiap tes memulai dari keadaan bersih (transaksi yang di-rollback atau database uji dibuat ulang).

## 2. Skenario UAT

| ID | Skenario | Pelaku | Hasil yang diharapkan | Kebutuhan |
| --- | --- | --- | --- | --- |
| UAT-01 | Pelanggan memesan slot lewat web | PLG, ADM | Booking Pending muncul di jadwal | FR-BKG-01 |
| UAT-02 | Dua booking bersamaan pada slot terakhir | ADM | Hanya satu diterima | FR-BKG-04 |
| UAT-03 | Admin mengonfirmasi, menunda, membatalkan booking | ADM | Status dan slot sesuai mesin status | FR-BKG-03 |
| UAT-04 | Check-in walk-in tanpa booking | ADM | Kendaraan terdata, WO Draft dibuat, kapasitas terhitung | FR-SVC-01 |
| UAT-05 | Inspeksi dan estimasi disetujui lewat WhatsApp | MEK, ADM | Persetujuan tercatat (kanal, waktu); WO Approved | FR-SVC-03..05 |
| UAT-06 | Estimasi ditolak | ADM | WO dibatalkan, reservasi dilepas | FR-SVC-05, 14 |
| UAT-07 | Pekerjaan tambahan di tengah servis | MEK, ADM | WO Pending Customer Decision; revisi disetujui; item tambahan baru dikerjakan | FR-SVC-06 |
| UAT-08 | Sparepart kurang saat WO disetujui | ADM, GDG | WO Waiting for Parts; kekurangan di daftar; lanjut setelah barang masuk | FR-SVC-10, FR-INV-04, 13 |
| UAT-09 | Mekanik memperbarui progres dari ponsel | MEK | Status berubah; admin melihat tanpa bertanya | FR-SVC-09, NFR-10 |
| UAT-10 | Pemakaian sparepart mengurangi stok | MEK, GDG | Permintaan → konfirmasi Gudang → mutasi keluar terkait WO; stok tersedia benar | FR-SVC-11, FR-INV-05 |
| UAT-11 | QC gagal lalu lulus | ADM | WO kembali In Progress lalu Completed | FR-SVC-12 |
| UAT-12 | Invoice, pembayaran sebagian, lunas | KSR | Issued → Partially Paid → Paid; bukti tersedia | FR-PAY-01..06 |
| UAT-13 | Koreksi invoice yang sudah terbit | KSR, OWN | Tidak dapat diedit; hanya pembatalan dengan persetujuan Owner | FR-PAY-03 |
| UAT-14 | Stock opname dengan selisih | GDG, OWN | Mutasi penyesuaian terbentuk setelah diposting Owner | FR-INV-09 |
| UAT-15 | Stok mencapai minimum | GDG | Peringatan muncul | FR-INV-07 |
| UAT-16 | Pengguna mencoba fungsi di luar perannya | Semua | Ditolak (403), tidak tampil di menu | FR-AUTH-03 |
| UAT-17 | Penelusuran audit atas perubahan harga dan stok | OWN | Pelaku, waktu, nilai lama dan baru terlihat | FR-AUTH-06 |
| UAT-18 | Laporan pendapatan vs piutang | OWN | Invoice belum bayar tidak dihitung pendapatan | FR-RPT-03 |
| UAT-19 | Booking Pending kedaluwarsa | Sistem | Setelah batas waktu dibatalkan otomatis; slot lepas | FR-BKG-03, N-01 |
| UAT-20 | Penandaan no-show | ADM | Tombol aktif setelah toleransi; slot dilepas | FR-BKG-07 |
| UAT-21 | Impor stok awal valid dan tidak valid | GDG | Valid: semua masuk sebagai mutasi opening. Tidak valid: galat per baris, tidak ada yang masuk | FR-INV-11 |
| UAT-22 | Pembatalan WO setelah sebagian sparepart dikeluarkan | ADM, GDG | Reservasi dilepas; pemakaian terkonfirmasi tetap tercatat; retur manual tersedia | FR-SVC-14 |
| UAT-23 | Komplain/pekerjaan ulang | ADM | WO baru tertaut `origin_wo_id`; WO lama tetap Closed | FR-SVC-15 |
| UAT-24 | Perlindungan form booking publik | PLG | Batas laju dan CAPTCHA bekerja; respons tidak membocorkan data pelanggan | FR-BKG-10 |
| UAT-25 | Gudang tidak boleh mengambil stok yang direservasi WO lain | GDG | Konfirmasi ditolak dengan pesan jelas | FR-SVC-11, BR-06 |
| UAT-26 | Daftar kekurangan muncul lalu hilang setelah barang masuk | GDG, ADM | Baris kekurangan ada saat kurang; hilang setelah penerimaan dan reservasi dilengkapi | FR-INV-13 |

Kriteria lulus UAT: semua skenario Must lulus; tidak ada cacat kritis atau tinggi terbuka (kritis: data atau uang/stok salah/hilang; tinggi: alur utama terhenti tanpa solusi sementara); pemilik dan perwakilan pengguna menandatangani berita acara.

## 3. Tes otomatis wajib per epik (ringkas)

- **E0:** login/logout, pembatasan percobaan, RBAC (matriks lengkap), audit log tercatat saat ubah harga, pemetaan galat, `DbContext` menyetel `app.user_id`, penomoran dokumen berurutan di bawah paralelisme, CI hijau.
- **E1–E2:** harga katalog berubah tidak memengaruhi WO lama; normalisasi telepon dan nomor polisi; duplikat telepon memberi peringatan; hapus pelanggan bertransaksi ditolak.
- **E3:** UAT-01..03, 19, 20, 24; konkurensi slot terakhir (dua proses paralel, satu berhasil); slot tidak muncul di hari libur; Pending tidak membuat pelanggan/kendaraan.
- **E4:** UAT-04..07; WO tidak dapat Approved tanpa persetujuan; estimasi terkunci setelah Sent; revisi kumulatif dan satu approved aktif; mekanik tidak dapat mengubah harga.
- **E5:** UAT-09, 11, 22, 23; semua transisi sah diuji dan transisi tidak sah ditolak; mekanik hanya WO miliknya; penguji QC bukan pekerja; penyerahan hanya setelah Paid.
- **E6:** UAT-08, 10, 14, 15, 21, 25, 26; reservasi parsial; HPP rata-rata bergerak (kasus on_hand 0, kasus pembulatan); stok tidak negatif di bawah konkurensi; impor all-or-nothing; opname memakai snapshot.
- **E7:** UAT-12, 13; pembayaran ganda dengan Idempotency-Key sama hanya tercatat sekali; melebihi tagihan ditolak; void mengembalikan status; pajak dan pembulatan; diskon di atas ambang menunggu Owner.
- **E8:** UAT-18; angka dasbor cocok dengan data; pendapatan tidak memuat invoice belum bayar; widget menurut peran.
- **E9:** impor produksi di staging, restore backup berhasil, UAT lengkap.
