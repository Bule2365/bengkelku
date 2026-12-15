# Prompt Perbaikan Cacat

> Cara pakai: isi bagian dalam kurung, tempel ke agen. Dipakai untuk cacat dari UAT, tinjauan, atau penggunaan nyata.

```
Perbaiki cacat berikut pada proyek Sistem Manajemen Bengkel. Ikuti AGENTS.md.

ID cacat: {BUG-xxx}
Tingkat: {Kritis / Tinggi / Sedang / Rendah}
Ditemukan di: {UAT-nn / tinjauan / produksi}
Layar atau fungsi: {mis. SVC-06, Action RecordCustomerDecision}
Peran pengguna: {mis. ADM}
Langkah mereproduksi:
1. ...
2. ...
Hasil sebenarnya: {...}
Hasil yang diharapkan (dan ID kebutuhan/aturan terkait): {mis. FR-SVC-05, BR-01}
Bukti: {tangkapan layar / log / data}

Langkah kerja:
1. Reproduksi dulu dengan TES YANG GAGAL (Pest) yang menangkap cacat ini. Jangan memperbaiki sebelum tes gagal ada.
2. Cari akar masalah, bukan gejala. Jelaskan akar masalahnya dalam 2–4 kalimat. Periksa apakah cacat sejenis ada di tempat lain (cari pola yang sama) dan laporkan.
3. Perbaiki dengan perubahan sekecil mungkin. Jangan mengubah db/*.sql; bila perbaikan memerlukan perubahan skema, berhenti dan tanyakan (sertakan opsi migrasi baru).
4. Pastikan tes baru lulus, seluruh tes lain dan scripts/verify-db.sh tetap hijau.
5. Bila cacat menyangkut uang, stok, atau hak akses, tambahkan juga tes regresi di tingkat database/otorisasi.
6. Perbarui docs/DECISIONS-LOG.md bila ada keputusan, dan catat di laporan.

Laporan: akar masalah, perubahan (file), tes yang ditambahkan, hasil verifikasi, risiko sisa, apakah perlu migrasi data untuk data yang sudah rusak (jelaskan, jangan jalankan di produksi).
```
