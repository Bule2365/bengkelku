-- =====================================================================
-- SISTEM MANAJEMEN BENGKEL - SEED AWAL (T2 v0.1)
-- Sumber: B4 Bagian 2-5 (peran, matriks hak akses, ambang) dan Bagian 6 (diagram status)
-- Jalankan SETELAH 01_schema.sql. Aman dijalankan ulang (idempoten).
-- Baris bertanda [USULAN T2] belum ada di B4 v0.1 dan masuk daftar perubahan v2.0.
-- =====================================================================
BEGIN;

-- ---------------------------------------------------------------------
-- 1. Cabang awal dan peran
-- ---------------------------------------------------------------------
INSERT INTO branches (id, name)
VALUES ('00000000-0000-0000-0000-000000000001', 'Bengkel (ganti nama saat instalasi)')
ON CONFLICT (id) DO NOTHING;

INSERT INTO roles (code, name, description) VALUES
 ('OWN', 'Owner / Administrator',  'Seluruh pengaturan, persetujuan, laporan, manajemen akun'),
 ('ADM', 'Admin / Service Advisor','Booking, pelanggan, check-in, estimasi, WO, komunikasi'),
 ('MEK', 'Mekanik',                'Inspeksi, pengerjaan, progres, pemakaian sparepart'),
 ('GDG', 'Petugas Gudang',         'Master sparepart, barang masuk, stok, opname'),
 ('KSR', 'Kasir',                  'Invoice, pembayaran'),
 ('PBL', 'Pembelian',              'Supplier, permintaan pembelian, PO (aktif Fase 3)')
ON CONFLICT (code) DO NOTHING;

-- ---------------------------------------------------------------------
-- 2. Matriks hak akses B4 Bagian 3
--    Aksi: L=view, B=create, U=update, H=delete(nonaktifkan), S=approve.
--    Tanda * pada aksi = dibatasi; kode pembatasan ada di kolom restriction.
-- ---------------------------------------------------------------------
CREATE TEMP TABLE _matrix (role_code text, resource text, actions text, restriction text, phase smallint DEFAULT 2) ON COMMIT DROP;
INSERT INTO _matrix (role_code, resource, actions, restriction, phase) VALUES
 ('OWN','account',          'L B U H',   NULL, 2),
 ('OWN','workshop_setting', 'L B U',     NULL, 2),
 ('ADM','workshop_setting', 'L',         NULL, 2),
 ('OWN','service_catalog',  'L B U H',   NULL, 2),
 ('ADM','service_catalog',  'L B U*',    'price_change_needs_owner', 2),
 ('MEK','service_catalog',  'L',         NULL, 2),
 ('KSR','service_catalog',  'L',         NULL, 2),
 ('OWN','customer',         'L B U H*',  'soft_delete_only', 2),
 ('ADM','customer',         'L B U',     NULL, 2),
 ('MEK','customer',         'L*',        'assigned_wo_name_vehicle_only', 2),
 ('KSR','customer',         'L',         NULL, 2),
 ('OWN','vehicle',          'L B U H*',  'soft_delete_only', 2),
 ('ADM','vehicle',          'L B U',     NULL, 2),
 ('MEK','vehicle',          'L',         NULL, 2),
 ('KSR','vehicle',          'L',         NULL, 2),
 ('OWN','booking',          'L B U S',   NULL, 2),
 ('ADM','booking',          'L B U S',   NULL, 2),
 ('MEK','booking',          'L',         NULL, 2),
 ('OWN','intake',           'L',         NULL, 2),
 ('ADM','intake',           'L B U',     NULL, 2),
 ('MEK','intake',           'L',         NULL, 2),
 ('OWN','inspection',       'L',         NULL, 2),
 ('ADM','inspection',       'L',         NULL, 2),
 ('MEK','inspection',       'L B U*',    'assigned_only', 2),
 ('OWN','estimate',         'L S',       NULL, 2),
 ('ADM','estimate',         'L B U S*',  'approved_only_via_revision', 2),
 ('MEK','estimate',         'L B U*',    'assigned_only_no_price_change', 2),
 ('KSR','estimate',         'L',         NULL, 2),
 ('OWN','work_order',       'L U S',     NULL, 2),
 ('ADM','work_order',       'L B U S*',  'approved_only_via_revision', 2),
 ('MEK','work_order',       'L U*',      'assigned_only', 2),
 ('GDG','work_order',       'L',         NULL, 2),
 ('KSR','work_order',       'L',         NULL, 2),
 ('OWN','part_usage',       'L',         NULL, 2),
 ('ADM','part_usage',       'L',         NULL, 2),
 ('MEK','part_usage',       'L B',       NULL, 2),
 ('GDG','part_usage',       'L S',       NULL, 2),
 ('OWN','quality_control',  'L',         NULL, 2),
 ('ADM','quality_control',  'L B',       NULL, 2),
 ('MEK','quality_control',  'L B*',      'tester_not_the_worker', 2),
 ('OWN','sparepart',        'L B U H',   NULL, 2),
 ('ADM','sparepart',        'L',         NULL, 2),
 ('MEK','sparepart',        'L',         NULL, 2),
 ('GDG','sparepart',        'L B U H',   NULL, 2),
 ('PBL','sparepart',        'L',         NULL, 3),
 ('OWN','purchase_price',   'L B U',     NULL, 2),
 ('GDG','purchase_price',   'L B U',     NULL, 2),
 ('PBL','purchase_price',   'L',         NULL, 3),
 ('OWN','stock_movement',   'L',         NULL, 2),
 ('ADM','stock_movement',   'L',         NULL, 2),
 ('GDG','stock_movement',   'L B',       NULL, 2),
 ('PBL','stock_movement',   'L',         NULL, 3),
 ('OWN','stock_adjustment', 'L S',       NULL, 2),
 ('GDG','stock_adjustment', 'L B',       NULL, 2),
 ('OWN','stock_opname',     'L S',       NULL, 2),
 ('GDG','stock_opname',     'L B U',     NULL, 2),
 ('OWN','goods_receipt',    'L',         NULL, 2),
 ('GDG','goods_receipt',    'L B U S',   NULL, 2),
 ('PBL','goods_receipt',    'L B',       NULL, 3),
 ('OWN','supplier',         'L B U H',   NULL, 2),
 ('GDG','supplier',         'L B U',     NULL, 2),
 ('PBL','supplier',         'L B U',     NULL, 3),
 ('OWN','purchase_order',   'L S',       NULL, 3),
 ('GDG','purchase_order',   'L B',       NULL, 3),
 ('PBL','purchase_order',   'L B U S*',  'approval_limited_by_value_D06', 3),
 ('OWN','invoice',          'L S*',      'approver_not_routine_input', 2),
 ('ADM','invoice',          'L',         NULL, 2),
 ('KSR','invoice',          'L B S*',    'cancel_needs_reason_and_owner_approval', 2),
 ('OWN','payment',          'L S*',      'approver_not_routine_input', 2),
 ('ADM','payment',          'L',         NULL, 2),
 ('KSR','payment',          'L B S*',    'void_needs_reason_and_owner_approval', 2),
 ('OWN','dashboard',        'L',         NULL, 2),
 ('ADM','dashboard',        'L*',        'widget_by_role', 2),
 ('MEK','dashboard',        'L*',        'widget_by_role', 2),
 ('GDG','dashboard',        'L*',        'widget_by_role', 2),
 ('KSR','dashboard',        'L*',        'widget_by_role', 2),
 ('OWN','report_revenue',   'L',         NULL, 2),
 ('KSR','report_revenue',   'L*',        'own_daily_cash_recap_only', 2),
 ('OWN','report_stock',     'L',         NULL, 2),
 ('GDG','report_stock',     'L',         NULL, 2),
 ('PBL','report_stock',     'L',         NULL, 3),
 ('OWN','audit_log',        'L',         NULL, 2);

CREATE TEMP TABLE _exp ON COMMIT DROP AS
SELECT m.role_code, m.resource, m.phase,
       CASE WHEN a LIKE '%*' THEN m.restriction END AS restriction,
       CASE replace(a, '*', '') WHEN 'L' THEN 'view' WHEN 'B' THEN 'create' WHEN 'U' THEN 'update'
                                WHEN 'H' THEN 'delete' WHEN 'S' THEN 'approve' END AS verb
  FROM _matrix m, unnest(string_to_array(m.actions, ' ')) AS a;

INSERT INTO permissions (code, description, phase)
SELECT resource || '.' || verb, resource || ' - ' || verb, min(phase)
  FROM _exp GROUP BY resource, verb
ON CONFLICT (code) DO NOTHING;

INSERT INTO role_permissions (role_id, permission_id, restriction)
SELECT r.id, p.id, e.restriction
  FROM _exp e
  JOIN roles r ON r.code = e.role_code
  JOIN permissions p ON p.code = e.resource || '.' || e.verb
ON CONFLICT (role_id, permission_id) DO UPDATE SET restriction = EXCLUDED.restriction;

-- ---------------------------------------------------------------------
-- 3. Aturan transisi status (B4 Bagian 6). SYS = dijalankan sistem.
-- ---------------------------------------------------------------------
DELETE FROM status_transitions;
INSERT INTO status_transitions (entity_type, from_status, to_status, allowed_roles, requires_reason, note) VALUES
-- Booking (B4 6.1)
('booking', NULL,          'pending',     '{ADM,SYS}',     false, 'Pelanggan mengajukan lewat web (SYS) atau admin'),
('booking', NULL,          'confirmed',   '{ADM}',         false, 'Admin menginput booking'),
('booking', 'pending',     'confirmed',   '{ADM}',         false, 'Konfirmasi admin'),
('booking', 'pending',     'cancelled',   '{ADM,SYS}',     true,  'Ditolak/dibatalkan atau kedaluwarsa otomatis'),
('booking', 'confirmed',   'rescheduled', '{ADM}',         false, NULL),
('booking', 'rescheduled', 'confirmed',   '{ADM}',         false, 'Jadwal baru tersimpan'),
('booking', 'confirmed',   'cancelled',   '{ADM}',         true,  NULL),
('booking', 'confirmed',   'checked_in',  '{ADM}',         false, 'Kendaraan datang'),
('booking', 'confirmed',   'no_show',     '{ADM}',         false, 'Lewat batas toleransi'),
-- Estimasi (B4 6.2)
('estimate', NULL,         'draft',       '{ADM,MEK}',     false, NULL),
('estimate', 'draft',      'sent',        '{ADM}',         false, 'Mencatat waktu dan kanal'),
('estimate', 'sent',       'approved',    '{ADM}',         false, 'Wajib ada catatan persetujuan (BR-01)'),
('estimate', 'sent',       'rejected',    '{ADM}',         true,  NULL),
('estimate', 'approved',   'superseded',  '{ADM}',         false, 'Revisi pekerjaan tambahan'),
('estimate', 'sent',       'superseded',  '{ADM}',         false, '[USULAN T2] Revisi sebelum pelanggan memutuskan'),
-- Work order (B4 6.3)
('work_order', NULL,                        'draft',                     '{ADM}',     false, 'Dibuat saat check-in [USULAN T2: dahulu setelah inspeksi]'),
('work_order', 'draft',                     'awaiting_approval',         '{ADM}',     false, 'Estimasi dikirim'),
('work_order', 'awaiting_approval',         'approved',                  '{ADM}',     false, 'Persetujuan tercatat (BR-01)'),
('work_order', 'awaiting_approval',         'cancelled',                 '{ADM,OWN}', true,  'Estimasi ditolak'),
('work_order', 'approved',                  'waiting_for_parts',         '{SYS,ADM}', false, 'Stok tersedia tidak cukup'),
('work_order', 'waiting_for_parts',         'in_progress',               '{GDG,ADM}', false, 'Sparepart tersedia'),
('work_order', 'approved',                  'in_progress',               '{MEK}',     false, 'Mekanik mulai kerja'),
('work_order', 'in_progress',               'waiting_for_parts',         '{SYS,ADM}', false, '[USULAN T2] Kekurangan sparepart saat pengerjaan/pekerjaan tambahan'),
('work_order', 'in_progress',               'pending_customer_decision', '{MEK,ADM}', false, 'Temuan tambahan'),
('work_order', 'pending_customer_decision', 'in_progress',               '{ADM}',     false, 'Revisi estimasi disetujui (BR-02)'),
('work_order', 'pending_customer_decision', 'cancelled',                 '{ADM,OWN}', true,  'Pelanggan menolak; lihat D-11'),
('work_order', 'in_progress',               'quality_control',           '{MEK}',     false, 'Semua item dikerjakan (BR-08)'),
('work_order', 'quality_control',           'in_progress',               '{ADM,MEK}', false, 'QC gagal'),
('work_order', 'quality_control',           'completed',                 '{ADM,MEK}', false, 'QC lulus'),
('work_order', 'completed',                 'invoiced',                  '{KSR}',     false, 'Invoice terbit'),
('work_order', 'invoiced',                  'closed',                    '{KSR,ADM}', false, 'Lunas dan kendaraan diserahkan'),
('work_order', 'draft',                     'cancelled',                 '{ADM,OWN}', true,  NULL),
('work_order', 'approved',                  'cancelled',                 '{ADM,OWN}', true,  NULL),
('work_order', 'waiting_for_parts',         'cancelled',                 '{ADM,OWN}', true,  NULL),
('work_order', 'in_progress',               'cancelled',                 '{ADM,OWN}', true,  NULL),
('work_order', 'invoiced',                  'completed',                 '{OWN}',     true,  'Invoice dibatalkan'),
-- Invoice (B4 6.4); transisi turunan dari pembayaran dijalankan SYS
('invoice', NULL,             'issued',         '{KSR}',     false, 'Terkunci (BR-10)'),
('invoice', 'issued',         'partially_paid', '{KSR,SYS}', false, NULL),
('invoice', 'issued',         'paid',           '{KSR,SYS}', false, NULL),
('invoice', 'partially_paid', 'paid',           '{KSR,SYS}', false, NULL),
('invoice', 'issued',         'cancelled',      '{KSR,OWN}', true,  'Butuh persetujuan Owner'),
('invoice', 'partially_paid', 'cancelled',      '{KSR,OWN}', true,  'Void pembayaran dahulu'),
('invoice', 'paid',           'partially_paid', '{SYS}',     false, '[USULAN T2] Pembayaran di-void, dihitung ulang'),
('invoice', 'paid',           'issued',         '{SYS}',     false, '[USULAN T2] Seluruh pembayaran di-void'),
('invoice', 'partially_paid', 'issued',         '{SYS}',     false, '[USULAN T2] Pembayaran di-void'),
-- Pembayaran (B4 6.5)
('payment', NULL,       'recorded', '{KSR}',     false, NULL),
('payment', 'recorded', 'voided',   '{KSR,OWN}', true,  'Butuh persetujuan Owner'),
-- Stock opname (B4 6.6)
('stock_opname', NULL,        'draft',     '{GDG}',     false, NULL),
('stock_opname', 'draft',     'counting',  '{GDG}',     false, NULL),
('stock_opname', 'counting',  'reviewed',  '{GDG}',     false, 'Semua hitungan terisi'),
('stock_opname', 'reviewed',  'posted',    '{OWN}',     false, 'Membuat mutasi penyesuaian'),
('stock_opname', 'draft',     'cancelled', '{GDG,OWN}', false, NULL),
('stock_opname', 'counting',  'cancelled', '{GDG,OWN}', false, NULL),
('stock_opname', 'reviewed',  'cancelled', '{GDG,OWN}', false, NULL);

-- ---------------------------------------------------------------------
-- 4. Pengaturan awal cabang (NILAI CONTOH - ditetapkan pemilik di Fase 1)
-- ---------------------------------------------------------------------
INSERT INTO workshop_settings (branch_id, key, value, description)
SELECT b.id, s.key, s.value::jsonb, s.description
  FROM branches b,
       (VALUES
         ('capacity.slot_minutes',            '60',   'Panjang slot (menit)'),
         ('capacity.max_per_slot',            '3',    'Maks kendaraan per slot; 0 = tanpa batas (D-05)'),
         ('booking.pending_expiry_minutes',   '1440', 'Pending tanpa konfirmasi otomatis dibatalkan (N-01: 24 jam)'),
         ('booking.noshow_tolerance_minutes', '30',   'Toleransi sebelum ditandai No-show'),
         ('approval.stock_adjustment_value',  '500000','Ambang nilai penyesuaian stok yang butuh Owner (rupiah)'),
         ('approval.opname_diff_percent',     '5',    'Ambang selisih opname (persen) yang butuh peninjauan Owner'),
         ('approval.invoice_discount_value',  '100000','Diskon di atas nilai ini butuh Owner (rupiah)'),
         ('tax.vat_percent',                  '0',    'PPN (persen); tetapkan setelah D-10'),
         ('costing.method',                   '"moving_average"', 'Metode HPP (D-09)')
       ) AS s(key, value, description)
ON CONFLICT (branch_id, key) DO NOTHING;

COMMIT;
