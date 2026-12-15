# 04 – Model Data dan Algoritma Operasi Kritis

> SUMBER KEBENARAN: `db/01_schema.sql` (43 tabel, 3 view, trigger), `db/02_seed.sql` (peran, izin, transisi status, pengaturan), `db/03_smoke_test.sql` (32 uji), `db/04_journey_test.sql` (35 uji perjalanan: urutan operasi A2..A14 dan A17 yang sudah dibuktikan berjalan di database; gunakan sebagai contoh urutan SQL yang benar). Jangan mengubah ketiga file itu. Perubahan skema = migrasi BARU yang ditambahkan setelah baseline, lalu jalankan ulang `scripts/verify-db.sh`.
> Dokumen ini menjelaskan cara memakai skema dan algoritma yang HARUS diikuti. Ketika ragu soal kolom, baca DDL, bukan menebak.

## 1. Konvensi data

- Primary key `uuid` (`gen_random_uuid()` oleh database). Uang `bigint` rupiah (tanpa desimal). Kuantitas `numeric(14,3)`. Waktu `timestamptz`; tampilkan di Asia/Jakarta.
- Nomor telepon disimpan `62xxxxxxxxxx` (CHECK `^62[0-9]{7,13}$`); normalkan input (0812..., +62812..., 62812...). Nomor polisi huruf besar tanpa spasi/tanda (`B1234XYZ`).
- `branch_id` ada di semua tabel master dan transaksi. MVP memakai satu cabang (`00000000-0000-0000-0000-000000000001`); selalu isi dan filter `branch_id` dari konteks pengguna (`users.branch_id`).
- Kolom `created_at/by`, `updated_at/by` diisi trigger dari `app.user_id`. Jangan diisi manual.
- Tidak ada DELETE pada data bertransaksi (database menolak). Gunakan `is_active` atau status.
- Tabel append-only (hanya INSERT): `stock_movements`, `audit_logs`, `status_history`, `approvals`, `invoice_items`.

## 2. Peta modul dan tabel

| Modul | Memiliki tabel | Boleh memanggil |
| --- | --- | --- |
| Identity dan Access | users, roles, permissions, role_permissions, user_roles | – |
| Settings | branches, workshop_settings, business_calendar, document_sequences, services | – |
| Customer | customers, vehicles, vehicle_ownership_history | Settings |
| Booking | bookings, booking_services | Customer, Settings |
| Service | intakes, work_orders, inspections, estimates, estimate_items, approvals, work_order_items, mechanics, work_order_mechanics, complaints, attachments | Customer, Booking, Inventory (antarmuka), Settings |
| Inventory | sparepart_categories, spareparts, suppliers, goods_receipts, goods_receipt_items, stock_movements, stock_reservations, part_issues, stock_opnames, stock_opname_items | Settings |
| Billing | invoices, invoice_items, payments | Service (baca), Settings |
| Approval | approval_requests | Menerapkan keputusan lewat antarmuka modul pemilik data |
| Audit dan Status | audit_logs, status_transitions, status_history | Ditulis trigger; dibaca semua |
| Reporting | view saja: v_stock_balance, v_stock_shortage, v_daily_cash (+ view baru) | Membaca semua |

Aturan: modul TIDAK menulis tabel modul lain; panggil antarmuka (Action/Service) modul pemilik. Service memanggil Inventory (reserve, requestIssue); Inventory tidak memanggil Service.

## 3. Konvensi sesi database (WAJIB)

Awal SETIAP transaksi yang menulis data, jalankan (parameter terikat, bukan interpolasi string):

```sql
SELECT set_config('app.user_id', :user_id, true);   -- uuid pengguna; kosong untuk tindakan sistem
SELECT set_config('app.reason',  :reason,  true);   -- alasan; kosong bila tidak ada
SELECT set_config('app.ip',      :ip,      true);
```

Argumen ketiga `true` = berlaku hanya untuk transaksi ini (aman untuk connection pooling). Bungkus dalam helper tunggal (mis. `DbContext::transaction($user, $reason, fn () => ...)`). Aksi yang mewajibkan alasan (lihat kolom Alasan di 03) menolak bila `reason` kosong.

## 4. Pengaman di database dan kode galatnya

Database melempar pesan berawalan kode sebelum titik dua. Aplikasi memetakan ke galat domain (lihat `06-kontrak-operasi-dan-api.md` Bagian 3). Jangan menduplikasi aturan ini dengan cara yang bisa berbeda; aplikasi boleh memeriksa DULU untuk pesan ramah, tetapi database tetap pengaman terakhir.

KAPASITAS_PENUH, TRANSISI_STATUS_DITOLAK, ALASAN_WAJIB, PERSETUJUAN_WAJIB, PENOLAKAN_WAJIB_DICATAT, ESTIMASI_TERKUNCI, WO_TERKUNCI, WO_BELUM_SELESAI, STOK_TIDAK_CUKUP, RESERVASI_MELEBIHI_STOK, PEMBAYARAN_MELEBIHI_TAGIHAN, INVOICE_BATAL, PEMBAYARAN_MASIH_ADA, INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH, HAPUS_DITOLAK, DATA_TIDAK_DAPAT_DIUBAH.

**Catatan urutan trigger:** trigger BEFORE pada satu tabel berjalan menurut urutan abjad nama trigger, dan pelanggaran pertama yang ditemukan yang dilaporkan. Contoh: memindahkan WO yang sudah Cancelled ke `approved` menghasilkan `PERSETUJUAN_WAJIB` (bukan `TRANSISI_STATUS_DITOLAK`) karena `trg_wo_require_approval` berjalan sebelum `trg_wo_status`; ke `in_progress` menghasilkan `TRANSISI_STATUS_DITOLAK`. Jangan menulis kode atau tes yang bergantung pada kode galat tertentu untuk kasus yang melanggar beberapa aturan sekaligus; pastikan saja operasi ditolak dan dipetakan ke HTTP 409 yang masuk akal.

Yang TIDAK dijaga database (WAJIB di aplikasi): otorisasi peran dan pembatasan (`restriction`), ambang persetujuan Owner, mekanik hanya WO yang ditugaskan, penguji QC bukan pekerja, mekanik tidak mengubah harga, penyerahan hanya setelah Paid (BR-14), tidak mengambil stok yang direservasi WO lain saat konfirmasi pemakaian, pengecekan item pekerjaan selesai sebelum QC, perhitungan HPP dan pajak, kedaluwarsa booking (penjadwal).

## 5. Pengaturan tambahan (tambahkan lewat migrasi baru, jangan edit seed)

| Kunci `workshop_settings` | Nilai bawaan | Fungsi |
| --- | --- | --- |
| `hours.weekly` | `{"mon":{"open":"08:00","close":"17:00"},"tue":...,"sun":null}` (null = tutup) | Jam buka mingguan; pengecualian per tanggal di `business_calendar` |
| `inspection.template` | `["Rem","Oli mesin","Ban","Aki","Lampu","AC","Suspensi"]` | Daftar periksa inspeksi (N-10) |
| `public.whatsapp_number` | kosong | Tautan wa.me di halaman publik |
| `booking.max_pending_per_phone` | 2 | FR-BKG-10 |

Tabel tambahan lewat migrasi: `idempotency_keys` (key unik, endpoint, hash permintaan, respons, dibuat pada) untuk POST pembayaran, booking publik, penerimaan barang; tabel bawaan framework (sessions, cache, jobs) bila dipakai.

## 6. Algoritma operasi kritis

Semua operasi di bawah dijalankan dalam SATU transaksi dengan konvensi sesi Bagian 3. "Gagal" berarti rollback dan galat domain.

### A1. Daftar slot publik (FR-BKG-01, FR-BKG-05)
1. Input: tanggal. Tolak tanggal lampau.
2. Jika ada `business_calendar` untuk tanggal itu dengan `is_closed` → tidak ada slot. Jika ada dengan jam khusus → pakai jam itu. Jika tidak → jam dari `hours.weekly` hari itu; `null` → tidak ada slot.
3. Bangkitkan slot dari buka sampai tutup dengan langkah `capacity.slot_minutes`; slot harus selesai sebelum tutup; hari ini: buang slot yang sudah lewat.
4. Sisa = `capacity.max_per_slot − fn_slot_load(branch, slot_start)`; tampilkan hanya sisa > 0 sebagai tersedia (sisanya "penuh"). Jangan menampilkan jumlah booking.
5. `max_per_slot = 0` berarti tanpa batas.

### A2. Ajukan booking publik (FR-BKG-01, FR-BKG-10)
1. Verifikasi CAPTCHA, honeypot kosong, pembatasan laju (IP dan nomor telepon), `Idempotency-Key`.
2. Normalkan telepon dan nomor polisi. Hitung booking Pending aktif (belum kedaluwarsa) untuk telepon itu; ≥ `booking.max_pending_per_phone` → tolak.
3. Insert `bookings`: `status='pending'`, `source='web'`, `customer_id/vehicle_id` NULL, `contact_name/phone/vehicle` terisi, `scheduled_start`, `scheduled_end = start + slot_minutes`, `expires_at = now + booking.pending_expiry_minutes`, `consent_at = now`, `booking_no = fn_next_doc_no(branch,'BKG')`. Trigger kapasitas berjalan di sini; `KAPASITAS_PENUH` → minta pilih slot lain.
4. Insert `booking_services`.
5. Respons TIDAK memuat data pelanggan lain. Tidak boleh ada perbedaan respons yang membocorkan apakah telepon/nomor polisi sudah terdaftar.

### A3. Konfirmasi booking Pending → Confirmed (FR-BKG-03)
1. Cari pelanggan berdasarkan telepon ternormalisasi di cabang itu. Bila ditemukan, tampilkan sebagai kandidat; admin memilih "pakai yang ada" atau "buat baru". Bila tidak ada, buat pelanggan dari `contact_*` (`consent_at` dari booking).
2. Cari kendaraan berdasarkan nomor polisi. Bila ada dan milik pelanggan lain → tampilkan peringatan (kemungkinan ganti pemilik; JANGAN pindahkan otomatis). Bila tidak ada, buat kendaraan milik pelanggan tersebut.
3. Set `customer_id`, `vehicle_id`, ubah `status='confirmed'`. Trigger kapasitas dan mesin status berjalan.
4. Penolakan: `status='cancelled'`, `cancel_reason` terisi, `app.reason` terisi.

### A4. Check-in (FR-SVC-01, FR-BKG-08)
1. Sumber: booking Confirmed, atau walk-in (pilih/buat pelanggan dan kendaraan).
2. Insert `intakes` (booking_id bila ada), isi `odometer`, `complaint_note`, `condition_note`, `received_by`.
3. Bila dari booking: ubah booking → `checked_in`.
4. Insert `work_orders` `status='draft'`, `wo_no = fn_next_doc_no(branch,'WO')`, `intake_id`, pelanggan, kendaraan.
5. Update `vehicles.last_odometer = odometer` (hanya bila lebih besar atau sama; bila lebih kecil tampilkan peringatan dan tetap simpan nilai intake).
6. Walk-in: kapasitas dihitung otomatis lewat `fn_slot_load`; tidak memblokir walk-in bila penuh, tetapi tampilkan peringatan "slot penuh" (keputusan D-02: diterima).

### A5. Estimasi (FR-SVC-04, 05, 06)
1. Buat estimasi: `version = max(version)+1` untuk WO; `status='draft'`. Hanya satu estimasi terbuka (draft/sent) dan satu approved per WO (indeks unik). Untuk revisi, salin SEMUA item dari versi approved terakhir ke versi baru (kumulatif, N-05), lalu tambahkan item baru. Bila ada revisi terbuka berstatus `sent` yang perlu diubah, tandai `superseded` lalu buat versi baru dengan menyalin item revisi itu.
2. Tambah item: jasa → harga dari `services.default_price`; barang → `spareparts.sell_price`; keduanya disalin sebagai `unit_price` (snapshot). Mekanik tidak boleh mengubah `unit_price`. Total dihitung trigger. Item hanya dapat diubah saat estimasi `draft` (`ESTIMASI_TERKUNCI`).
3. Kirim (hanya ADM): estimasi `draft → sent` (isi `sent_at`, `sent_channel`). Estimasi awal: WO `draft → awaiting_approval`. Revisi: WO sudah `pending_customer_decision`, tidak berubah.
4. Catat keputusan pelanggan (ADM): insert `approvals` (decision, decided_by_name, channel, decided_at, evidence opsional), lalu ubah estimasi.
   - **Disetujui, estimasi awal:** estimasi `sent → approved`; lanjut A6.
   - **Disetujui, revisi:** dalam transaksi yang sama, versi approved lama `approved → superseded` LEBIH DULU, baru revisi `sent → approved` (indeks unik hanya mengizinkan satu approved); lanjut A6.
   - **Ditolak, estimasi awal:** estimasi `sent → rejected` (alasan), WO `awaiting_approval → cancelled` (alasan; D-11: tanpa biaya).
   - **Revisi ditolak:** revisi `sent → rejected` (alasan); versi lama tetap `approved`. Bila pelanggan tetap melanjutkan pekerjaan awal, WO `pending_customer_decision → in_progress` (database memeriksa masih ada estimasi approved). Bila pelanggan tidak melanjutkan sama sekali, WO `pending_customer_decision → cancelled` (alasan).

### A6. Persetujuan → WO Approved + item WO + reservasi (FR-SVC-07, FR-INV-05)
1. Sinkronkan `work_order_items` dari item estimasi Approved. Kunci pencocokan: (`item_type`, `service_id`, `sparepart_id`, `description`). Item belum ada → insert dengan `estimate_item_id`, `unit_price` (snapshot estimasi), `cost_price` = `spareparts.cost_price` saat ini (barang) atau 0 (jasa), `is_additional = true` bila ini revisi (versi > 1). Item yang kunci sama → perbarui `qty` bila berubah (hanya jika belum ada pemakaian melebihi qty baru). Item yang tidak ada lagi di versi baru → hapus hanya bila belum `is_done` dan belum ada part issue terkonfirmasi; jika tidak, tolak revisi dengan pesan jelas.
2. WO → `approved` (awal) atau `in_progress` (revisi dari `pending_customer_decision`). Database memeriksa adanya estimasi approved.
3. Reservasi: untuk setiap item barang yang belum punya reservasi aktif atau reservasinya kurang dari kebutuhan: kunci baris sparepart, hitung `available = on_hand − reservasi aktif`, reservasi `min(sisa_kebutuhan, available)` (jika > 0: insert atau update `stock_reservations`).
4. Jika masih ada kekurangan pada salah satu item → WO `approved → waiting_for_parts` (atau dari `in_progress → waiting_for_parts` untuk revisi) peran SYS. Kekurangan tampil di `v_stock_shortage`.

### A7. Pemakaian sparepart (FR-SVC-11)
Permintaan (MEK, WO yang ditugaskan, WO `in_progress`):
1. Item harus `barang` pada WO itu. `qty ≤ item.qty − (jumlah confirmed + jumlah requested)`. Insert `part_issues` `status='requested'`.

Konfirmasi (GDG):
1. Kunci baris `spareparts` (`SELECT … FOR UPDATE`).
2. `on_hand` dari mutasi. `reservasi_lain` = reservasi aktif sparepart itu KECUALI reservasi item ini. Syarat: `on_hand − reservasi_lain ≥ qty`; jika tidak → galat `STOK_DIRESERVASI_WO_LAIN` (domain, bukan dari database).
3. Insert `stock_movements`: `movement_type='wo_usage'`, `direction=-1`, `qty`, `unit_cost = spareparts.cost_price`, `ref_type='work_order'`, `ref_id = work_order_id`. (Database memastikan stok fisik tidak negatif.)
4. Update `part_issues`: `status='confirmed'`, `movement_id`, `confirmed_by`, `confirmed_at`.
5. Reservasi aktif item itu: jika `qty_confirmed_total ≥ qty reservasi` → `status='consumed'`; selain itu kurangi `qty` reservasi sebesar qty yang dikeluarkan.
Penolakan: `status='rejected'`, `reject_reason` wajib.

### A8. Penerimaan barang dan HPP (FR-INV-04, D-09)
1. Dokumen `goods_receipts` `draft` dengan item. Nomor `fn_next_doc_no(branch,'GR')`.
2. Konfirmasi: untuk tiap item, kunci sparepart; `on_hand_sebelum` dari mutasi; insert mutasi `receipt` (`direction=1`, `unit_cost`, `ref_type='goods_receipt'`, `ref_id`).
3. HPP baru = pembulatan setengah ke atas (`(on_hand_sebelum × cost_price_lama + qty × unit_cost) / (on_hand_sebelum + qty)`); jika `on_hand_sebelum = 0` → `unit_cost`. Update `spareparts.cost_price`.
4. Penerimaan → `confirmed`. Setelah itu, untuk WO `waiting_for_parts` yang memakai sparepart ini: coba lengkapi reservasi (urutan: WO tertua dulu). WO yang kekurangannya terpenuhi ditandai "siap dilanjutkan" (banner); transisi `waiting_for_parts → in_progress` dilakukan manual oleh GDG atau ADM.

### A9. Pembatalan WO (FR-SVC-14)
1. Alasan wajib. Status asal harus salah satu yang diizinkan mesin status.
2. Semua reservasi aktif WO → `released`. `part_issues` berstatus requested → `rejected` (alasan "WO dibatalkan").
3. Pemakaian yang sudah dikonfirmasi tetap (mutasi tidak dibalik otomatis). Bila sparepart ternyata tidak terpakai fisik, Gudang membuat retur lewat `customer_return` dengan referensi WO (aksi manual).
4. WO dari estimasi ditolak (A5) memakai alur yang sama.

### A10. Quality control dan Completed (FR-SVC-12, BR-08)
1. `in_progress → quality_control` (MEK): semua `work_order_items` `is_done = true`; jika tidak → `ITEM_BELUM_SELESAI` (daftar item).
2. QC: penguji = ADM atau mekanik lain (bukan yang ditugaskan bila ada orang lain; `restriction tester_not_the_worker`). Isi `qc_result`, `qc_note`, `qc_by`.
   - Lulus: pada UPDATE yang sama set `qc_result='pass'`, `status='completed'`, `completed_at`. Syarat tambahan aplikasi: untuk setiap item barang, jumlah part issue `confirmed` ≥ `qty` item (jika tidak → `PEMAKAIAN_BELUM_TERCATAT`; Admin dapat mengurangi qty atau menghapus item dengan alasan sebelum QC).
   - Gagal: `qc_result='fail'`, `status='in_progress'`, catatan temuan wajib.

### A11. Invoice (FR-PAY-01..03)
1. Syarat: WO `completed`, belum ada invoice aktif.
2. Item invoice dari semua `work_order_items` (snapshot `description`, `qty`, `unit_price`).
3. `subtotal = Σ line_total`. `diskon`: bila > `approval.invoice_discount_value` dan pengguna bukan Owner → buat `approval_requests (discount)` dan JANGAN terbitkan sebelum disetujui.
4. `pajak = bulatSetengahKeAtas((subtotal − diskon) × tax.vat_percent / 100)`. `total = subtotal − diskon + pajak` (CHECK database).
5. Insert `invoices` (`invoice_no = fn_next_doc_no(branch,'INV')`, status `issued`), insert `invoice_items`, ubah WO `completed → invoiced`. Satu transaksi.
6. Invoice terbit TIDAK PERNAH diubah (trigger menolak). Koreksi: pembatalan lewat A12.

### A12. Pembayaran, void, pembatalan invoice (FR-PAY-04, 07)
1. Catat pembayaran: `Idempotency-Key` wajib; insert `payments` (`recorded`). Database menolak melebihi sisa dan menghitung ulang status invoice. Aplikasi hanya membaca hasilnya.
2. Void: Kasir mengajukan (`approval_requests`, `payment_void`, alasan). Owner menyetujui → `payments.status='voided'`, `void_reason`, `voided_by` (alasan juga di `app.reason`). Database menghitung ulang invoice.
3. Pembatalan invoice: Kasir mengajukan (`invoice_cancel`). Syarat saat diterapkan: `paid_amount = 0` (semua pembayaran sudah di-void) → jika tidak, `PEMBAYARAN_MASIH_ADA`. Owner menyetujui → invoice `cancelled` (`cancel_reason`), WO `invoiced → completed` dalam transaksi yang sama.
4. Penyerahan kendaraan (FR-SVC-13): hanya jika invoice `paid`; isi `delivered_at`, `delivered_to`, `delivered_odometer`; lalu WO `invoiced → closed`.

### A13. Stock opname (FR-INV-09)
1. `draft`: pilih sparepart; `counting`: simpan `system_qty = on_hand` pada saat mulai (snapshot) dan tampilkan peringatan bahwa mutasi selama penghitungan tidak masuk snapshot.
2. `reviewed`: semua `counted_qty` terisi; selisih wajib beralasan bila ≠ 0.
3. `posted` (hanya OWN): untuk tiap item selisih ≠ 0 insert mutasi `adjustment` (`direction = sign(diff)`, `qty = |diff|`, `unit_cost = cost_price`, `ref_type='stock_opname'`, `ref_id`, `reason`, `approved_by`). Selisih dihitung terhadap `system_qty` snapshot.
4. KPI akurasi stok = jumlah item dengan selisih 0 ÷ jumlah item dihitung.

### A14. Penyesuaian dan retur stok (FR-INV-08)
- Nilai = `qty × cost_price`. ≤ `approval.stock_adjustment_value` → langsung membuat mutasi `adjustment` (alasan wajib). Di atas ambang → `approval_requests (stock_adjustment)`; mutasi dibuat Owner saat menyetujui.
- Retur supplier: mutasi `supplier_return` (keluar) ref `supplier_return`. Retur pelanggan/batal pakai: `customer_return` (masuk) ref `work_order`.

### A15. Penjadwal (FR-BKG-03 otomatis)
- Tiap 5 menit: booking `pending` dengan `expires_at < now()` → `cancelled`, `cancel_reason='Kedaluwarsa tanpa konfirmasi'`, tanpa `app.user_id` (SYS).
- Harian: bersihkan `idempotency_keys` lama; jalankan backup (di luar aplikasi).
- No-show TIDAK otomatis: admin menandai (N-02 hanya menentukan kapan tombol aktif: setelah `scheduled_start + toleransi`).

### A16. Impor CSV/Excel (FR-INV-11, FR-CUS, E9)
1. Baca seluruh berkas, validasi SEMUA baris di memori (format, SKU/nomor polisi unik, satuan, angka valid, kolom wajib).
2. Ada galat → kembalikan daftar `(baris, kolom, pesan)` dan TIDAK menulis apa pun.
3. Tanpa galat → tulis semua dalam satu transaksi. Stok awal = mutasi `opening` (`ref_type='opening_import'`, `ref_id` = uuid batch).
4. Idempotensi: berkas yang sama (hash) tidak boleh diimpor dua kali tanpa konfirmasi eksplisit.

### A17. Persetujuan Owner (FR-APR)
1. Pengaju membuat `approval_requests` (`request_type`, `entity_type`, `entity_id`, `payload`, `reason`).
2. Owner memutuskan: `approved` atau `rejected` dengan `decision_note`; isi `decided_by`, `decided_at`.
3. `approved`: terapkan aksi sesuai `request_type` dalam transaksi yang sama (A11 diskon, A12 void/batal, A14 penyesuaian, harga: update `services`/`spareparts`). `rejected`: tidak ada efek.
4. Permintaan hanya boleh diputuskan sekali.
