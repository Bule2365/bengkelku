# 05 – Layar dan Antarmuka (UI)

> Rujukan wireframe tingkat rendah. Bangun UI sederhana, konsisten, mudah dipakai di ponsel (mekanik) dan desktop/tablet (admin, kasir, gudang, owner). Tidak perlu desain visual rumit: pakai komponen Tailwind/Livewire standar, tabel dan formulir yang rapi.
> ID layar (mis. SVC-03) dipakai sebagai nama komponen atau halaman dan di laporan epik.

## 1. Prinsip UX

1. Catat sekali: data terbawa dari booking ke check-in, WO, invoice. Tidak ada pengetikan ulang.
2. Mekanik mobile-first: aksi utama maksimal 3 ketukan (NFR-10), tombol besar, teks jelas.
3. Admin, kasir, gudang, owner: desktop/tablet-first, tabel dengan filter dan pencarian cepat.
4. Tampilkan hanya yang diizinkan peran. Server tetap menegakkan.
5. Aksi sensitif (batal, koreksi, penyesuaian) lewat dialog dengan alasan wajib dan menampilkan siapa penyetujunya.
6. Status selalu teks + ikon + warna (bukan warna saja). Tombol aksi status hanya yang sah menurut `status_transitions`.
7. Bahasa Indonesia; rupiah tanpa desimal dengan pemisah ribuan (Rp1.250.000); tanggal `12 Des 2026`; zona Asia/Jakarta.
8. Setiap layar punya keadaan kosong, memuat, dan galat. Pesan galat domain ditampilkan dengan bahasa jelas (lihat 06 Bagian 3).
9. Konfirmasi sebelum aksi yang tidak dapat dibalik (terbit invoice, posting opname).

## 2. Navigasi per peran

| Peran | Perangkat utama | Menu |
| --- | --- | --- |
| Pelanggan (publik) | Ponsel | Beranda, Booking |
| Admin | Desktop/tablet | Dasbor, Jadwal, Booking, Pelanggan, Check-in, Work Order |
| Mekanik | Ponsel | WO Saya |
| Gudang | Desktop/tablet | Sparepart, Pengeluaran Barang, Penerimaan, Opname, Kekurangan, Supplier |
| Kasir | Desktop/tablet | Siap Ditagih, Invoice, Rekap Kas |
| Owner | Desktop | Dasbor, Persetujuan, Laporan, Audit, Pengaturan |

## 3. Inventaris layar

Kolom Epik = kapan dibangun. Kolom Kebutuhan = FR terkait. Kolom Bergantung = keputusan yang memengaruhi (lihat `01-keputusan-final-v1.md`).

### 3.1 Publik dan akses

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| PUB-01 | Beranda dan info layanan | Layanan, jam buka, lokasi, tombol WhatsApp, tombol Booking | FR-SET-03 | E3 |
| PUB-02 | Form booking (4 langkah) | Layanan → tanggal dan slot → data pelanggan dan kendaraan → persetujuan privasi + CAPTCHA | FR-BKG-01, 10, FR-CUS-06 | E3 |
| PUB-03 | Booking diterima | Nomor booking, status Menunggu konfirmasi, tautan WhatsApp | FR-BKG-01 | E3 |
| AUT-01 | Login | Pengguna dan kata sandi, kode 2FA bila aktif | FR-AUTH-01, 07 | E0 |
| AUT-02 | Ganti kata sandi dan profil | Kata sandi, aktivasi 2FA (Owner) | FR-AUTH-05, 07 | E0 |

### 3.2 Jadwal dan pelanggan (Admin)

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| BKG-01 | Jadwal harian dan mingguan | Grid slot, booking dan walk-in, sisa kapasitas | FR-BKG-06 | E3 |
| BKG-02 | Daftar booking | Filter status, aksi cepat konfirmasi atau tolak, tanda kedaluwarsa | FR-BKG-03 | E3 |
| BKG-03 | Detail dan form booking | Input atas nama pelanggan, ubah jadwal, batal (alasan), no-show, riwayat; dialog pencocokan pelanggan dan kendaraan saat konfirmasi | FR-BKG-02, 03, 07, 09 | E3 |
| CUS-01 | Cari dan daftar pelanggan | Cari nama atau telepon, peringatan duplikat | FR-CUS-01 | E2 |
| CUS-02 | Detail pelanggan | Kendaraan, riwayat servis, status persetujuan data | FR-CUS-02, 04, 06 | E2 |
| CUS-03 | Form pelanggan dan kendaraan | Data pelanggan, nomor polisi, jenis, merek, model, tahun | FR-CUS-01, 03 | E2 |
| VEH-01 | Detail kendaraan | Riwayat servis, kilometer terakhir | FR-CUS-04 | E2 |

### 3.3 Pelayanan servis

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| SVC-01 | Check-in | Dari booking atau walk-in; keluhan, kilometer, kondisi, foto. Membuat WO Draft otomatis | FR-SVC-01, 02, FR-BKG-08 | E4 |
| SVC-02 | Daftar work order | Tabel atau papan per status, filter mekanik | FR-RPT-01 | E5 |
| SVC-03 | Detail WO (pusat kerja) | Tab: Ringkasan, Inspeksi, Estimasi, Item dan Pemakaian, QC, Lampiran, Riwayat status | FR-SVC-04..14 | E4, E5 |
| SVC-04 | Form inspeksi | Daftar periksa dari templat, temuan, foto | FR-SVC-03 | E4 |
| SVC-05 | Editor estimasi | Item jasa dan sparepart, harga snapshot, total, tandai terkirim | FR-SVC-04 | E4 |
| SVC-06 | Dialog catat persetujuan | Setuju atau tolak, oleh siapa, kanal, waktu, bukti | FR-SVC-05 | E4 |
| SVC-07 | Revisi estimasi dan riwayat versi | Item tambahan, versi lama tetap terlihat | FR-SVC-06 | E4 |
| SVC-08 | Dialog penugasan mekanik | Satu atau lebih mekanik | FR-SVC-08 | E5 |
| SVC-09 | Form QC | Hasil lulus atau gagal, catatan, penguji | FR-SVC-12 | E5 |
| SVC-10 | Penyerahan kendaraan | Tanggal, penerima, kilometer keluar | FR-SVC-13 | E5 |
| SVC-11 | Komplain dan pekerjaan ulang | Tertaut ke WO asal, buat WO baru | FR-SVC-15 | E5 |

### 3.4 Mekanik (ponsel)

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| MEK-01 | WO Saya | Daftar WO yang ditugaskan, status, kendaraan | FR-SVC-08 | E5 |
| MEK-02 | Detail WO mobile | Ubah status, catatan, foto, daftar pekerjaan, temuan tambahan | FR-SVC-09 | E5 |
| MEK-03 | Catat pemakaian sparepart | Cari SKU atau nama, jumlah, kirim ke Gudang | FR-SVC-11 | E6 |

### 3.5 Gudang

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| INV-01 | Daftar sparepart dan stok | Fisik, direservasi, tersedia, penanda minimum | FR-INV-01, 05, 07 | E6 |
| INV-02 | Detail sparepart dan kartu stok | Riwayat mutasi, filter periode | FR-INV-10 | E6 |
| INV-03 | Form master sparepart | SKU, kategori, satuan, harga, lokasi, stok minimum | FR-INV-01 | E6 |
| INV-04 | Antrean pengeluaran barang | Permintaan pemakaian dari WO; konfirmasi atau tolak | FR-SVC-11, FR-INV-05 | E6 |
| INV-05 | Penerimaan barang | Dokumen, supplier, item, konfirmasi | FR-INV-04 | E6 |
| INV-06 | Retur dan penyesuaian stok | Alasan wajib; di atas ambang → antrean Owner | FR-INV-08 | E6 |
| INV-07 | Stock opname | Draft, hitung, tinjau, posting oleh Owner | FR-INV-09 | E6 |
| INV-08 | Impor stok dan master | CSV atau Excel, galat per baris | FR-INV-11 | E6 |
| INV-09 | Daftar kekurangan sparepart | WO yang menunggu barang dan jumlah kurang | FR-INV-13 | E6 |
| INV-10 | Supplier | Nama, kontak, catatan | FR-INV-12 | E6 |

### 3.6 Kasir

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| PAY-01 | Siap ditagih dan belum bayar | WO Completed, invoice Terbit atau Dibayar sebagian | FR-PAY-01, 05 | E7 |
| PAY-02 | Detail invoice | Item, diskon, pajak, total, pembayaran, status | FR-PAY-02, 03 | E7 |
| PAY-03 | Dialog catat pembayaran | Metode, jumlah, tanggal, referensi, pembayaran sebagian | FR-PAY-04 | E7 |
| PAY-04 | Cetak atau unduh PDF | Invoice dan bukti pembayaran | FR-PAY-06 | E7 |
| PAY-05 | Rekap kas harian | Total per metode | FR-PAY-08 | E7 |
| PAY-06 | Ajukan pembatalan atau koreksi | Alasan; masuk antrean Owner | FR-PAY-03, 07 | E7 |

### 3.7 Owner dan pengaturan

| ID | Layar | Isi utama | Kebutuhan | Epik |
| --- | --- | --- | --- | --- |
| OWN-01 | Dasbor operasional | Booking hari ini, WO berjalan, menunggu sparepart, stok menipis; widget menyesuaikan peran | FR-RPT-01, 02 | E8 |
| OWN-02 | Pendapatan vs piutang | Per periode, definisi hitung tertulis | FR-RPT-03 | E8 |
| OWN-03 | Laporan stok dan pemakaian | Ekspor CSV | FR-RPT-04 | E8 |
| OWN-04 | Laporan servis | Jumlah WO, rata-rata waktu pengerjaan | FR-RPT-05 | E8 |
| OWN-05 | Antrean persetujuan | Penyesuaian stok, void pembayaran, pembatalan invoice, perubahan harga, diskon | FR-APR-01, 02 | E0 (kerangka) |
| OWN-06 | Audit log | Filter pelaku, entitas, periode; nilai lama dan baru | FR-AUTH-06 | E0 |
| SET-01 | Data bengkel | Nama, alamat, kontak, zona waktu | FR-SET-02 | E1 |
| SET-02 | Jam buka dan hari libur | Per hari, hari khusus | FR-BKG-05 | E1 |
| SET-03 | Kapasitas dan durasi | `capacity.*`, `booking.*` | FR-BKG-05 | E1 |
| SET-04 | Katalog layanan | Nama, durasi, harga standar, aktif | FR-SET-01 | E1 |
| SET-05 | Akun dan peran | Buat, nonaktifkan, beberapa peran per akun | FR-AUTH-02, 04 | E0 |
| SET-06 | Templat inspeksi dan ambang persetujuan | Daftar periksa, `approval.*` | B4 Bagian 5 | E1 |
| SET-07 | Impor pelanggan dan kendaraan | CSV atau Excel, deteksi duplikat | FR-CUS (E9) | E2 |

Layar prioritas untuk uji pengguna pertama: PUB-02, BKG-01, SVC-01, SVC-03, SVC-05, SVC-06, MEK-02, INV-04, PAY-02, OWN-05.

## 4. Alur pengguna kunci

- **F-1 Booking online:** PUB-01 → PUB-02 → PUB-03 → BKG-02 (Admin konfirmasi) → BKG-01.
- **F-2 Walk-in sampai disetujui:** CUS-01 → SVC-01 (WO Draft) → SVC-04 → SVC-05 → SVC-06 → WO Approved, stok direservasi.
- **F-3 Pekerjaan tambahan:** MEK-02 (temuan) → WO Menunggu keputusan pelanggan → SVC-07 → SVC-06 → WO kembali Dikerjakan.
- **F-4 Servis sampai lunas:** MEK-01 → MEK-02 → MEK-03 → INV-04 (Gudang konfirmasi) → SVC-09 (QC) → PAY-02 → PAY-03 → SVC-10 → WO Ditutup.
- **F-5 Koreksi dan penyesuaian:** PAY-06 atau INV-06 → OWN-05 (Owner setuju) → OWN-06.

## 5. Wireframe

Harga dan nama hanya ilustrasi.

**PUB-02 Form booking**

```
+----------------------------------------------+
| [Logo] Nama Bengkel          Layanan  Kontak |
+----------------------------------------------+
| Booking Servis                               |
| 1 Layanan > 2 Jadwal > 3 Data Anda > 4 Selesai|
|                                              |
| Pilih layanan                                |
| [x] Servis berkala  (+-90 mnt)  Rp 350.000   |
| [ ] Ganti oli       (+-30 mnt)  Rp 120.000   |
|                                              |
| Tanggal: [ 12 Des 2026 v ]                   |
| Slot: [08:00] [09:00] [10:00 penuh] [11:00]  |
|                                              |
| Nama [____________]  No. HP [____________]   |
| No. polisi [______]  Jenis [Mobil v]         |
| Merek/model [____________]                   |
| Keluhan (opsional) [____________________]    |
| [x] Saya setuju data diproses (Kebijakan)    |
| [ CAPTCHA ]                                  |
|           [ Ajukan Booking ]                 |
+----------------------------------------------+
```

**SVC-03 Detail WO (Admin)**

```
+------------------------------------------------------------+
| WO-2026-000123  B 1234 XYZ  Avanza        [Dikerjakan]     |
| Budi S. 0812xxxx  Check-in 09:10  Mekanik: Andi, Rudi      |
+------------------------------------------------------------+
| Ringkasan | Inspeksi | Estimasi | Item | QC | Lampiran | Riwayat |
+------------------------------------------------------------+
| Keluhan: AC kurang dingin          KM: 84.200              |
| Estimasi v2 [Disetujui] Rp 1.250.000  (lihat revisi)       |
|  Persetujuan: Pak Budi via WhatsApp, 12/12 10:05 [bukti]   |
|                                                            |
| Item                    Qty   Harga     Stok               |
| Jasa servis AC           1    150.000   -                  |
| Freon R134a              2    120.000   Tersedia           |
| Filter kabin             1     85.000   Kurang (0)         |
|                                                            |
| [Tugaskan Mekanik] [Revisi Estimasi] [Batalkan WO]         |
+------------------------------------------------------------+
```

**SVC-05 Editor estimasi dan SVC-06 dialog persetujuan**

```
Estimasi v1 [Draf]                         WO-2026-000123
[+ Jasa]  [+ Sparepart (cari SKU / nama)]
| Item            | Qty | Harga (snapshot) | Subtotal |
| Jasa servis AC  |  1  |          150.000 |  150.000 |
| Freon R134a     |  2  |          120.000 |  240.000 |
Total                                         390.000
[Simpan draf]  [Tandai terkirim: WA / telepon / langsung]

Setelah terkirim: [Catat Persetujuan]
+-- Dialog ------------------------------------------+
| Diputuskan oleh [Budi S.]  Kanal [WhatsApp v]       |
| Waktu [12/12 10:05]  Bukti [Unggah tangkapan layar] |
| Catatan [______]                                    |
| [Setuju]  [Tolak (alasan wajib)]                    |
+-----------------------------------------------------+
```

**MEK-02 Detail WO mobile**

```
+------------------------+
| < WO-2026-000123       |
| B 1234 XYZ - Avanza    |
| Status: Dikerjakan     |
| Keluhan: AC kurang dingin |
|------------------------|
| [ Foto ]  [ Catatan ]  |
| Pekerjaan              |
| [x] Cek kebocoran      |
| [ ] Isi freon          |
| Sparepart              |
| Freon R134a x2 [Catat pakai] |
|------------------------|
| [ Temuan tambahan ]    |
| [ Selesai > QC ]       |
+------------------------+
```

Tombol "Selesai > QC" aktif hanya bila semua item pekerjaan ditandai selesai (BR-08).

## 6. Label status (teks + ikon + warna)

- **Booking:** pending Menunggu konfirmasi; confirmed Terkonfirmasi; rescheduled Dijadwal ulang; cancelled Dibatalkan; checked_in Sudah datang; no_show Tidak datang.
- **Estimasi:** draft Draf; sent Terkirim; approved Disetujui; rejected Ditolak; superseded Diganti revisi.
- **Work order:** draft Draf; awaiting_approval Menunggu persetujuan; approved Disetujui; waiting_for_parts Menunggu sparepart; in_progress Dikerjakan; pending_customer_decision Menunggu keputusan pelanggan; quality_control QC; completed Selesai; invoiced Ditagih; closed Ditutup; cancelled Dibatalkan.
- **Part issue:** requested Diminta; confirmed Dikeluarkan; rejected Ditolak.
- **Invoice:** issued Terbit; partially_paid Dibayar sebagian; paid Lunas; cancelled Dibatalkan.
- **Pembayaran:** recorded Tercatat; voided Dibatalkan.
- **Opname:** draft Draf; counting Dihitung; reviewed Ditinjau; posted Diposting; cancelled Dibatalkan.
- **Permintaan persetujuan:** pending Menunggu; approved Disetujui; rejected Ditolak; cancelled Dibatalkan.

Warna: netral (draf), kuning (menunggu), biru (berjalan), hijau (selesai/lunas), merah atau abu (dibatalkan/bermasalah). Simpan pemetaan ini di satu tempat (komponen `StatusBadge`).

## 7. Pola interaksi bersama

- Dialog alasan untuk pembatalan, koreksi, penyesuaian; tampilkan penyetuju yang dibutuhkan.
- Pencarian cepat satu kotak untuk nomor polisi, nama, telepon, SKU, nomor dokumen.
- Unggah foto dari kamera ponsel dengan batas ukuran dan tipe berkas.
- Tombol aksi hanya muncul bila transisi status sah dan peran berwenang.
- Cetak/unduh PDF dengan format rupiah dan tanggal konsisten.
