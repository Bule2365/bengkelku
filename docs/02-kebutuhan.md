# 02 – Kebutuhan (FR, BR, NFR)

> Versi kerja v1.1 = SRS B3 v0.1 + perbaikan hasil T1 dan T2. Baris bertanda **[v1.1]** berubah atau baru. Prioritas: **M** wajib di MVP, **S** diupayakan, boleh ditunda tanpa menggagalkan go-live (kerjakan setelah semua M di epiknya selesai).
> Format ID: FR-MODUL-nn, BR-nn, NFR-nn. Setiap FR harus punya minimal satu tes otomatis atau skenario UAT di `07-skenario-uji.md`.

## 1. Fungsional

### 1.1 Pengguna dan hak akses (AUTH) – epik E0

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-AUTH-01 | Pengguna internal login/logout dengan username atau email + kata sandi | Semua internal | M | Kredensial salah ditolak; sesi berakhir setelah logout atau tidak aktif; pembatasan percobaan login |
| FR-AUTH-02 | Owner membuat, menonaktifkan, mengatur peran akun | OWN | M | Akun nonaktif tidak bisa login; perubahan tercatat di audit log |
| FR-AUTH-03 | Setiap fungsi dibatasi menurut peran (RBAC) | Semua | M | Akses di luar peran ditolak server (HTTP 403) dan tidak tampil di menu; sesuai `03-rbac-dan-status.md` |
| FR-AUTH-04 | Satu akun boleh banyak peran | OWN | M | Hak = gabungan semua peran |
| FR-AUTH-05 | Pengguna mengganti kata sandi; Owner mereset | Semua | M | Kata sandi ter-hash (Argon2id atau bcrypt); panjang minimal diterapkan |
| FR-AUTH-06 | Audit log: siapa, kapan, apa, nilai lama dan baru untuk stok, harga, pembayaran, status WO, akun | Sistem | M | Dihasilkan trigger database; tidak ada fungsi ubah/hapus; Owner dapat melihat dan memfilter |
| FR-AUTH-07 **[v1.1]** | Autentikasi dua langkah (TOTP) untuk Owner | OWN | S | Dapat diaktifkan di profil; saat aktif, login Owner meminta kode |

### 1.2 Pelanggan dan kendaraan (CUS) – epik E2

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-CUS-01 | Buat, ubah, cari pelanggan (nama, telepon, email opsional, alamat opsional) | ADM | M | Cari berdasarkan nama atau telepon; telepon dinormalkan ke format 62xxxxxxxxxx; duplikat telepon memberi PERINGATAN (tidak memblokir) |
| FR-CUS-02 | Satu pelanggan banyak kendaraan | ADM | M | Kendaraan baru dapat ditambahkan ke pelanggan yang ada |
| FR-CUS-03 | Data kendaraan: nomor polisi, merek, model, tahun, jenis, nomor rangka (opsional), kilometer terakhir | ADM | M | Nomor polisi dinormalkan (huruf besar, tanpa spasi) dan unik per cabang; kilometer terakhir terbarui saat check-in |
| FR-CUS-04 | Riwayat servis per kendaraan dan per pelanggan | ADM, MEK, OWN | M | Daftar WO beserta tanggal, keluhan, pekerjaan, sparepart |
| FR-CUS-05 | Pelanggan bertransaksi tidak dihapus, hanya dinonaktifkan | ADM | M | Upaya hapus ditolak dengan alasan |
| FR-CUS-06 | Mencatat persetujuan penggunaan data pribadi | ADM | S | `consent_at` dan `consent_channel` tersimpan |

### 1.3 Booking dan jadwal (BKG) – epik E3

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-BKG-01 **[v1.1]** | Halaman publik: form booking (nama, telepon, nomor polisi, jenis dan merek/model kendaraan, layanan, tanggal, slot, persetujuan privasi). Booking masuk berstatus Pending dan MENYIMPAN data kontak di kolom `contact_*` (belum membuat pelanggan/kendaraan) | PLG | M | Hanya slot berkapasitas tersedia dapat dipilih; `expires_at` diisi (booking.pending_expiry_minutes); halaman konfirmasi menampilkan nomor booking |
| FR-BKG-02 | Admin membuat booking atas nama pelanggan | ADM | M | Booking langsung Confirmed; pelanggan dan kendaraan terisi |
| FR-BKG-03 **[v1.1]** | Admin mengonfirmasi, menolak, mengubah jadwal, membatalkan booking | ADM | M | Perubahan sesuai mesin status; alasan wajib untuk pembatalan; saat Pending→Confirmed, sistem mencocokkan atau membuat pelanggan (telepon) dan kendaraan (nomor polisi) dan menampilkan kemungkinan duplikat untuk ditinjau admin |
| FR-BKG-04 | Menolak booking pada slot penuh | Sistem | M | Dua booking bersamaan pada slot terakhir: hanya satu berhasil (`KAPASITAS_PENUH`, advisory lock) |
| FR-BKG-05 | Pengaturan jam buka, hari libur, durasi layanan, kapasitas | OWN, ADM | M | Slot dihitung dari pengaturan; hari libur tidak menawarkan slot |
| FR-BKG-06 | Tampilan jadwal harian dan mingguan | ADM, OWN | M | Menampilkan booking, walk-in, sisa kapasitas |
| FR-BKG-07 | Penandaan No-show | ADM | M | Booking Confirmed lewat toleransi dapat ditandai No-show |
| FR-BKG-08 | Check-in booking menghasilkan penerimaan kendaraan | ADM | M | Data pelanggan dan kendaraan terbawa ke check-in |
| FR-BKG-09 | Riwayat perubahan booking | Sistem | S | `status_history` terisi otomatis |
| FR-BKG-10 **[v1.1]** | Perlindungan form publik | Sistem | M | CAPTCHA (interface `CaptchaVerifier`) + honeypot; pembatasan laju per IP dan per nomor telepon; maksimal 2 booking Pending aktif per nomor telepon; form TIDAK menampilkan data pelanggan/kendaraan yang sudah ada; percobaan ditolak tercatat di log |

### 1.4 Pelayanan servis (SVC) – epik E4 dan E5

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-SVC-01 **[v1.1]** | Check-in dari booking atau walk-in: keluhan, kilometer, kondisi saat diterima. Sistem membuat intake DAN WO berstatus Draft dalam satu transaksi | ADM | M | Walk-in tanpa booking dihitung ke kapasitas; kilometer terakhir kendaraan terbarui; nomor WO dari `fn_next_doc_no` |
| FR-SVC-02 | Lampiran foto pada check-in dan inspeksi | ADM, MEK | S | Foto tersimpan privat, terkait WO |
| FR-SVC-03 | Form inspeksi awal terstandar | MEK | M | Daftar periksa (dari templat pengaturan) + catatan temuan tersimpan per WO |
| FR-SVC-04 | Menyusun estimasi: item jasa dan sparepart, jumlah, harga snapshot, total | ADM, MEK | M | Harga disalin dari master saat item ditambahkan; total dihitung otomatis; hanya saat Draft |
| FR-SVC-05 | Mencatat persetujuan estimasi: setuju/tolak, oleh siapa, kapan, kanal | ADM | M | WO tidak bisa Approved tanpa catatan persetujuan (`PERSETUJUAN_WAJIB`) |
| FR-SVC-06 **[v1.1]** | Revisi estimasi untuk pekerjaan tambahan, berversi dan kumulatif | ADM | M | Versi baru (Draft) memuat semua item; versi lama `superseded` tetap terlihat; item tambahan baru dikerjakan setelah revisi disetujui; satu versi Approved aktif per WO |
| FR-SVC-07 **[v1.1]** | Saat estimasi disetujui, WO berpindah ke Approved dan item WO (`work_order_items`) dibuat dari item estimasi yang disetujui. WO Draft sudah ada sejak check-in | ADM | M | Item WO memuat snapshot harga jual dan HPP; terkait kendaraan, pelanggan, booking (bila ada) |
| FR-SVC-08 | Menugaskan satu atau lebih mekanik | ADM | M | Mekanik melihat daftar WO yang ditugaskan kepadanya |
| FR-SVC-09 | Mekanik memperbarui status dan catatan progres; menandai item pekerjaan selesai | MEK | M | Perubahan status sesuai mesin status; waktu mulai dan selesai tercatat |
| FR-SVC-10 **[v1.1]** | Reservasi stok saat WO Approved dibuat PARSIAL sebesar yang tersedia. Bila ada kekurangan, WO otomatis berpindah ke Waiting for Parts dan kekurangan muncul di daftar kekurangan (FR-INV-13) | Sistem | M | Admin melihat WO Waiting for Parts di dasbor; saat barang masuk dikonfirmasi, sistem mencoba melengkapi reservasi dan mengusulkan lanjut |
| FR-SVC-11 **[v1.1]** | Pemakaian sparepart: Mekanik mencatat permintaan pemakaian (`part_issues`, requested) → Petugas Gudang mengonfirmasi atau menolak (alasan) → konfirmasi membuat mutasi stok keluar terkait WO | MEK, GDG | M | Stok keluar hanya saat dikonfirmasi; reservasi terkait berkurang atau Consumed; tidak boleh mengambil stok yang direservasi WO lain |
| FR-SVC-12 | Quality control akhir dengan hasil dan catatan | ADM atau MEK penguji | M | WO tidak bisa Completed tanpa QC lulus (CHECK database) |
| FR-SVC-13 | Penyerahan kendaraan dicatat | ADM | M | Tanggal, penerima, kilometer keluar opsional; hanya bila invoice Paid (BR-14) |
| FR-SVC-14 | Pembatalan WO sebelum invoice terbit | ADM, OWN | M | Reservasi aktif dilepas (`released`); alasan wajib; pemakaian yang sudah dikonfirmasi tetap tercatat |
| FR-SVC-15 | Komplain/rework terkait WO sebelumnya | ADM | S | Komplain tertaut ke WO asal; penanganan lewat WO baru dengan `origin_wo_id` |

### 1.5 Stok sparepart (INV) – epik E6

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-INV-01 | Master sparepart: SKU, nama, kategori, merek, spesifikasi, satuan, harga beli, harga jual, lokasi, stok minimum | GDG | M | SKU unik per cabang; harga bilangan bulat rupiah |
| FR-INV-02 | Stok dihitung dari mutasi; tidak ada fungsi mengubah angka stok langsung | Sistem | M | Tidak ada kolom stok di tabel `spareparts`; saldo dari `v_stock_balance` |
| FR-INV-03 | Setiap mutasi punya jenis, jumlah, tanggal, pelaku, referensi | Sistem | M | Mutasi tanpa referensi ditolak kecuali stok awal |
| FR-INV-04 | Barang masuk dengan dokumen penerimaan dan supplier | GDG | M | Stok bertambah hanya setelah penerimaan dikonfirmasi; HPP rata-rata diperbarui |
| FR-INV-05 **[v1.1]** | Reservasi otomatis saat WO Approved sebesar min(kebutuhan, tersedia) | Sistem | M | Tersedia = fisik − reservasi aktif; tidak bisa melebihi tersedia (`RESERVASI_MELEBIHI_STOK`) |
| FR-INV-06 | Pelepasan reservasi saat WO dibatalkan atau item dihapus | Sistem | M | Stok tersedia bertambah kembali |
| FR-INV-07 | Peringatan stok minimum | Sistem | M | Daftar dan penanda dari `v_stock_balance.below_min` |
| FR-INV-08 | Retur dan penyesuaian stok dengan alasan dan otorisasi | GDG, OWN | M | Penyesuaian di atas ambang butuh persetujuan Owner (approval_requests) |
| FR-INV-09 | Stock opname: hitung fisik, bandingkan, hasilkan penyesuaian | GDG | M | Posting oleh Owner membuat mutasi `adjustment` dengan referensi opname |
| FR-INV-10 | Kartu stok per sparepart | GDG, OWN | M | Filter periode |
| FR-INV-11 | Impor stok awal dan master dari CSV/Excel | GDG | M | Validasi penuh; galat per baris; TIDAK ada impor sebagian diam-diam (semua atau tidak sama sekali) |
| FR-INV-12 | Data supplier sederhana | GDG | S | Terhubung ke penerimaan |
| FR-INV-13 **[v1.1]** | Daftar kekurangan sparepart (WO yang kebutuhan sparepartnya belum terpenuhi) | GDG, ADM | M | Dari view `v_stock_shortage`: WO, SKU, kebutuhan, reservasi, sudah dikeluarkan, kekurangan |

### 1.6 Invoice dan pembayaran (PAY) – epik E7

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-PAY-01 | Invoice dari WO Completed | KSR | M | Item dan harga dari item WO (snapshot); satu WO satu invoice aktif |
| FR-PAY-02 | Invoice memuat jasa, sparepart, diskon, pajak (D-10), total | KSR | M | total = subtotal − diskon + pajak; dapat dicetak/diunduh PDF |
| FR-PAY-03 | Invoice terbit tidak dapat diedit; koreksi dengan pembatalan lalu terbit ulang | KSR, OWN | M | Tidak ada tombol ubah; pembatalan butuh alasan dan persetujuan Owner; `INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH` |
| FR-PAY-04 | Catat pembayaran: metode, jumlah, tanggal, referensi, pencatat | KSR | M | Pembayaran sebagian didukung; tidak boleh melebihi sisa tagihan; Idempotency-Key mencegah catatan ganda |
| FR-PAY-05 | Status invoice otomatis | Sistem | M | Diturunkan trigger dari pembayaran tercatat (Issued, Partially Paid, Paid) |
| FR-PAY-06 | Bukti pembayaran cetak/unduh | KSR | M | Memuat nomor invoice, jumlah, metode, tanggal |
| FR-PAY-07 | Void pembayaran dengan alasan | KSR, OWN | M | Lewat approval_requests; invoice dihitung ulang; tercatat di audit log |
| FR-PAY-08 | Rekap pembayaran harian per metode | KSR, OWN | S | Dari `v_daily_cash` |

### 1.7 Dasbor dan laporan (RPT) – epik E8

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-RPT-01 | Dasbor operasional: booking hari ini, kendaraan dikerjakan, WO belum selesai, WO menunggu sparepart | OWN, ADM | M | Angka sesuai data saat dilihat; widget menurut peran |
| FR-RPT-02 | Peringatan stok minimum di dasbor | OWN, GDG | M | Sesuai FR-INV-07 |
| FR-RPT-03 | Laporan pendapatan per periode: pembayaran terkonfirmasi (pendapatan) dibedakan dari piutang | OWN | M | Definisi hitung tertulis di laporan; invoice belum dibayar bukan pendapatan |
| FR-RPT-04 | Laporan pemakaian sparepart dan stok | OWN, GDG | S | Ekspor CSV |
| FR-RPT-05 | Laporan servis: jumlah WO, rata-rata waktu pengerjaan | OWN | S | Dari `status_history` |

### 1.8 Pengaturan dan informasi publik (SET) – epik E1

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-SET-01 | Katalog layanan: nama, deskripsi, durasi, harga standar, aktif | OWN, ADM | M | Perubahan harga tidak mengubah WO yang sudah ada |
| FR-SET-02 | Data bengkel: nama, alamat, kontak, jam buka, zona waktu | OWN | M | Dipakai di halaman publik, invoice, jadwal |
| FR-SET-03 | Halaman publik: layanan, jam buka, lokasi, kontak, tautan WhatsApp | PLG | M | Dapat diakses tanpa login |
| FR-SET-04 | Penomoran dokumen otomatis (booking, WO, invoice, penerimaan, opname) | Sistem | M | Unik dan berurutan per jenis, cabang, tahun |

### 1.9 Persetujuan internal Owner (APR) – epik E0 (kerangka) dan dipakai E6/E7

| ID | Kebutuhan | Peran | Prio | Kriteria penerimaan |
| --- | --- | --- | --- | --- |
| FR-APR-01 **[v1.1]** | Antrean persetujuan Owner untuk: penyesuaian stok di atas ambang, posting opname, pembatalan invoice, void pembayaran, perubahan harga oleh non-Owner, diskon di atas ambang | OWN | M | Daftar Pending berfilter jenis; tiap baris menampilkan pengaju, alasan, nilai usulan |
| FR-APR-02 **[v1.1]** | Keputusan Owner menerapkan aksi dalam satu transaksi; ditolak = aksi tidak diterapkan | OWN | M | Status permintaan, pemutus, waktu, catatan tersimpan; semuanya di audit log |

## 2. Aturan bisnis

| ID | Aturan | Ditegakkan oleh |
| --- | --- | --- |
| BR-01 | Pekerjaan yang butuh persetujuan pelanggan tidak boleh dikerjakan sebelum persetujuan tercatat | DB: `fn_wo_require_approval`, `fn_estimate_require_approval` |
| BR-02 | Pekerjaan atau biaya di luar estimasi memerlukan revisi estimasi dan persetujuan baru | DB + aplikasi |
| BR-03 | Booking tidak boleh melebihi kapasitas slot | DB: `fn_check_capacity` |
| BR-04 | Booking Confirmed harus punya identitas pelanggan dan kendaraan | DB: CHECK |
| BR-05 | Pemakaian sparepart terkait WO dan mengurangi stok | Aplikasi + DB |
| BR-06 | Stok yang direservasi tidak tersedia untuk WO lain | DB: `fn_reservation_guard` + aplikasi |
| BR-07 | Setiap mutasi stok punya referensi; penyesuaian butuh alasan dan otorisasi | DB: CHECK; aplikasi |
| BR-08 | WO tidak ditutup sebelum QC lulus dan semua item pekerjaan tercatat | DB: CHECK qc; aplikasi (item selesai) |
| BR-09 | Harga jasa dan sparepart disalin ke WO dan invoice saat dibuat | Aplikasi |
| BR-10 | Invoice terbit tidak diedit | DB: `fn_invoice_lock` |
| BR-11 | Status Paid hanya dari pencatatan kasir (MVP) | DB: `fn_invoice_recalc` dari payments |
| BR-12 | Pendapatan dari pembayaran terkonfirmasi; invoice belum dibayar = piutang | Laporan |
| BR-13 | Pelanggan/kendaraan bertransaksi tidak dihapus | DB: `fn_block_delete` |
| BR-14 | Kendaraan diserahkan hanya setelah QC dan invoice Paid (D-13) | Aplikasi |
| BR-15 | Perpindahan status hanya sesuai mesin status | DB: `fn_status_guard` |

## 3. Nonfungsional

Angka adalah usulan awal; konfirmasi setelah data volume bengkel diketahui.

| ID | Kebutuhan | Cara uji |
| --- | --- | --- |
| NFR-01 | Minimal 20 pengguna internal aktif dan 100 booking per hari | Uji beban dasar |
| NFR-02 | 95% permintaan halaman utama dan pencarian di bawah 2 detik pada beban NFR-01 | Uji performa |
| NFR-03 | Ketersediaan 99% pada jam operasional | Pemantauan |
| NFR-04 | Backup basis data otomatis harian, di lokasi terpisah, retensi 30 hari; lampiran ikut dicadangkan | Periksa jadwal |
| NFR-05 | Uji restore sebelum go-live dan berkala; RPO 24 jam, RTO 4 jam (usulan) | Latihan pemulihan |
| NFR-06 | HTTPS, kata sandi ter-hash, proteksi injeksi/XSS/CSRF, pembatasan login | Uji keamanan |
| NFR-07 | Akses dibatasi per peran di SISI SERVER | Uji otorisasi |
| NFR-08 | Perubahan stok, harga, pembayaran, akun tercatat dan tidak dapat diubah dari aplikasi | Uji audit |
| NFR-09 | Transaksi stok dan pembayaran atomik; tidak ada stok negatif | Uji konkurensi |
| NFR-10 | Mekanik mengubah status WO maksimal 3 ketukan di smartphone | Uji pengguna |
| NFR-11 | Responsif 360 px sampai desktop | Uji perangkat |
| NFR-12 | Bahasa Indonesia; rupiah tanpa desimal; zona Asia/Jakarta | Uji format |
| NFR-13 | Mengikuti UU No. 27 Tahun 2022 (persetujuan, akses peran, masa simpan) | Tinjauan |
| NFR-14 | Kode di Git; migrasi berversi; staging terpisah dari produksi | Tinjauan teknis |
| NFR-15 | Dua versi terbaru Chrome, Edge, Safari, Firefox | Uji peramban |
| NFR-16 | `branch_id` pada tabel transaksi dan master sejak MVP | Tinjauan skema (sudah di DDL) |

## 4. User story ringkas

US-01 Pelanggan memilih slot lewat web. US-02 Admin melihat sisa kapasitas per hari. US-03 Admin mencatat persetujuan estimasi. US-04 Mekanik melihat WO dan mengubah status dari ponsel. US-05 Gudang melihat stok tersedia dan reservasi. US-06 Kasir membuat invoice dari WO tanpa mengetik ulang. US-07 Owner melihat pendapatan, piutang, stok menipis. US-08 Owner menelusuri siapa mengubah stok atau harga.
