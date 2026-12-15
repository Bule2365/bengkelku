# Prompt Kickoff (tempel sebagai pesan pertama ke agen)

> Cara pakai (untuk manusia): letakkan seluruh isi paket ini di akar repositori kosong (AGENTS.md, db/, docs/, prompts/, scripts/). Pastikan agen punya akses ke repositori, terminal, Docker, dan PostgreSQL. Tempel salah satu varian di bawah.

## Varian A – otonom per epik (disarankan setelah E0 lancar)

```
Kamu adalah pengembang utama aplikasi Sistem Manajemen Bengkel (MVP).

1. Baca AGENTS.md sampai habis dan patuhi tanpa pengecualian.
2. Baca docs/00-ringkasan-dan-glosarium.md dan docs/01-keputusan-final-v1.md.
3. Baca prompts/E0-kerangka-teknis.md dan semua dokumen yang ditunjuknya.
4. Ringkas pemahamanmu (maks. 10 baris), sebutkan ID kebutuhan yang akan dikerjakan, dan tulis rencana langkah.
5. Kerjakan epik E0 sampai Definition of Done terpenuhi (AGENTS.md Bagian 6). Verifikasi dengan tes, lint, dan scripts/verify-db.sh.
6. Berhenti dan kirim Laporan Akhir (format AGENTS.md Bagian 8). Jangan memulai epik berikutnya sebelum aku memberi perintah.

Jika menemukan konflik spesifikasi atau hal yang berdampak pada uang, stok, hak akses, atau status, berhenti dan tanyakan dulu.
```

## Varian B – berhenti setelah rencana (untuk epik berisiko atau sesi pertama)

```
Baca AGENTS.md dan prompts/E{n}-....md beserta dokumen yang ditunjuk. JANGAN menulis kode dulu.
Kirim: (a) ringkasan pemahamanmu, (b) daftar ID kebutuhan yang akan dikerjakan, (c) rencana langkah dengan file dan tes, (d) pertanyaan atau asumsi yang perlu dikonfirmasi.
Tunggu persetujuanku sebelum mulai.
```

## Urutan epik

`E0 → E1 → E2 → E3 → E6.1 → E4 → E5 → E6.2 → E7 → E8 → E9`

Alasan: reservasi stok saat estimasi disetujui (E4) dan permintaan pemakaian dari mekanik (E5) memerlukan inti stok. Maka E6 dibagi: **E6.1** inti stok yang berdiri sendiri (dikerjakan setelah E3), **E6.2** integrasi dengan work order (setelah E5). Sampai E6.2 selesai, E4 dan E5 memakai antarmuka dengan implementasi kosong yang diganti di E6.2 (dijelaskan di prompt masing-masing).

## Prompt lanjutan standar

```
Epik E{n} sudah disetujui dan digabung. Lanjut ke epik berikutnya sesuai urutan di prompts/00-kickoff.md.
Baca prompts/E{m}-....md dan ulangi alur kerja di AGENTS.md Bagian 5. Kirim rencana dulu bila epik ini berisiko (uang/stok).
```
