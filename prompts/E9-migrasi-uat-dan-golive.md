# Prompt Epik E9 – Migrasi Data, UAT, Pelatihan, dan Go-Live

> Sebagian pekerjaan dilakukan MANUSIA di bengkel (opname fisik, UAT, pelatihan). Tugasmu: menyiapkan alat, skrip, panduan, dan memverifikasi sisi teknis. Jangan menjalankan apa pun terhadap database produksi tanpa perintah eksplisit.

## Peran dan tujuan
Membuat sistem siap dipakai nyata: data awal bersih, cadangan dan pemulihan teruji, UAT lengkap, pengguna terlatih, rencana go-live dan mundur.

## Baca dulu
`AGENTS.md`; `docs/07-skenario-uji.md` (seluruhnya); `docs/08-arsitektur-dan-konvensi.md` Bagian 5 dan 6; `docs/02-kebutuhan.md` (NFR); `docs/04-model-data-dan-algoritma.md` A13, A16.

## Prasyarat
E0..E8 selesai dan tes hijau.

## Lingkup
Migrasi data awal, UAT, NFR-01..05, 14, 15, keamanan, pelatihan, go-live.

## Rincian pekerjaan
1. **Alat migrasi**: pastikan impor pelanggan/kendaraan (E2), master sparepart dan stok awal (E6.1) siap; sediakan templat CSV berisi contoh dan panduan kolom; buat laporan rekonsiliasi (jumlah baris, SKU tanpa harga, duplikat, nilai stok total). Uji di staging dengan data tiruan, lalu data nyata yang telah dibersihkan.
2. **Stok awal**: panduan opname fisik sebelum go-live (siapa, kapan, bagaimana); impor sebagai mutasi `opening`; verifikasi nilai stok dengan perhitungan manual sampel.
3. **Cadangan dan pemulihan** (NFR-04, 05): `scripts/backup.sh` (dump terenkripsi harian + salinan di luar server + retensi 30 hari, lampiran ikut), `scripts/restore.sh`, runbook `docs/runbook-pemulihan.md`; LAKUKAN latihan restore di staging dan catat waktu serta hasilnya.
4. **Kinerja** (NFR-01, 02): skrip uji beban dasar (mis. k6 atau skrip artisan) pada data uji besar; laporan waktu respons 95 persentil untuk halaman utama dan pencarian.
5. **Keamanan** (NFR-06): jalankan daftar periksa `docs/08` Bagian 6 satu per satu dan tulis hasilnya di `docs/hasil-pemeriksaan-keamanan.md`; perbaiki temuan; pindai dependensi yang rentan.
6. **UAT**: siapkan lembar UAT (UAT-01..26) berisi langkah, data uji, hasil yang diharapkan, kolom lulus/gagal, catatan; skrip `seed:uat` yang mengisi data demo non-produksi. Bantu mereproduksi dan memperbaiki cacat yang ditemukan pengguna (gunakan `prompts/fix-bug.md`).
7. **Pelatihan**: panduan pengguna singkat per peran (`docs/panduan/{admin,mekanik,gudang,kasir,owner}.md`) berisi alur harian, tangkapan layar bila memungkinkan, dan pertanyaan umum; satu halaman "kartu cepat" untuk mekanik.
8. **Go-live**: daftar periksa pra-go-live (konfigurasi produksi, HTTPS, akun DB runtime tanpa DDL, backup berjalan, pemantauan dan peringatan, Owner dibuat lewat `bengkel:create-owner`, data awal terimpor, penjadwal berjalan), rencana jalan paralel dengan pencatatan lama, kriteria Go/No-Go, dan rencana mundur. Simpan di `docs/golive.md`.

## Tes wajib
Semua UAT Must lulus oleh pengguna; seluruh Pest dan verify-db hijau di CI; restore berhasil dari cadangan nyata; uji beban memenuhi NFR-02 pada beban NFR-01; tidak ada cacat kritis/tinggi terbuka.

## Kriteria selesai khusus
Berita acara UAT ditandatangani pemilik dan perwakilan pengguna; latihan restore tercatat; go-live checklist lengkap; Go/No-Go dapat diputuskan.

## Laporan akhir
Format `AGENTS.md` Bagian 8, ditambah ringkasan hasil UAT, hasil uji beban, hasil restore, dan daftar risiko yang tersisa.
