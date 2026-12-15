# Prompt Epik E2 – Pelanggan dan Kendaraan

## Peran dan tujuan
Data induk pelanggan dan kendaraan, pencarian cepat, riwayat servis, dan impor data awal.

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` Bagian 1.2; `docs/04-model-data-dan-algoritma.md` Bagian 1 dan A16; `docs/05-layar-ui.md` (CUS-01..03, VEH-01, SET-07); `docs/03-rbac-dan-status.md` (customer, vehicle).

## Prasyarat
E0, E1 selesai.

## Lingkup
Kebutuhan (ID eksplisit): FR-CUS-01, FR-CUS-02, FR-CUS-03, FR-CUS-04, FR-CUS-05, FR-CUS-06. Layar: CUS-01, CUS-02, CUS-03, VEH-01, SET-07. Tambahan S: aksi pindah pemilik kendaraan (mengisi `vehicle_ownership_history`).

## Di luar lingkup
Portal pelanggan, hapus/anonimkan data pelanggan (catat sebagai fase berikutnya), riwayat servis lengkap (datanya muncul setelah E4–E5; siapkan Query dan uji dengan data fixture).

## Rincian pekerjaan
1. **Normalisasi**: `Phone` (0812…, +62812…, 62812… → `62812…`; tolak format tidak valid) dan `PlateNumber` (huruf besar, tanpa spasi/tanda). Dipakai di form, impor, pencarian.
2. **Pelanggan**: buat/ubah/cari (nama atau telepon; pencarian toleran huruf besar-kecil dan sebagian nama). Telepon duplikat memberi PERINGATAN dengan tautan ke pelanggan yang ada, bukan blokir. Catatan persetujuan data pribadi (`consent_at`, `consent_channel`). Nonaktifkan (tidak hapus).
3. **Kendaraan**: tambah ke pelanggan, ubah, nonaktifkan. Nomor polisi unik per cabang (galat ramah saat 23505). Jenis kendaraan sesuai D-01 (mobil/motor/lainnya).
4. **Pindah pemilik** (S): aksi eksplisit; menutup baris riwayat lama dan membuat baru; kendaraan.customer_id berubah; tercatat di audit.
5. **Riwayat servis** (`GetVehicleHistory`): Query atas `work_orders` per kendaraan/pelanggan (WO, tanggal, keluhan, pekerjaan, sparepart). Karena data baru ada setelah E4, uji dengan fixture.
6. **Visibilitas Mekanik** (`assigned_wo_name_vehicle_only`): sediakan `CustomerVisibility` yang mengembalikan DTO terbatas (nama + kendaraan, tanpa telepon/alamat) untuk Mekanik; uji dengan fixture WO ditugaskan.
7. **Impor** (SET-07, `POST /imports/customers`, A16): CSV/Excel pelanggan + kendaraan; validasi SEMUA baris dulu; galat → daftar (baris, kolom, pesan) dan tidak ada yang tertulis; tanpa galat → tulis semua dalam satu transaksi; deteksi duplikat telepon/nomor polisi (laporkan, jangan menimpa); Idempotency-Key + hash berkas mencegah impor ganda.

## Aturan bisnis kritis
BR-13 (tidak hapus pelanggan/kendaraan bertransaksi), nomor polisi unik, telepon ternormalisasi, data pribadi hanya sesuai peran.

## Tes wajib
Normalisasi (banyak variasi), duplikat telepon = peringatan, nomor polisi duplikat ditolak, hapus ditolak, nonaktif tidak muncul di pencarian default, impor all-or-nothing (satu baris salah → tidak ada yang masuk), impor ulang berkas sama tidak menggandakan, otorisasi per peran, visibilitas Mekanik terbatas, riwayat pindah pemilik.

## Kriteria selesai khusus
Admin dapat mencari pelanggan dalam hitungan detik, menambah kendaraan, dan mengimpor daftar pelanggan lama dengan laporan galat yang jelas.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
