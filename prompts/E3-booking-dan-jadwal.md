# Prompt Epik E3 – Booking dan Jadwal

## Peran dan tujuan
Halaman publik untuk memilih slot dan mengajukan booking, serta jadwal dan pengelolaan booking oleh Admin. Fokus: kapasitas yang tidak bisa dilanggar dan perlindungan form publik.

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` Bagian 1.3 dan 1.8 (FR-SET-03); `docs/04-model-data-dan-algoritma.md` A1, A2, A3, A15; `docs/03-rbac-dan-status.md` Bagian 6.1 (status booking); `docs/05-layar-ui.md` (PUB-01..03, BKG-01..03, wireframe PUB-02); `docs/07-skenario-uji.md` (UAT-01..03, 19, 20, 24); `db/01_schema.sql` bagian bookings dan `fn_check_capacity`, `fn_slot_load`.

## Prasyarat
E0, E1, E2 selesai.

## Lingkup
Kebutuhan (ID eksplisit): FR-BKG-01, FR-BKG-02, FR-BKG-03, FR-BKG-04, FR-BKG-05 (pemakaian; pengaturannya dari E1), FR-BKG-06, FR-BKG-07, FR-BKG-09, FR-BKG-10, FR-SET-03. Layar: PUB-01, PUB-02, PUB-03, BKG-01, BKG-02, BKG-03.

## Di luar lingkup
Check-in (E4). Notifikasi otomatis (tidak ada di MVP; sediakan tombol tautan `wa.me` berisi teks siap kirim di BKG-03). OTP nomor HP.

## Rincian pekerjaan
1. **Daftar slot publik** (A1): `GET /public/slots?date=&service_ids=`. Hormati `hours.weekly`, `business_calendar`, `capacity.slot_minutes`, `capacity.max_per_slot`; sembunyikan slot lampau; tampilkan hanya tersedia/penuh (tanpa jumlah booking). Respons ringan dan boleh di-cache sangat singkat.
2. **Ajukan booking publik** (A2): `POST /public/bookings`, kerangka `CaptchaVerifier` (interface + implementasi Cloudflare Turnstile + implementasi lokal untuk dev/tes), honeypot, pembatasan laju per IP dan per telepon, `Idempotency-Key`, batas `booking.max_pending_per_phone`. Booking Pending menyimpan `contact_*` dan TIDAK membuat pelanggan/kendaraan. Respons tidak membocorkan data lain. Halaman PUB-03 menampilkan nomor booking.
3. **Halaman publik** (PUB-01): layanan aktif, jam buka, lokasi, kontak, tautan WhatsApp (`public.whatsapp_number`). Tanpa login.
4. **Admin**: BKG-02 daftar booking (filter status, penanda kedaluwarsa); BKG-03 detail/form: buat atas nama pelanggan (langsung Confirmed; FR-BKG-02), ubah jadwal (Rescheduled → Confirmed), batal/tolak (alasan wajib), no-show (aktif setelah toleransi), riwayat status (`status_history`).
5. **Konfirmasi Pending** (A3): dialog pencocokan pelanggan (telepon) dan kendaraan (nomor polisi) dengan opsi pakai yang ada/buat baru; peringatan bila nomor polisi milik pelanggan lain; jangan memindahkan pemilik otomatis.
6. **Jadwal** (BKG-01): tampilan harian dan mingguan; booking + walk-in (walk-in dari E4; siapkan query), sisa kapasitas per slot, penanda Pending.
7. **Penjadwal** (A15): job tiap 5 menit membatalkan Pending kedaluwarsa (`SYS`, alasan "Kedaluwarsa tanpa konfirmasi"). Daftarkan di scheduler; dokumentasikan cron/worker di `DEV.md`.
8. Tabel `idempotency_keys` (migrasi tambahan) bila belum ada dari E2.

## Aturan bisnis kritis
BR-03 kapasitas (database + advisory lock), BR-04 identitas saat Confirmed, BR-15 mesin status, FR-BKG-10 perlindungan publik. Slot hari libur tidak ditawarkan. Booking dari slot yang sudah lewat ditolak.

## Tes wajib
- Pembangkitan slot (hari kerja, libur, jam khusus, hari ini, `max_per_slot = 0`).
- **Konkurensi**: dua proses paralel memesan slot terakhir → satu berhasil, satu `KAPASITAS_PENUH`.
- Pending tidak membuat pelanggan/kendaraan; konfirmasi membuatnya dan mendeteksi duplikat.
- Kedaluwarsa otomatis (majukan waktu); slot dilepas; no-show hanya setelah toleransi.
- Transisi tidak sah ditolak (mis. Pending → Checked-in); alasan wajib saat batal.
- Perlindungan publik: batas laju, CAPTCHA gagal, honeypot terisi, batas Pending per telepon, respons identik untuk telepon yang sudah/belum terdaftar.
- Otorisasi per peran; endpoint publik tidak memuat data internal.

## Kriteria selesai khusus
UAT-01, 02, 03, 19, 20, 24 lulus. Pelanggan dapat memesan lewat ponsel; Admin melihat jadwal dan sisa kapasitas, mengonfirmasi dengan pencocokan data.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
