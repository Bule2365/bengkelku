# Prompt Epik E1 – Pengaturan Bengkel dan Katalog Layanan

## Peran dan tujuan
Membangun layar pengaturan yang menggerakkan perilaku sistem (jam buka, kapasitas, ambang, templat inspeksi) dan katalog layanan. Tanpa ini, E3 tidak dapat menghitung slot.

## Baca dulu
`AGENTS.md`; `docs/01-keputusan-final-v1.md`; `docs/04-model-data-dan-algoritma.md` Bagian 5, A1 (langkah jam buka), A17; `docs/05-layar-ui.md` (SET-01..04, SET-06); `docs/02-kebutuhan.md` Bagian 1.8 dan FR-BKG-05.

## Prasyarat
E0 selesai (DbContext, otorisasi, registri penerap persetujuan, layout).

## Lingkup
Kebutuhan: FR-SET-01, FR-SET-02, FR-BKG-05, N-01..N-03, N-09, N-10. Layar: SET-01, SET-02, SET-03, SET-04, SET-06.

## Di luar lingkup
Halaman publik (E3). Impor data (E2/E9).

## Rincian pekerjaan
1. **Migrasi tambahan** (jangan mengubah `db/02_seed.sql`): tambahkan kunci `workshop_settings` untuk semua cabang dengan `ON CONFLICT DO NOTHING`: `hours.weekly`, `inspection.template`, `public.whatsapp_number`, `booking.max_pending_per_phone` (nilai di `docs/04` Bagian 5). Catat di `db/CHANGELOG.md` dan jalankan `verify-db.sh`.
2. **Pengaturan** (Owner; Admin lihat sesuai izin): data bengkel (SET-01, tabel `branches`), jam buka mingguan + hari libur/jam khusus lewat `business_calendar` (SET-02), kapasitas dan durasi slot, kedaluwarsa Pending, toleransi no-show (SET-03), templat inspeksi dan ambang persetujuan (SET-06). Validasi: jam tutup > jam buka; angka non-negatif; ambang bilangan bulat.
3. **Katalog layanan** (SET-04): CRUD `services` (kode unik per cabang, nama, deskripsi, durasi > 0, harga ≥ 0, aktif/nonaktif). Admin boleh mengubah deskripsi/durasi; **perubahan harga oleh non-Owner membuat `approval_requests (price_change)`** dan baru berlaku setelah Owner setuju. Daftarkan penerap `price_change` di registri E0. Tidak ada hapus (nonaktifkan).
4. **Pembaca pengaturan bertipe**: kelas `Settings` dengan metode bertipe (`capacityMaxPerSlot()`, `weeklyHours()`, dst.), cache per permintaan, nilai bawaan aman bila kunci hilang.
5. Semua perubahan lewat `DbContext` (audit otomatis oleh trigger untuk `services` dan `workshop_settings`).

## Aturan bisnis kritis
- Perubahan harga katalog tidak mengubah WO/estimasi/invoice yang sudah ada (BR-09; diuji di epik terkait, siapkan fondasinya).
- Admin tidak dapat mengubah harga langsung (restriction `price_change_needs_owner`).
- Pengaturan hanya dapat diubah Owner (Admin hanya lihat).

## Tes wajib
- Migrasi tambahan idempoten; `verify-db.sh` tetap lulus semua.
- Validasi jam buka dan hari libur (termasuk hari khusus buka).
- Otorisasi SET-xx per peran.
- Harga oleh Admin → permintaan persetujuan; setelah Owner setuju harga berubah dan tercatat di audit log; ditolak → harga tidak berubah.
- Nilai pengaturan dibaca benar dan dipakai fungsi `Settings`.

## Kriteria selesai khusus
Owner dapat mengatur jam buka, hari libur, kapasitas, katalog layanan, ambang, templat inspeksi, dan semuanya terbaca oleh kode lewat `Settings`.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
