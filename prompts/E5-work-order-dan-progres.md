# Prompt Epik E5 – Work Order, Progres, QC, dan Penyerahan

## Peran dan tujuan
Pengerjaan servis dari penugasan mekanik sampai QC lulus, penyerahan, pembatalan, dan komplain. Mekanik bekerja dari ponsel.

## Baca dulu
`AGENTS.md`; `docs/02-kebutuhan.md` FR-SVC-08, 09, 12, 13, 14, 15; `docs/04-model-data-dan-algoritma.md` A9, A10, A12 butir 4; `docs/03-rbac-dan-status.md` Bagian 6.3; `docs/05-layar-ui.md` (SVC-02, 08, 09, 10, 11, MEK-01, MEK-02, wireframe MEK-02); `docs/07-skenario-uji.md` (UAT-09, 11, 22, 23).

## Prasyarat
E0..E4 selesai.

## Lingkup
Kebutuhan (ID eksplisit): FR-SVC-08, FR-SVC-09, FR-SVC-12, FR-SVC-13, FR-SVC-14, FR-SVC-15 (S). Layar: SVC-02, SVC-08, SVC-09, SVC-10, SVC-11, MEK-01, MEK-02.

## Di luar lingkup
Permintaan pemakaian dan konfirmasi sparepart (MEK-03, E6.2). Invoice (E7). Gunakan antarmuka sementara seperti di bawah.

## Rincian pekerjaan
1. **Daftar WO** (SVC-02): tabel atau papan per status, filter mekanik/status/tanggal. **MEK-01**: hanya WO yang ditugaskan (`assigned_only`).
2. **Penugasan** (SVC-08): satu atau lebih mekanik (`work_order_mechanics`); mekanik hanya melihat miliknya.
3. **Progres** (MEK-02, mobile-first): mulai kerja (`approved/waiting_for_parts → in_progress`, `started_at`), catatan, foto, tandai item pekerjaan selesai (`is_done`), laporkan temuan tambahan (`in_progress → pending_customer_decision`; Admin lalu membuat revisi di E4). Aksi utama maksimal 3 ketukan (NFR-10).
4. **QC** (A10): `MoveToQualityControl` mensyaratkan semua item `is_done` (galat domain `ITEM_BELUM_SELESAI` berisi daftar). QC lulus: set `qc_result='pass'`, `status='completed'`, `completed_at` dalam SATU UPDATE (CHECK database); penguji bukan pekerja bila ada orang lain (`tester_not_the_worker`). Gagal: `qc_result='fail'`, kembali `in_progress`, catatan wajib. Syarat pemakaian sparepart lewat antarmuka `PartUsageChecker` (metode `unmetItems(WorkOrder)`); sediakan `NullPartUsageChecker` (tidak ada kekurangan) sampai E6.2 menggantinya (galat `PEMAKAIAN_BELUM_TERCATAT`).
5. **Lanjut dari Waiting for Parts**: aksi `ResumeFromWaitingForParts` (GDG atau ADM). Banner "siap dilanjutkan" diisi E6.2; di E5 aksinya sudah ada.
6. **Penyerahan** (SVC-10, A12 butir 4): hanya bila invoice WO berstatus `paid`. Baca status invoice lewat Query milik modul Billing (`Billing\Queries\InvoiceStatusForWorkOrder`; buat Query kecil itu sekarang, E7 melengkapi modul). Isi `delivered_at`, `delivered_to`, `delivered_odometer`; lalu WO `invoiced → closed`. Uji dengan fixture invoice karena E7 belum ada.
7. **Pembatalan WO** (A9): alasan wajib; panggil `StockReservationService::releaseForWorkOrder` (tambahkan metode ini ke antarmuka E4; Null di E5); `part_issues` requested → rejected (aman bila tabel kosong).
8. **Komplain/rework** (SVC-11): `complaints` tertaut WO asal; membuat WO baru dengan `origin_wo_id` melalui check-in E4 (intake baru).

## Aturan bisnis kritis
BR-08 (QC lulus + item selesai), BR-14 (penyerahan hanya setelah Paid), BR-15 (mesin status), Mekanik hanya WO yang ditugaskan, WO terkunci setelah Invoiced (database).

## Tes wajib
Semua transisi sah WO per peran dan transisi tidak sah ditolak; `assigned_only` (mekanik A tidak dapat mengubah WO mekanik B → 403); QC: tanpa item selesai ditolak, lulus mengisi `qc_result` dan `completed_at`, gagal kembali In Progress; penguji bukan pekerja; penyerahan ditolak bila invoice belum Paid (fixture) dan berhasil bila Paid; pembatalan setelah sebagian pemakaian (fixture) mempertahankan pemakaian; komplain membuat WO baru dengan `origin_wo_id`; UAT-09, 11, 22, 23 (bagian yang tidak bergantung E6/E7 dengan fixture); tata letak MEK-02 di 360 px.

## Kriteria selesai khusus
Mekanik melihat WO miliknya dan memperbarui status dalam ≤ 3 ketukan; Admin melihat status tanpa bertanya; WO dapat sampai Completed dan (dengan fixture invoice Paid) Closed.

## Laporan akhir
Format `AGENTS.md` Bagian 8.
