-- =====================================================================
-- UJI PERJALANAN (SPESIFIKASI YANG DAPAT DIEKSEKUSI) - T2 v0.1
-- Menjalankan urutan langkah di docs/04-model-data-dan-algoritma.md (A2..A14, A17) langsung ke database
-- untuk membuktikan bahwa algoritma yang dituliskan konsisten dengan trigger dan constraint.
-- Jalankan setelah 01_schema.sql dan 02_seed.sql:  psql -v ON_ERROR_STOP=1 -f 04_journey_test.sql
-- Semua data dibatalkan (ROLLBACK) di akhir.
-- =====================================================================
BEGIN;

CREATE TEMP TABLE _result (no int, uji text, hasil text);
CREATE FUNCTION pg_temp.chk(p_no int, p_uji text, p_ok boolean) RETURNS void LANGUAGE sql AS
$$ INSERT INTO _result VALUES (p_no, p_uji, CASE WHEN p_ok THEN 'LULUS' ELSE 'GAGAL' END) $$;

-- Pembantu: buat WO walk-in berstatus Draft (A4)
CREATE FUNCTION pg_temp.new_wo(p_branch uuid, p_cust uuid, p_veh uuid) RETURNS uuid LANGUAGE plpgsql AS $$
DECLARE v_in uuid := gen_random_uuid(); v_wo uuid := gen_random_uuid();
BEGIN
  INSERT INTO intakes (id, branch_id, customer_id, vehicle_id, odometer, complaint_note)
  VALUES (v_in, p_branch, p_cust, p_veh, 1000, 'uji');
  INSERT INTO work_orders (id, branch_id, wo_no, intake_id, customer_id, vehicle_id)
  VALUES (v_wo, p_branch, fn_next_doc_no(p_branch, 'WO'), v_in, p_cust, p_veh);
  RETURN v_wo;
END $$;

-- Pembantu: estimasi v1 satu item disetujui, WO Approved (A5 + A6 butir 1-2)
CREATE FUNCTION pg_temp.approve_wo(p_branch uuid, p_wo uuid, p_sparepart uuid, p_qty numeric, p_price bigint) RETURNS uuid
LANGUAGE plpgsql AS $$
DECLARE v_est uuid := gen_random_uuid(); v_type item_type := CASE WHEN p_sparepart IS NULL THEN 'jasa' ELSE 'barang' END;
BEGIN
  INSERT INTO estimates (id, branch_id, work_order_id) VALUES (v_est, p_branch, p_wo);
  INSERT INTO estimate_items (estimate_id, item_type, sparepart_id, description, qty, unit_price)
  VALUES (v_est, v_type, p_sparepart, 'Item uji', p_qty, p_price);
  UPDATE estimates SET status = 'sent', sent_at = now(), sent_channel = 'whatsapp' WHERE id = v_est;
  UPDATE work_orders SET status = 'awaiting_approval' WHERE id = p_wo;
  INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at)
  VALUES (v_est, 'approved', 'Pelanggan Uji', 'whatsapp', now());
  UPDATE estimates SET status = 'approved' WHERE id = v_est;
  INSERT INTO work_order_items (branch_id, work_order_id, item_type, sparepart_id, description, qty, unit_price, cost_price)
  VALUES (p_branch, p_wo, v_type, p_sparepart, 'Item uji', p_qty, p_price, 0);
  UPDATE work_orders SET status = 'approved' WHERE id = p_wo;
  RETURN v_est;
END $$;

-- Pembantu: WO In Progress sampai Completed dengan QC lulus
CREATE FUNCTION pg_temp.finish_wo(p_wo uuid) RETURNS void LANGUAGE plpgsql AS $$
BEGIN
  UPDATE work_order_items SET is_done = true, done_at = now() WHERE work_order_id = p_wo;
  UPDATE work_orders SET status = 'quality_control' WHERE id = p_wo;
  UPDATE work_orders SET qc_result = 'pass', status = 'completed', completed_at = now() WHERE id = p_wo;
END $$;

DO $$
DECLARE
  br   uuid := '00000000-0000-0000-0000-000000000001';
  u    uuid := gen_random_uuid();
  cust uuid := gen_random_uuid();
  veh  uuid := gen_random_uuid();
  svc  uuid := gen_random_uuid();
  s1   uuid := gen_random_uuid();
  s2   uuid := gen_random_uuid();
  bk uuid := gen_random_uuid(); intk uuid := gen_random_uuid(); wo uuid := gen_random_uuid();
  est uuid := gen_random_uuid(); e_jasa uuid; e_s1 uuid; e_s2 uuid;
  w_jasa uuid := gen_random_uuid(); w_s1 uuid := gen_random_uuid(); w_s2 uuid := gen_random_uuid();
  r1 uuid := gen_random_uuid(); r2 uuid := gen_random_uuid(); r1b uuid;
  mv uuid; pi uuid; inv uuid := gen_random_uuid(); pay1 uuid := gen_random_uuid();
  wo2 uuid; est1 uuid; est2 uuid; est3 uuid; wo3 uuid; wo4 uuid; wo5 uuid; inv5 uuid := gen_random_uuid(); pay5 uuid := gen_random_uuid();
  woi4 uuid; opn uuid := gen_random_uuid(); n int; v numeric; sub bigint; tx bigint; tot bigint;
BEGIN
  -- ---------- Data dasar ----------
  INSERT INTO users (id, branch_id, username, password_hash, full_name) VALUES (u, br, 'owner', 'x', 'Owner Uji');
  PERFORM set_config('app.user_id', u::text, true);
  PERFORM set_config('app.reason', '', true);
  UPDATE workshop_settings SET value = '2'  WHERE branch_id = br AND key = 'capacity.max_per_slot';
  UPDATE workshop_settings SET value = '10' WHERE branch_id = br AND key = 'tax.vat_percent';
  INSERT INTO services (id, branch_id, code, name, default_duration_min, default_price) VALUES (svc, br, 'AC', 'Servis AC', 90, 150000);
  INSERT INTO spareparts (id, branch_id, sku, name, cost_price, sell_price) VALUES
    (s1, br, 'S1', 'Freon', 90000, 120000), (s2, br, 'S2', 'Filter kabin', 50000, 80000);
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id) VALUES
    (br, s1, 'opening', 1, 5, 90000, 'opening_import', gen_random_uuid()),
    (br, s2, 'opening', 1, 1, 50000, 'opening_import', gen_random_uuid());

  -- =========== J1: perjalanan utama dengan kekurangan stok ===========
  -- A2 booking publik Pending tanpa pelanggan/kendaraan
  INSERT INTO bookings (id, branch_id, booking_no, scheduled_start, scheduled_end, status, source,
                        contact_name, contact_phone, contact_vehicle, expires_at, consent_at)
  VALUES (bk, br, fn_next_doc_no(br, 'BKG'), '2026-12-21 02:00+00', '2026-12-21 03:00+00', 'pending', 'web',
          'Budi', '6281234567890', 'Avanza B1234XYZ', now() + interval '24 hours', now());
  INSERT INTO booking_services (booking_id, service_id) VALUES (bk, svc);
  PERFORM pg_temp.chk(1, 'A2 booking Pending tanpa pelanggan dan kendaraan diterima',
    (SELECT status = 'pending' AND customer_id IS NULL AND vehicle_id IS NULL FROM bookings WHERE id = bk));

  -- A3 konfirmasi: buat pelanggan dan kendaraan, lalu Confirmed
  INSERT INTO customers (id, branch_id, name, phone, consent_at) VALUES (cust, br, 'Budi', '6281234567890', now());
  INSERT INTO vehicles (id, branch_id, customer_id, plate_number, brand, model, vehicle_type)
  VALUES (veh, br, cust, 'B1234XYZ', 'Toyota', 'Avanza', 'mobil');
  UPDATE bookings SET customer_id = cust, vehicle_id = veh, status = 'confirmed' WHERE id = bk;
  PERFORM pg_temp.chk(2, 'A3 konfirmasi Pending -> Confirmed dengan identitas lengkap',
    (SELECT status = 'confirmed' FROM bookings WHERE id = bk));

  -- A4 check-in: intake, booking Checked-in, WO Draft, kilometer kendaraan
  INSERT INTO intakes (id, branch_id, booking_id, customer_id, vehicle_id, odometer, complaint_note)
  VALUES (intk, br, bk, cust, veh, 84200, 'AC kurang dingin');
  UPDATE bookings SET status = 'checked_in' WHERE id = bk;
  INSERT INTO work_orders (id, branch_id, wo_no, intake_id, customer_id, vehicle_id)
  VALUES (wo, br, fn_next_doc_no(br, 'WO'), intk, cust, veh);
  UPDATE vehicles SET last_odometer = 84200 WHERE id = veh;
  PERFORM pg_temp.chk(3, 'A4 check-in menghasilkan intake dan WO Draft',
    (SELECT w.status = 'draft' AND b.status = 'checked_in' FROM work_orders w, bookings b WHERE w.id = wo AND b.id = bk));
  INSERT INTO inspections (branch_id, work_order_id, checklist, finding_note)
  VALUES (br, wo, '[{"item":"AC","hasil":"perlu isi freon"}]', 'Freon kurang');

  -- A5 estimasi v1: jasa + 2 sparepart, kirim, persetujuan
  INSERT INTO estimates (id, branch_id, work_order_id) VALUES (est, br, wo);
  INSERT INTO estimate_items (estimate_id, item_type, service_id, description, qty, unit_price) VALUES (est, 'jasa', svc, 'Servis AC', 1, 150000);
  INSERT INTO estimate_items (estimate_id, item_type, sparepart_id, description, qty, unit_price) VALUES (est, 'barang', s1, 'Freon', 2, 120000);
  INSERT INTO estimate_items (estimate_id, item_type, sparepart_id, description, qty, unit_price) VALUES (est, 'barang', s2, 'Filter kabin', 3, 80000);
  PERFORM pg_temp.chk(4, 'A5 total estimasi dihitung otomatis (630.000)', (SELECT total = 630000 FROM estimates WHERE id = est));
  UPDATE estimates SET status = 'sent', sent_at = now(), sent_channel = 'whatsapp' WHERE id = est;
  UPDATE work_orders SET status = 'awaiting_approval' WHERE id = wo;
  INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at, recorded_by)
  VALUES (est, 'approved', 'Budi', 'whatsapp', now(), u);
  UPDATE estimates SET status = 'approved' WHERE id = est;

  -- A6 sinkron item WO, WO Approved, reservasi parsial, WO Waiting for Parts
  INSERT INTO work_order_items (id, branch_id, work_order_id, item_type, service_id, description, qty, unit_price, cost_price)
  VALUES (w_jasa, br, wo, 'jasa', svc, 'Servis AC', 1, 150000, 0);
  INSERT INTO work_order_items (id, branch_id, work_order_id, item_type, sparepart_id, description, qty, unit_price, cost_price)
  VALUES (w_s1, br, wo, 'barang', s1, 'Freon', 2, 120000, 90000), (w_s2, br, wo, 'barang', s2, 'Filter kabin', 3, 80000, 50000);
  UPDATE work_orders SET status = 'approved' WHERE id = wo;
  INSERT INTO stock_reservations (id, branch_id, sparepart_id, work_order_item_id, qty) VALUES (r1, br, s1, w_s1, 2);
  INSERT INTO stock_reservations (id, branch_id, sparepart_id, work_order_item_id, qty) VALUES (r2, br, s2, w_s2, 1);   -- parsial: hanya 1 tersedia
  PERFORM pg_temp.chk(5, 'A6 reservasi parsial: kekurangan Filter kabin = 2 muncul di v_stock_shortage',
    (SELECT shortage = 2 FROM v_stock_shortage WHERE work_order_id = wo AND sparepart_id = s2));
  UPDATE work_orders SET status = 'waiting_for_parts' WHERE id = wo;

  -- A8 barang masuk: mutasi receipt, HPP rata-rata bergerak, lengkapi reservasi, lanjutkan WO
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id)
  VALUES (br, s2, 'receipt', 1, 10, 60000, 'goods_receipt', gen_random_uuid());
  UPDATE spareparts SET cost_price = round((1 * 50000 + 10 * 60000)::numeric / 11) WHERE id = s2;
  PERFORM pg_temp.chk(6, 'A8 HPP rata-rata bergerak (50.000 x1 + 60.000 x10) / 11 = 59.091',
    (SELECT cost_price = 59091 FROM spareparts WHERE id = s2));
  UPDATE stock_reservations SET qty = 3 WHERE id = r2;
  PERFORM pg_temp.chk(7, 'A8 setelah barang masuk reservasi lengkap dan kekurangan hilang',
    (SELECT count(*) = 0 FROM v_stock_shortage WHERE work_order_id = wo));
  UPDATE work_orders SET status = 'in_progress', started_at = now() WHERE id = wo;
  PERFORM pg_temp.chk(8, 'WO Waiting for Parts -> In Progress', (SELECT status = 'in_progress' FROM work_orders WHERE id = wo));

  -- A7 pemakaian: Mekanik minta, Gudang konfirmasi -> mutasi keluar, reservasi berkurang atau Consumed
  pi := gen_random_uuid();
  INSERT INTO part_issues (id, branch_id, work_order_item_id, sparepart_id, qty) VALUES (pi, br, w_s1, s1, 2);
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id)
  VALUES (br, s1, 'wo_usage', -1, 2, 90000, 'work_order', wo) RETURNING id INTO mv;
  UPDATE part_issues SET status = 'confirmed', movement_id = mv, confirmed_by = u, confirmed_at = now() WHERE id = pi;
  UPDATE stock_reservations SET status = 'consumed' WHERE id = r1;
  pi := gen_random_uuid();
  INSERT INTO part_issues (id, branch_id, work_order_item_id, sparepart_id, qty) VALUES (pi, br, w_s2, s2, 2);
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id)
  VALUES (br, s2, 'wo_usage', -1, 2, 59091, 'work_order', wo) RETURNING id INTO mv;
  UPDATE part_issues SET status = 'confirmed', movement_id = mv, confirmed_by = u, confirmed_at = now() WHERE id = pi;
  UPDATE stock_reservations SET qty = 1 WHERE id = r2;                       -- sisa reservasi setelah 2 dikeluarkan
  pi := gen_random_uuid();
  INSERT INTO part_issues (id, branch_id, work_order_item_id, sparepart_id, qty) VALUES (pi, br, w_s2, s2, 1);
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id)
  VALUES (br, s2, 'wo_usage', -1, 1, 59091, 'work_order', wo) RETURNING id INTO mv;
  UPDATE part_issues SET status = 'confirmed', movement_id = mv, confirmed_by = u, confirmed_at = now() WHERE id = pi;
  UPDATE stock_reservations SET status = 'consumed' WHERE id = r2;
  PERFORM pg_temp.chk(9, 'A7 stok fisik setelah pemakaian: Freon 3, Filter kabin 8; tidak ada reservasi aktif',
    (SELECT (SELECT on_hand FROM v_stock_balance WHERE sparepart_id = s1) = 3
        AND (SELECT on_hand FROM v_stock_balance WHERE sparepart_id = s2) = 8
        AND (SELECT count(*) FROM stock_reservations WHERE status = 'active') = 0));
  BEGIN
    INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id)
    VALUES (br, s2, 'wo_usage', -1, 9, 59091, 'work_order', wo);
    PERFORM pg_temp.chk(10, 'Pengeluaran melebihi stok fisik ditolak', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(10, 'Pengeluaran melebihi stok fisik ditolak', SQLERRM LIKE '%STOK_TIDAK_CUKUP%');
  END;

  -- A10 item selesai, QC, Completed
  PERFORM pg_temp.finish_wo(wo);
  PERFORM pg_temp.chk(11, 'A10 QC lulus -> Completed', (SELECT status = 'completed' AND qc_result = 'pass' FROM work_orders WHERE id = wo));

  -- A11 invoice dari item WO + pajak (10 persen untuk uji), WO Invoiced
  SELECT sum(line_total) INTO sub FROM work_order_items WHERE work_order_id = wo;
  tx := round((sub - 0) * 10 / 100.0);
  tot := sub - 0 + tx;
  INSERT INTO invoices (id, branch_id, invoice_no, work_order_id, customer_id, subtotal, discount, tax, total)
  VALUES (inv, br, fn_next_doc_no(br, 'INV'), wo, cust, sub, 0, tx, tot);
  INSERT INTO invoice_items (invoice_id, work_order_item_id, description, qty, unit_price)
  SELECT inv, id, description, qty, unit_price FROM work_order_items WHERE work_order_id = wo;
  UPDATE work_orders SET status = 'invoiced' WHERE id = wo;
  PERFORM pg_temp.chk(12, 'A11 invoice: subtotal 630.000, pajak 63.000, total 693.000',
    (SELECT subtotal = 630000 AND tax = 63000 AND total = 693000 FROM invoices WHERE id = inv));

  -- A12 pembayaran sebagian, melebihi, lunas; penyerahan; WO Closed
  INSERT INTO payments (id, branch_id, invoice_id, method, amount, recorded_by) VALUES (pay1, br, inv, 'tunai', 300000, u);
  PERFORM pg_temp.chk(13, 'A12 pembayaran sebagian -> Partially Paid',
    (SELECT status = 'partially_paid' AND paid_amount = 300000 FROM invoices WHERE id = inv));
  BEGIN
    INSERT INTO payments (branch_id, invoice_id, method, amount) VALUES (br, inv, 'qris', 500000);
    PERFORM pg_temp.chk(14, 'Pembayaran melebihi sisa ditolak', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(14, 'Pembayaran melebihi sisa ditolak', SQLERRM LIKE '%PEMBAYARAN_MELEBIHI_TAGIHAN%');
  END;
  INSERT INTO payments (branch_id, invoice_id, method, amount) VALUES (br, inv, 'qris', 393000);
  PERFORM pg_temp.chk(15, 'A12 pelunasan -> Paid', (SELECT status = 'paid' FROM invoices WHERE id = inv));
  UPDATE work_orders SET delivered_at = now(), delivered_to = 'Budi', delivered_odometer = 84210, status = 'closed' WHERE id = wo;
  PERFORM pg_temp.chk(16, 'WO Closed dan riwayat status lengkap (9 baris)',
    (SELECT status = 'closed' FROM work_orders WHERE id = wo)
    AND (SELECT count(*) FROM status_history WHERE entity_type = 'work_order' AND entity_id = wo) = 9);

  -- =========== J2: revisi estimasi (pekerjaan tambahan) ===========
  wo2 := pg_temp.new_wo(br, cust, veh);
  est1 := pg_temp.approve_wo(br, wo2, NULL, 1, 150000);
  UPDATE work_orders SET status = 'in_progress', started_at = now() WHERE id = wo2;
  UPDATE work_orders SET status = 'pending_customer_decision' WHERE id = wo2;
  est2 := gen_random_uuid();
  INSERT INTO estimates (id, branch_id, work_order_id, version) VALUES (est2, br, wo2, 2);          -- v1 tetap approved
  INSERT INTO estimate_items (estimate_id, item_type, description, qty, unit_price) VALUES (est2, 'jasa', 'Item uji', 1, 150000);
  INSERT INTO estimate_items (estimate_id, item_type, description, qty, unit_price) VALUES (est2, 'jasa', 'Ganti kampas rem', 1, 200000);
  UPDATE estimates SET status = 'sent', sent_at = now(), sent_channel = 'telepon' WHERE id = est2;
  INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at) VALUES (est2, 'approved', 'Budi', 'telepon', now());
  BEGIN
    UPDATE estimates SET status = 'approved' WHERE id = est2;          -- salah urutan: v1 masih approved
    PERFORM pg_temp.chk(17, 'Revisi tidak dapat Approved sebelum versi lama Superseded', false);
  EXCEPTION WHEN unique_violation THEN
    PERFORM pg_temp.chk(17, 'Revisi tidak dapat Approved sebelum versi lama Superseded (indeks satu approved)', true);
  END;
  UPDATE estimates SET status = 'superseded' WHERE id = est1;          -- urutan benar sesuai docs/04 A5
  UPDATE estimates SET status = 'approved' WHERE id = est2;
  INSERT INTO work_order_items (branch_id, work_order_id, item_type, description, qty, unit_price, is_additional)
  VALUES (br, wo2, 'jasa', 'Ganti kampas rem', 1, 200000, true);
  UPDATE work_orders SET status = 'in_progress' WHERE id = wo2;
  PERFORM pg_temp.chk(18, 'Revisi disetujui: v1 Superseded, v2 Approved, WO kembali In Progress, item tambahan tercatat',
    (SELECT status = 'superseded' FROM estimates WHERE id = est1) AND (SELECT status = 'approved' FROM estimates WHERE id = est2)
    AND (SELECT status = 'in_progress' FROM work_orders WHERE id = wo2)
    AND (SELECT count(*) = 1 FROM work_order_items WHERE work_order_id = wo2 AND is_additional));

  -- revisi kedua ditolak: v2 tetap berlaku, WO lanjut
  UPDATE work_orders SET status = 'pending_customer_decision' WHERE id = wo2;
  est3 := gen_random_uuid();
  INSERT INTO estimates (id, branch_id, work_order_id, version) VALUES (est3, br, wo2, 3);
  INSERT INTO estimate_items (estimate_id, item_type, description, qty, unit_price) VALUES (est3, 'jasa', 'Tambahan lagi', 1, 50000);
  UPDATE estimates SET status = 'sent', sent_at = now(), sent_channel = 'lisan' WHERE id = est3;
  INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at, note) VALUES (est3, 'rejected', 'Budi', 'lisan', now(), 'tidak jadi');
  PERFORM set_config('app.reason', 'pelanggan menolak tambahan', true);
  UPDATE estimates SET status = 'rejected' WHERE id = est3;
  PERFORM set_config('app.reason', '', true);
  UPDATE work_orders SET status = 'in_progress' WHERE id = wo2;
  PERFORM pg_temp.chk(19, 'Revisi ditolak: v2 tetap Approved dan WO kembali In Progress',
    (SELECT status = 'approved' FROM estimates WHERE id = est2) AND (SELECT status = 'in_progress' FROM work_orders WHERE id = wo2));
  PERFORM set_config('app.reason', 'dibatalkan pelanggan', true);
  UPDATE work_orders SET status = 'cancelled', cancel_reason = 'dibatalkan pelanggan' WHERE id = wo2;
  PERFORM set_config('app.reason', '', true);
  PERFORM pg_temp.chk(20, 'Pembatalan WO In Progress dengan alasan', (SELECT status = 'cancelled' FROM work_orders WHERE id = wo2));

  -- =========== J3: estimasi awal ditolak ===========
  wo3 := pg_temp.new_wo(br, cust, veh);
  est1 := gen_random_uuid();
  INSERT INTO estimates (id, branch_id, work_order_id) VALUES (est1, br, wo3);
  INSERT INTO estimate_items (estimate_id, item_type, description, qty, unit_price) VALUES (est1, 'jasa', 'Servis', 1, 500000);
  UPDATE estimates SET status = 'sent', sent_at = now(), sent_channel = 'whatsapp' WHERE id = est1;
  UPDATE work_orders SET status = 'awaiting_approval' WHERE id = wo3;
  INSERT INTO approvals (estimate_id, decision, decided_by_name, channel, decided_at) VALUES (est1, 'rejected', 'Budi', 'whatsapp', now());
  PERFORM set_config('app.reason', 'terlalu mahal', true);
  UPDATE estimates SET status = 'rejected' WHERE id = est1;
  UPDATE work_orders SET status = 'cancelled', cancel_reason = 'estimasi ditolak' WHERE id = wo3;
  PERFORM set_config('app.reason', '', true);
  PERFORM pg_temp.chk(21, 'Estimasi awal ditolak: estimasi Rejected dan WO Cancelled',
    (SELECT status = 'rejected' FROM estimates WHERE id = est1) AND (SELECT status = 'cancelled' FROM work_orders WHERE id = wo3));
  -- Dihidupkan kembali ke Approved ditolak (kode galat bergantung urutan trigger: PERSETUJUAN_WAJIB lebih dulu);
  -- ke In Progress ditolak oleh mesin status. Yang penting: keduanya ditolak.
  BEGIN
    UPDATE work_orders SET status = 'approved' WHERE id = wo3;
    PERFORM pg_temp.chk(22, 'WO Cancelled tidak dapat dihidupkan kembali ke Approved', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(22, 'WO Cancelled tidak dapat dihidupkan kembali ke Approved',
      SQLERRM LIKE '%PERSETUJUAN_WAJIB%' OR SQLERRM LIKE '%TRANSISI_STATUS_DITOLAK%');
  END;
  BEGIN
    UPDATE work_orders SET status = 'in_progress' WHERE id = wo3;
    PERFORM pg_temp.chk(35, 'WO Cancelled tidak dapat kembali In Progress (mesin status)', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(35, 'WO Cancelled tidak dapat kembali In Progress (mesin status)', SQLERRM LIKE '%TRANSISI_STATUS_DITOLAK%');
  END;

  -- =========== J4: pembatalan WO melepas reservasi ===========
  wo4 := pg_temp.new_wo(br, cust, veh);
  PERFORM pg_temp.approve_wo(br, wo4, s1, 1, 120000);
  SELECT id INTO woi4 FROM work_order_items WHERE work_order_id = wo4;
  INSERT INTO stock_reservations (branch_id, sparepart_id, work_order_item_id, qty) VALUES (br, s1, woi4, 1);
  SELECT available INTO v FROM v_stock_balance WHERE sparepart_id = s1;
  PERFORM pg_temp.chk(23, 'Reservasi mengurangi stok tersedia (Freon 3 fisik, 1 direservasi = 2 tersedia)', v = 2);
  PERFORM set_config('app.reason', 'batal', true);
  UPDATE work_orders SET status = 'cancelled', cancel_reason = 'batal' WHERE id = wo4;
  PERFORM set_config('app.reason', '', true);
  UPDATE stock_reservations SET status = 'released' WHERE work_order_item_id = woi4 AND status = 'active';
  SELECT available INTO v FROM v_stock_balance WHERE sparepart_id = s1;
  PERFORM pg_temp.chk(24, 'Pembatalan WO melepas reservasi: tersedia kembali 3', v = 3);

  -- =========== J5: koreksi invoice (void pembayaran, batal, terbit ulang) ===========
  wo5 := pg_temp.new_wo(br, cust, veh);
  PERFORM pg_temp.approve_wo(br, wo5, NULL, 1, 100000);
  UPDATE work_orders SET status = 'in_progress', started_at = now() WHERE id = wo5;
  PERFORM pg_temp.finish_wo(wo5);
  INSERT INTO invoices (id, branch_id, invoice_no, work_order_id, customer_id, subtotal, total)
  VALUES (inv5, br, fn_next_doc_no(br, 'INV'), wo5, cust, 100000, 100000);
  UPDATE work_orders SET status = 'invoiced' WHERE id = wo5;
  INSERT INTO payments (id, branch_id, invoice_id, method, amount) VALUES (pay5, br, inv5, 'tunai', 40000);
  PERFORM set_config('app.reason', 'koreksi', true);
  BEGIN
    UPDATE invoices SET status = 'cancelled', cancel_reason = 'koreksi' WHERE id = inv5;
    PERFORM pg_temp.chk(25, 'Invoice dengan pembayaran tidak dapat dibatalkan sebelum void', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(25, 'Invoice dengan pembayaran tidak dapat dibatalkan sebelum void', SQLERRM LIKE '%PEMBAYARAN_MASIH_ADA%');
  END;
  UPDATE payments SET status = 'voided', void_reason = 'salah input', voided_by = u WHERE id = pay5;
  PERFORM pg_temp.chk(26, 'Void pembayaran: invoice kembali Issued dengan paid_amount 0',
    (SELECT status = 'issued' AND paid_amount = 0 FROM invoices WHERE id = inv5));
  UPDATE invoices SET status = 'cancelled', cancel_reason = 'koreksi' WHERE id = inv5;
  UPDATE work_orders SET status = 'completed' WHERE id = wo5;           -- invoiced -> completed (OWN, alasan)
  INSERT INTO invoices (branch_id, invoice_no, work_order_id, customer_id, subtotal, total)
  VALUES (br, fn_next_doc_no(br, 'INV'), wo5, cust, 100000, 100000);   -- terbit ulang diizinkan
  UPDATE work_orders SET status = 'invoiced' WHERE id = wo5;
  PERFORM set_config('app.reason', '', true);
  PERFORM pg_temp.chk(27, 'Batal invoice lalu terbit ulang; hanya satu invoice aktif per WO',
    (SELECT count(*) = 1 FROM invoices WHERE work_order_id = wo5 AND status <> 'cancelled')
    AND (SELECT count(*) = 2 FROM invoices WHERE work_order_id = wo5));

  -- =========== J6: Pending kedaluwarsa melepas kapasitas ===========
  UPDATE workshop_settings SET value = '1' WHERE branch_id = br AND key = 'capacity.max_per_slot';
  INSERT INTO bookings (branch_id, booking_no, scheduled_start, scheduled_end, status, source, contact_name, contact_phone, expires_at)
  VALUES (br, fn_next_doc_no(br, 'BKG'), '2026-12-22 02:00+00', '2026-12-22 03:00+00', 'pending', 'web', 'Sari', '6281300000001', now() - interval '1 minute');
  INSERT INTO bookings (branch_id, booking_no, customer_id, vehicle_id, scheduled_start, scheduled_end, status, source)
  VALUES (br, fn_next_doc_no(br, 'BKG'), cust, veh, '2026-12-22 02:00+00', '2026-12-22 03:00+00', 'confirmed', 'admin');
  PERFORM pg_temp.chk(28, 'Pending yang sudah kedaluwarsa tidak menghitung kapasitas (booking baru diterima pada slot kapasitas 1)',
    (SELECT count(*) = 2 FROM bookings WHERE scheduled_start = '2026-12-22 02:00+00'));
  PERFORM set_config('app.user_id', '', true);                          -- tindakan sistem (penjadwal)
  PERFORM set_config('app.reason', 'Kedaluwarsa tanpa konfirmasi', true);
  UPDATE bookings SET status = 'cancelled', cancel_reason = 'Kedaluwarsa tanpa konfirmasi'
   WHERE status = 'pending' AND expires_at < now();
  PERFORM set_config('app.user_id', u::text, true);
  PERFORM set_config('app.reason', '', true);
  PERFORM pg_temp.chk(29, 'Penjadwal membatalkan Pending kedaluwarsa tanpa pengguna (changed_by kosong)',
    (SELECT count(*) = 1 FROM status_history WHERE entity_type = 'booking' AND to_status = 'cancelled' AND changed_by IS NULL));

  -- =========== J7: stock opname dengan snapshot ===========
  INSERT INTO stock_opnames (id, branch_id, opname_no) VALUES (opn, br, fn_next_doc_no(br, 'OPN'));
  UPDATE stock_opnames SET status = 'counting' WHERE id = opn;
  INSERT INTO stock_opname_items (opname_id, sparepart_id, system_qty, counted_qty, reason)
  SELECT opn, s1, on_hand, on_hand - 1, 'selisih hitung' FROM v_stock_balance WHERE sparepart_id = s1;
  UPDATE stock_opnames SET status = 'reviewed' WHERE id = opn;
  BEGIN
    UPDATE stock_opnames SET status = 'draft' WHERE id = opn;
    PERFORM pg_temp.chk(30, 'Opname tidak dapat mundur ke Draft', false);
  EXCEPTION WHEN OTHERS THEN
    PERFORM pg_temp.chk(30, 'Opname tidak dapat mundur ke Draft', SQLERRM LIKE '%TRANSISI_STATUS_DITOLAK%');
  END;
  UPDATE stock_opnames SET status = 'posted', posted_by = u, posted_at = now() WHERE id = opn;
  INSERT INTO stock_movements (branch_id, sparepart_id, movement_type, direction, qty, unit_cost, ref_type, ref_id, reason, approved_by)
  SELECT br, sparepart_id, 'adjustment', CASE WHEN diff_qty < 0 THEN -1 ELSE 1 END, abs(diff_qty), 90000, 'stock_opname', opn, reason, u
    FROM stock_opname_items WHERE opname_id = opn AND diff_qty <> 0;
  SELECT on_hand INTO v FROM v_stock_balance WHERE sparepart_id = s1;
  PERFORM pg_temp.chk(31, 'Posting opname membuat mutasi penyesuaian terhadap snapshot (Freon 3 -> 2)', v = 2);

  -- =========== J8: antrean persetujuan Owner ===========
  INSERT INTO approval_requests (branch_id, request_type, entity_type, entity_id, payload, reason)
  VALUES (br, 'payment_void', 'payments', pay5, '{}', 'salah input');
  UPDATE approval_requests SET status = 'approved', decided_by = u, decided_at = now(), decision_note = 'ok' WHERE entity_id = pay5;
  PERFORM pg_temp.chk(32, 'Permintaan persetujuan Owner diputuskan dengan pemutus dan waktu',
    (SELECT status = 'approved' AND decided_by = u FROM approval_requests WHERE entity_id = pay5));

  -- ---------- Konsistensi akhir ----------
  SELECT count(*) INTO n FROM stock_movements m
   WHERE m.direction = -1
     AND (SELECT COALESCE(sum(direction * qty), 0) FROM stock_movements x WHERE x.sparepart_id = m.sparepart_id) < 0;
  PERFORM pg_temp.chk(33, 'Tidak ada stok fisik negatif di akhir perjalanan', n = 0);
  PERFORM pg_temp.chk(34, 'Audit log terisi untuk WO, pembayaran, invoice, dan stok',
    (SELECT count(DISTINCT entity_type) >= 4 FROM audit_logs WHERE entity_type IN ('work_orders','payments','invoices','stock_movements')));
END $$;

SELECT no, uji, hasil FROM _result ORDER BY no;
SELECT count(*) FILTER (WHERE hasil = 'LULUS') AS lulus, count(*) FILTER (WHERE hasil <> 'LULUS') AS gagal FROM _result;

ROLLBACK;
