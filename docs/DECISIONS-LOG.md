# Catatan Keputusan (DECISIONS-LOG)

## E0 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-12 | Arsitektur | Modular monolith, satu basis data PostgreSQL 16 | Transaksi lintas modul harus atomik (ADR-01) |
| 2026-12-12 | Stack | Laravel 11 + Livewire 3 + Tailwind + Pest | Cepat untuk aplikasi formulir dan tabel (ADR-03) |
| 2026-12-12 | Migrasi baseline | Satu migrasi menjalankan db/01_schema.sql + db/02_seed.sql via DB::unprepared() | File SQL memiliki BEGIN/COMMIT sendiri, perlu $withinTransaction = false |
| 2026-12-12 | Gate | Gate::before diarahkan ke Authorizer | Membuat @can('kode.izin') bekerja di Blade dan Livewire |
| 2026-12-12 | Autentikasi | Login custom dengan tabel users skema, password_hash | Tidak membuat tabel users bawaan framework (docs/08 poin 5) |
| 2026-12-12 | Locale/Zona | Bahasa Indonesia, Asia/Jakarta | Kebutuhan pengguna lokal (docs/04) |

## E1 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-15 | Migrasi pengaturan | Migrasi baru (tidak mengedit db/02_seed.sql) untuk kunci workshop_settings E1 | Baseline SQL dan seed tidak boleh diubah (AGENTS.md aturan emas 1) |
| 2026-12-15 | Settings class | Kelas Settings di app/Support dengan cache per request (tag 'settings') dan default aman bila kunci hilang | Memuatnya ulang per request boros; default mencegah error saat kunci belum diisi owner |
| 2026-12-15 | Perubahan harga katalog | ADM mengajukan approval_requests (price_change); Owner menyetujui lewat ApprovalApplierRegistry; harga baru diterapkan setelah disetujui | BR-09: harga katalog tidak mengubah WO/estimasi/invoice lama; restriction price_change_needs_owner di B4 |
| 2026-12-15 | Logika di Controller | Logika CRUD diletakkan di Controller via DbContext (mengikuti pola E0) | Konsisten dengan kode E0 yang ada; belum ada direktori Actions dalam implementasi E0 |
| 2026-12-15 | Non-aktifkan layanan | Pakai is_active = false (tidak ada DELETE) | AGENTS.md aturan emas 9: tidak ada DELETE pada data bertransaksi |

## E2 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-15 | Modul Customer | app/Modules/Customer/{Models,DTO} untuk customer, vehicle, vehicle_ownership_history | Konsisten struktur modul dari E0/E1 (Identity, Settings) |
| 2026-12-15 | Non-aktifkan pelanggan/kendaraan | is_active = false (tidak ada DELETE) | AGENTS.md aturan emas 9; BR-13 pelanggan/kendaraan bertransaksi tidak dihapus |
| 2026-12-15 | Duplikat telepon | Peringatan, tidak blokir impor/pembuatan | FR-CUS-01: duplikat telepon memberi PERINGATAN bukan blokir |
| 2026-12-15 | Impor CSV | All-or-nothing: validasi semua baris dulu, baru tulis dalam satu transaksi | FR-CUS import SET-07 / A16: tidak ada impor sebagian diam-diam |
| 2026-12-15 | Logika di Controller | Logika CRUD di Controller via DbContext (pola E0/E1) | Konsisten; belum ada direktori Actions |
| 2026-12-15 | Impor tanpa library Excel | PHP fgetcsv native untuk CSV; Excel ditunda | Tidak menambah ketergantungan besar (AGENTS.md aturan emas 11) |

## E3 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-15 | Captcha | Interface CaptchaVerifier + implementasi LocalCaptchaVerifier (terima semua token non-kosong) | Interface memunggikan ganti penyedia (Cloudflare Turnstile) di fase berikutnya (N-06); lokal untuk dev/tes |
| 2026-12-15 | Rate limiting | Laravel RateLimiter per IP dan per nomor telepon (normalisasi) | FR-BKG-10 perlindungan form publik; mencegah spam booking |
| 2026-12-15 | Honeypot | Field `website_url` dan `confirm_email` yang harus kosong | Deteksi bot sederhana tanpa CAPTCHA yang kompleks |
| 2026-12-15 | Idempotency | Tabel idempotency_keys untuk endpoint public.bookings.store | Mencegah booking ganda saat kirim ulang form (A2) |
| 2026-12-15 | Scheduler | Artisan command bengkel:expire-pending-bookings, dijadwalkan setiap 5 menit di bootstrap/app.php | A15 penjadwal membatalkan Pending kedaluwarsa (SYS) |
| 2026-12-15 | Public booking | Tidak membuat pelanggan/kendaraan saat Pending; hanya contact_* | FR-BKG-01: data kontak disimpan di kolom contact_*, pembuatan pelanggan saat konfirmasi (A3) |
| 2026-12-15 | Logika di Controller | Logika booking di Controller via DbContext (pola E0/E1/E2) | Konsisten; belum ada direktori Actions |
| 2026-12-15 | Cabang hardcoded | branch_id = 000...0001 untuk publik dan admin MVP | Satu cabang pada MVP (docs/04) |

## E6.1 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-17 | Model Inventory | Mengikuti pola model E0-E2 (UUID PK, timestamps=false, boot Str::uuid()) | Konsisten dengan kode E0-E3 yang ada |
| 2026-12-17 | Logika di Controller | Logika CRUD di Controller via DbContext (pola E0-E1-E2-E3) | Konsisten; belum ada direktori Actions |
| 2026-12-17 | HPP moving average | Cast float untuk perhitungan, ceil() pembulatan ke atas, simpan sebagai int | Uang harus integer rupiah (aturan emas 10); HPP dibulatkan setengah ke atas (D-09) |
| 2026-12-17 | StockService | Disediakan sebagai kelas inti untuk E6.2, belum menggantikan NullStockReservationService | E6.1 adalah inti stok standalone; integrasi WO dilakukan di E6.2 |
| 2026-12-17 | Penyesuaian di atas ambang | Membuat approval_requests (stock_adjustment); Owner menyetujui lewat ApprovalApplierRegistry | BR-07: penyesuaian butuh alasan dan otorisasi; N-03 ambang default 500.000 |
| 2026-12-17 | Stock opname posting | Hanya OWN yang boleh posting; mutasi adjustment terhadap snapshot system_qty | FR-INV-09: posting oleh Owner membuat mutasi penyesuaian |
| 2026-12-17 | Impor CSV | All-or-nothing; validasi semua baris dulu; SKU duplikat di database dilewati | FR-INV-11: tidak ada impor sebagian diam-diam (A16) |

## E4 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-17 | Model Service | Mengikuti pola model E0-E3 (UUID PK, timestamps=false, boot Str::uuid()) | Konsisten dengan kode E0-E3 yang ada |
| 2026-12-17 | Logika di Controller | Logika bisnis di Controller via DbContext (pola E0-E3) | Konsisten; belum ada direktori Actions |
| 2026-12-17 | NullStockReservationService | Implementasi kosong yang mengembalikan "tanpa kekurangan", diganti di E6.2 | E4 adalah inti servis tanpa integrasi stok nyata (prompt E4 butir 6) |
| 2026-12-17 | Snapshot harga | Harga disalin dari services.default_price / spareparts.sell_price saat item estimasi dibuat | BR-09: harga katalog tidak mengubah estimasi lama |
| 2026-12-17 | Revisi kumulatif | Versi baru menyalin semua item dari versi approved terakhir; versi lama superseded; item baru is_additional | N-05: revisi memuat semua item, kumulatif |
| 2026-12-17 | Persetujuan penolakan | Estimasi ditolak → WO dibatalkan (D-11 tanpa biaya); disetujui → WO Approved + item WO | D-11: tidak ada biaya inspeksi bila estimasi ditolak |
| 2026-12-17 | Restriction assigned_only | Mekanik hanya WO yang ditugaskan via work_order_mechanics | B4 Bagian 4: restriction assigned_only untuk MEK:work_order.update |
| 2026-12-17 | Tidak ada migration baru | Semua tabel E4 sudah ada di db/01_schema.sql baseline | Tidak perlu menambah tabel baru untuk E4 |

## E5 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-17 | PartUsageChecker | Interface dengan unmetItems(WorkOrder); NullPartUsageChecker mengembalikan array kosong | E6.2 akan mengganti implementasi nyata (prompt E5 butir 4) |
| 2026-12-17 | InvoiceStatusForWorkOrder | Query kecil di App\Modules\Billing\Queries, membaca tabel invoices | E7 akan melengkapi modul Billing (prompt E5 butir 4) |
| 2026-12-17 | QC satu UPDATE | qc_result, status, completed_at diisi dalam satu update() call | DATABASE menolak partial update (CHECK constraint via trigger) |
| 2026-12-17 | tester_not_the_worker | Mekanik yang mengerjakan WO tidak boleh QC bila ada mekanik lain | B4 Bagian 4: restriction untuk QC |
| 2026-12-17 | Pembatalan WO | Memanggil StockReservationService::releaseForWorkOrder(), part_issues requested → rejected | A9: pembatalan WO melepaskan reservasi dan menolak pemakaian |
| 2026-12-17 | Resume from waiting_for_parts | Hanya GDG dan ADM; transisi ke in_progress dengan started_at | Prompt E5 butir 5: GDG atau ADM |

## E6.2 – Keputusan Agen

| Tanggal | Konteks | Pilihan | Alasan |
|---------|---------|---------|--------|
| 2026-12-17 | StockReservationService implementasi | DatabaseStockReservationService menggantikan NullStockReservationService | E6.2 membutuhkan integrasi stok nyata dengan WO (prompt E6.2 butir 1) |
| 2026-12-17 | PartUsageChecker implementasi | DatabasePartUsageChecker menggantikan NullPartUsageChecker | QC syarat pemakaian sparepart tercatat (prompt E6.2 butir 6) |
| 2026-12-17 | Reservasi dengan row lock | lockForUpdate pada sparepart saat reserve | Mencegah race condition konkurensi dua WO berebut stok terakhir |
| 2026-12-17 | Konfirmasi gudang cek reservasi lain | `on_hand − reservasi_lain ≥ qty`, galat STOK_DIRESERVASI_WO_LAIN | Mencegah pemakaian stok yang sudah di-reservasi WO lain (UAT-25) |
| 2026-12-17 | Barang masuk isi reservasi | Setelah goods_receipt konfirmasi, coba reserve ulang WO waiting_for_parts terlama dulu | Prompt E6.2 butir 5: A8 butir 4 |
| 2026-12-17 | Tidak ada migration baru | Semua tabel E6.2 sudah ada di db/01_schema.sql baseline | Tidak perlu menambah tabel baru |
