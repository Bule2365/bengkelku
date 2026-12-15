-- =====================================================================
-- UJI ASAP ATURAN BISNIS DI BASIS DATA (T2 v0.1)
-- Jalankan setelah 01_schema.sql dan 02_seed.sql:
--   psql -v ON_ERROR_STOP=1 -f 03_smoke_test.sql
-- Seluruh data uji dibatalkan (ROLLBACK) di akhir; tidak ada data tersisa.
-- =====================================================================
BEGIN;

CREATE TEMP TABLE _result (no int, uji text, hasil text);

-- Pembantu: pastikan sebuah pernyataan GAGAL dengan pesan tertentu
CREATE FUNCTION pg_temp.expect_error(p_no int, p_uji text, p_sql text, p_msg text) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  BEGIN
    EXECUTE p_sql;
    INSERT INTO _result VALUES (p_no, p_uji, 'GAGAL: seharusnya ditolak');
  EXCEPTION WHEN OTHERS THEN
    IF SQLERRM LIKE '%' || p_msg || '%' THEN
      INSERT INTO _result VALUES (p_no, p_uji, 'LULUS');
    ELSE
      INSERT INTO _result VALUES (p_no, p_uji, 'GAGAL: pesan tak sesuai -> ' || left(SQLERRM, 90));
    END IF;
  END;
END $$;

CREATE FUNCTION pg_temp.expect_ok(p_no int, p_uji text, p_cond text) RETURNS void LANGUAGE plpgsql AS $$
DECLARE v boolean;
BEGIN
  EXECUTE 'SELECT ' || p_cond INTO v;
  INSERT INTO _result VALUES (p_no, p_uji, CASE WHEN v THEN 'LULUS' ELSE 'GAGAL: kondisi salah' END);
END $$;

-- ---------- Data dasar ----------
INSERT INTO users (id, branch_id, username, password_hash, full_name)
VALUES ('00000000-0000-0000-0000-0000000000a1', '00000000-0000-0000-0000-000000000001', 'owner', 'x', 'Owner Uji');
SELECT set_config('app.user_id', '00000000-0000-0000-0000-0000000000a1', true);
SELECT set_config('app.reason',  'uji asap', true);

INSERT INTO customers (id, branch_id, name, phone) VALUES
 ('00000000-0000-0000-0000-0000000000c1', '00000000-0000-0000-0000-000000000001', 'Budi Santoso', '6281234567890');
INSERT INTO vehicles (id, branch_id, customer_id, plate_number, brand, model, year)
VALUES ('00000000-0000-0000-0000-0000000000d1', '00000000-0000-0000-0000-000000000001',
        '00000000-0000-0000-0000-0000000000c1', 'B1234XYZ', 'Toyota', 'Avanza', 2018);
INSERT INTO services (id, branch_id, code, name, default_duration_min, default_price)
VALUES ('00000000-0000-0000-0000-0000000000e1', '00000000-0000-0000-0000-000000000001', 'AC', 'Servis AC', 90, 150000);
INSERT INTO spareparts (id, branch_id, sku, name, cost_price, sell_price, min_stock)
VALUES ('00000000-0000-0000-0000-0000000000f1', '00000000-0000-0000-0000-000000000001', 'FRE-134', 'Freon R134a', 90000, 120000, 3);

-- ---------- 1-3 Booking ----------
UPDATE workshop_settings SET value = '2' WHERE key = 'capacity.max_per_slot';
INSERT INTO bookings (branch_id, booking_no, customer_id, vehicle_id, scheduled_start, scheduled_end, status, source)
SELECT '00000000-0000-0000-0000-000000000001', 'BKG-T-' || g, '00000000-0000-0000-0000-0000000000c1',
       '00000000-0000-0000-0000-0000000000d1', '2026-12-12 02:00+00', '2026-12-12 03:00+00', 'confirmed', 'admin'
  FROM generate_series(1, 2) g;
SELECT pg_temp.expect_ok(1, 'Dua booking pada slot dengan kapasitas 2 diterima',
  $$ (SELECT count(*) FROM bookings WHERE booking_no LIKE 'BKG-T-%') = 2 $$);
SELECT pg_temp.expect_error(2, 'Booking ke-3 pada slot penuh ditolak (UAT-02, BR-03)',
  $$ INSERT INTO bookings (branch_id, booking_no, customer_id, vehicle_id, scheduled_start, scheduled_end, status, source)
     VALUES ('00000000-0000-0000-0000-000000000001','BKG-T-3','00000000-0000-0000-0000-0000000000c1',
             '00000000-0000-0000-0000-0000000000d1','2026-12-12 02:00+00','2026-12-12 03:00+00','confirmed','admin') $$,
  'KAPASITAS_PENUH');
SELECT pg_temp.expect_error(3, 'Booking Confirmed tanpa kendaraan ditolak (BR-04)',
  $$ INSERT INTO bookings (branch_id, booking_no, customer_id, scheduled_start, scheduled_end, status, source)
     VALUES ('00000000-0000-0000-0000-000000000001','BKG-T-4','00000000-0000-0000-0000-0000000000c1',
             '2026-12-13 02:00+00','2026-12-13 03:00+00','confirmed','admin') $$,
  'violates check constraint');
SELECT pg_temp.expect_error(4, 'Transisi tidak sah Confirmed -> Pending ditolak (BR-15)',
  $$ UPDATE bookings SET status = 'pending' WHERE booking_no = 'BKG-T-1' $$, 'TRANSISI_STATUS_DITOLAK');

-- ---------- 5-9 Alur servis ----------
INSERT INTO intakes (id, branch_id, customer_id, vehicle_id, odometer, complaint_note)
VALUES ('00000000-0000-0000-0000-0000000000b1', '00000000-0000-0000-0000-000000000001',
        '00000000-0000-0000-0000-0000000000c1', '00000000-0000-0000-0000-0000000000d1', 84200, 'AC kurang dingin');
INSERT INTO work_orders (id, branch_id, wo_no, intake_id, customer_id, vehicle_id)
VALUES ('00000000-0000-0000-0000-000000000a11', '00000000-0000-0000-0000-000000000001', 'WO-T-1',
        '00000000-0000-0000-0000-0000000000b1', '00000000-0000-0000-0000-0000000000c1', '00000000-0000-0000-0000-0000000000d1');
INSERT INTO estimates (id, branch_id, work_order_id)
VALUES ('00000000-0000-0000-0000-000000000e11', '00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-000000000a11');
INSERT INTO estimate_items (estimate_id, item_type, service_id, description, qty, unit_price)
VALUES ('00000000-0000-0000-0000-000000000e11', 'jasa', '00000000-0000-0000-0000-0000000000e1', 'Servis AC', 1, 150000);
INSERT INTO estimate_items (estimate_id, item_type, sparepart_id, description, qty, unit_price)
VALUES ('00000000-0000-0000-0000-000000000e11', 'barang', '00000000-0000-0000-0000-0000000000f1', 'Freon R134a', 2, 120000);
SELECT pg_temp.expect_ok(5, 'Total estimasi dihitung otomatis dari item (390.000)',
  $$ (SELECT total FROM estimates WHERE id = '00000000-0000-0000-0000-000000000e11') = 390000 $$);

UPDATE estimates SET status = 'sent' WHERE id = '00000000-0000-0000-0000-000000000e11';
SELECT pg_temp.expect_error(6, 'Item estimasi terkunci setelah Sent',
  $$ INSERT INTO estimate_items (estimate_id, item_type, description, qty, unit_price)
     VALUES ('00000000-0000-0000-0000-000000000e11','jasa','Tambahan',1,1000) $$, 'ESTIMASI_TERKUNCI');
SELECT pg_temp.expect_error(7, 'Estimasi tidak dapat Approved tanpa catatan persetujuan (BR-01)',
  $$ UPDATE estimates SET status = 'approved' WHERE id = '00000000-0000-0000-0000-000000000e11' $$, 'PERSETUJUAN_WAJIB');

UPDATE work_orders SET status = 'awaiting_approval' WHERE id = '00000000-0000-0000-0000-000000000a11';
SELECT pg_temp.expect_error(8, 'WO tidak dapat Approved tanpa estimasi disetujui',
  $$ UPDATE work_orders SET status = 'approved' WHERE id = '00000000-0000-0000-0000-000000000a11' $$, 'PERSETUJUAN_WAJIB');

INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at, recorded_by)
VALUES ('00000000-0000-0000-0000-000000000e11', 'approved', 'Budi Santoso', 'whatsapp', now(), '00000000-0000-0000-0000-0000000000a1');
UPDATE estimates   SET status = 'approved' WHERE id = '00000000-0000-0000-0000-000000000e11';
UPDATE work_orders SET status = 'approved' WHERE id = '00000000-0000-0000-0000-000000000a11';
SELECT pg_temp.expect_ok(9, 'WO Approved setelah persetujuan tercatat; riwayat status terisi',
  $$ (SELECT count(*) FROM status_history WHERE entity_type = 'work_order' AND entity_id = '00000000-0000-0000-0000-000000000a11') = 3 $$);

-- ---------- 10-16 Stok ----------
INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost)
VALUES ('00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-0000000000f1', 'opening', 1, 10, 90000);
SELECT pg_temp.expect_ok(10, 'Stok awal 10 terbaca di v_stock_balance',
  $$ (SELECT on_hand FROM v_stock_balance WHERE sku = 'FRE-134') = 10 $$);
SELECT pg_temp.expect_error(11, 'Mutasi keluar melebihi stok ditolak (NFR-09)',
  $$ INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, ref_type, ref_id)
     VALUES ('00000000-0000-0000-0000-000000000001','00000000-0000-0000-0000-0000000000f1','wo_usage',-1,11,'work_order','00000000-0000-0000-0000-000000000a11') $$,
  'STOK_TIDAK_CUKUP');
SELECT pg_temp.expect_error(12, 'Mutasi tanpa referensi ditolak (BR-07)',
  $$ INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty)
     VALUES ('00000000-0000-0000-0000-000000000001','00000000-0000-0000-0000-0000000000f1','wo_usage',-1,1) $$,
  'violates check constraint');
SELECT pg_temp.expect_error(13, 'Mutasi stok tidak dapat diubah',
  $$ UPDATE stock_movements SET qty = 99 $$, 'DATA_TIDAK_DAPAT_DIUBAH');

INSERT INTO work_order_items (id, branch_id, work_order_id, item_type, sparepart_id, description, qty, unit_price, cost_price)
VALUES ('00000000-0000-0000-0000-000000000b11', '00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-000000000a11',
        'barang', '00000000-0000-0000-0000-0000000000f1', 'Freon R134a', 2, 120000, 90000);
INSERT INTO stock_reservations (branch_id, sparepart_id, work_order_item_id, qty)
VALUES ('00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-0000000000f1', '00000000-0000-0000-0000-000000000b11', 8);
SELECT pg_temp.expect_ok(14, 'Tersedia = fisik - reservasi (10 - 8 = 2)',
  $$ (SELECT available FROM v_stock_balance WHERE sku = 'FRE-134') = 2 $$);
SELECT pg_temp.expect_error(15, 'Reservasi melebihi stok tersedia ditolak (BR-06)',
  $$ UPDATE stock_reservations SET qty = 11 $$, 'RESERVASI_MELEBIHI_STOK');
SELECT pg_temp.expect_ok(16, 'Daftar kekurangan: kebutuhan 2, reservasi 8 -> tidak ada kekurangan',
  $$ (SELECT count(*) FROM v_stock_shortage) = 0 $$);

-- ---------- 17-24 Invoice dan pembayaran ----------
SELECT pg_temp.expect_error(17, 'Invoice dari WO yang belum Completed ditolak',
  $$ INSERT INTO invoices (branch_id, invoice_no, work_order_id, customer_id, subtotal, total)
     VALUES ('00000000-0000-0000-0000-000000000001','INV-T-0','00000000-0000-0000-0000-000000000a11','00000000-0000-0000-0000-0000000000c1',1,1) $$,
  'WO_BELUM_SELESAI');

UPDATE work_orders SET status = 'in_progress', started_at = now() WHERE id = '00000000-0000-0000-0000-000000000a11';
UPDATE work_orders SET status = 'quality_control' WHERE id = '00000000-0000-0000-0000-000000000a11';
SELECT pg_temp.expect_error(18, 'WO tidak dapat Completed tanpa QC lulus (BR-08)',
  $$ UPDATE work_orders SET status = 'completed' WHERE id = '00000000-0000-0000-0000-000000000a11' $$, 'violates check constraint');
UPDATE work_orders SET qc_result = 'pass', status = 'completed', completed_at = now() WHERE id = '00000000-0000-0000-0000-000000000a11';

INSERT INTO invoices (id, branch_id, invoice_no, work_order_id, customer_id, subtotal, total)
VALUES ('00000000-0000-0000-0000-000000000c11', '00000000-0000-0000-0000-000000000001', 'INV-T-1',
        '00000000-0000-0000-0000-000000000a11', '00000000-0000-0000-0000-0000000000c1', 390000, 390000);
UPDATE work_orders SET status = 'invoiced' WHERE id = '00000000-0000-0000-0000-000000000a11';
SELECT pg_temp.expect_error(19, 'Total invoice terbit tidak dapat diubah (BR-10)',
  $$ UPDATE invoices SET total = 1, subtotal = 1 WHERE invoice_no = 'INV-T-1' $$, 'INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH');
SELECT pg_temp.expect_error(20, 'Item WO terkunci setelah Invoiced',
  $$ UPDATE work_order_items SET qty = 3 $$, 'WO_TERKUNCI');

INSERT INTO payments (id, branch_id, invoice_id, method, amount, recorded_by)
VALUES ('00000000-0000-0000-0000-000000000d11', '00000000-0000-0000-0000-000000000001',
        '00000000-0000-0000-0000-000000000c11', 'tunai', 100000, '00000000-0000-0000-0000-0000000000a1');
SELECT pg_temp.expect_ok(21, 'Pembayaran sebagian -> invoice Partially Paid',
  $$ (SELECT status::text || paid_amount FROM invoices WHERE invoice_no = 'INV-T-1') = 'partially_paid100000' $$);
SELECT pg_temp.expect_error(22, 'Pembayaran melebihi tagihan ditolak',
  $$ INSERT INTO payments (branch_id, invoice_id, method, amount)
     VALUES ('00000000-0000-0000-0000-000000000001','00000000-0000-0000-0000-000000000c11','transfer',300000) $$,
  'PEMBAYARAN_MELEBIHI_TAGIHAN');
INSERT INTO payments (branch_id, invoice_id, method, amount)
VALUES ('00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-000000000c11', 'qris', 290000);
SELECT pg_temp.expect_ok(23, 'Pelunasan -> invoice Paid (UAT-12)',
  $$ (SELECT status::text FROM invoices WHERE invoice_no = 'INV-T-1') = 'paid' $$);
UPDATE payments SET status = 'voided', void_reason = 'salah input' WHERE id = '00000000-0000-0000-0000-000000000d11';
SELECT pg_temp.expect_ok(24, 'Void pembayaran -> invoice dihitung ulang menjadi Partially Paid',
  $$ (SELECT status::text FROM invoices WHERE invoice_no = 'INV-T-1') = 'partially_paid' $$);

-- ---------- 25-28 Audit dan perlindungan data ----------
SELECT pg_temp.expect_ok(25, 'Audit log mencatat pembayaran dan stok',
  $$ (SELECT count(*) FROM audit_logs WHERE entity_type IN ('payments','stock_movements')) >= 3 $$);
SELECT pg_temp.expect_ok(26, 'Audit log memuat pelaku dan alasan',
  $$ (SELECT count(*) FROM audit_logs WHERE entity_type = 'payments' AND user_id IS NOT NULL AND reason = 'uji asap') >= 1 $$);
SELECT pg_temp.expect_error(27, 'Audit log tidak dapat dihapus',
  $$ DELETE FROM audit_logs $$, 'DATA_TIDAK_DAPAT_DIUBAH');
SELECT pg_temp.expect_error(28, 'Pelanggan bertransaksi tidak dapat dihapus (BR-13)',
  $$ DELETE FROM customers $$, 'HAPUS_DITOLAK');
SELECT pg_temp.expect_error(29, 'Aksi beralasan wajib tanpa alasan ditolak',
  $$ SELECT set_config('app.reason', '', true);
     UPDATE payments SET status = 'voided', void_reason = 'x' WHERE invoice_id = '00000000-0000-0000-0000-000000000c11' AND status = 'recorded' $$,
  'ALASAN_WAJIB');
SELECT pg_temp.expect_ok(30, 'Nomor dokumen berurutan per jenis',
  $$ fn_next_doc_no('00000000-0000-0000-0000-000000000001','WO') < fn_next_doc_no('00000000-0000-0000-0000-000000000001','WO') $$);

-- ---------- 31-32 Antrean persetujuan Owner ----------
INSERT INTO approval_requests (branch_id, request_type, entity_type, entity_id, payload, reason)
VALUES ('00000000-0000-0000-0000-000000000001', 'payment_void', 'payments', '00000000-0000-0000-0000-000000000d11', '{}', 'salah input');
SELECT pg_temp.expect_ok(31, 'Permintaan persetujuan Owner tersimpan berstatus Pending',
  $$ (SELECT count(*) FROM approval_requests WHERE status = 'pending' AND requested_by IS NOT NULL) = 1 $$);
SELECT pg_temp.expect_error(32, 'Permintaan tidak dapat Approved tanpa pemutus dan waktu',
  $$ UPDATE approval_requests SET status = 'approved' $$, 'violates check constraint');

-- ---------- Ringkasan ----------
SELECT no, uji, hasil FROM _result ORDER BY no;
SELECT count(*) FILTER (WHERE hasil = 'LULUS') AS lulus, count(*) FILTER (WHERE hasil <> 'LULUS') AS gagal FROM _result;

ROLLBACK;
