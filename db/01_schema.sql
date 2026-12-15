-- =====================================================================
-- SISTEM MANAJEMEN BENGKEL - SKEMA POSTGRESQL (MVP) - T2 v0.1
-- Dasar: B3 SRS, B4 RBAC dan Diagram Status, B5 Model Data, T1 Desain UX
-- Jalankan: psql -v ON_ERROR_STOP=1 -f 01_schema.sql
-- Konvensi sesi aplikasi (diset per transaksi oleh lapisan aplikasi):
--   SET LOCAL app.user_id = '<uuid pengguna>';
--   SET LOCAL app.reason  = '<alasan, bila aksi mewajibkan>';
--   SET LOCAL app.ip      = '<alamat ip>';
-- =====================================================================
BEGIN;

CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- ---------------------------------------------------------------------
-- 1. TIPE ENUM
-- ---------------------------------------------------------------------
CREATE TYPE vehicle_type       AS ENUM ('mobil','motor','lainnya');
CREATE TYPE booking_status     AS ENUM ('pending','confirmed','rescheduled','cancelled','checked_in','no_show');
CREATE TYPE booking_source     AS ENUM ('web','admin','telepon','whatsapp');
CREATE TYPE estimate_status    AS ENUM ('draft','sent','approved','rejected','superseded');
CREATE TYPE wo_status          AS ENUM ('draft','awaiting_approval','approved','waiting_for_parts','in_progress',
                                        'pending_customer_decision','quality_control','completed','invoiced','closed','cancelled');
CREATE TYPE item_type          AS ENUM ('jasa','barang');
CREATE TYPE approval_channel   AS ENUM ('lisan','whatsapp','telepon','tertulis');
CREATE TYPE approval_decision  AS ENUM ('approved','rejected');
CREATE TYPE qc_result          AS ENUM ('pass','fail');
CREATE TYPE complaint_status   AS ENUM ('open','in_progress','resolved','rejected');
CREATE TYPE movement_type      AS ENUM ('opening','receipt','wo_usage','supplier_return','customer_return','adjustment');
CREATE TYPE reservation_status AS ENUM ('active','consumed','released');
CREATE TYPE issue_status       AS ENUM ('requested','confirmed','rejected');
CREATE TYPE receipt_status     AS ENUM ('draft','confirmed','cancelled');
CREATE TYPE opname_status      AS ENUM ('draft','counting','reviewed','posted','cancelled');
CREATE TYPE invoice_status     AS ENUM ('issued','partially_paid','paid','cancelled');
CREATE TYPE payment_method     AS ENUM ('tunai','transfer','qris','lainnya');
CREATE TYPE payment_status     AS ENUM ('recorded','voided');
CREATE TYPE request_status     AS ENUM ('pending','approved','rejected','cancelled');

-- ---------------------------------------------------------------------
-- 2. FUNGSI BANTU UMUM
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_app_user() RETURNS uuid LANGUAGE sql STABLE AS
$$ SELECT NULLIF(current_setting('app.user_id', true), '')::uuid $$;

CREATE FUNCTION fn_touch() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF TG_OP = 'INSERT' THEN
    NEW.created_by := COALESCE(NEW.created_by, fn_app_user());
    NEW.updated_by := COALESCE(NEW.updated_by, fn_app_user());
  ELSE
    NEW.updated_at := now();
    NEW.updated_by := COALESCE(fn_app_user(), NEW.updated_by);
  END IF;
  RETURN NEW;
END $$;

CREATE FUNCTION fn_immutable() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'DATA_TIDAK_DAPAT_DIUBAH: % bersifat append-only (%). Koreksi dengan catatan pembalik.', TG_TABLE_NAME, TG_OP
    USING ERRCODE = 'integrity_constraint_violation';
END $$;

CREATE FUNCTION fn_block_delete() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'HAPUS_DITOLAK: % tidak dihapus; nonaktifkan dengan is_active atau batalkan dengan status.', TG_TABLE_NAME
    USING ERRCODE = 'integrity_constraint_violation';
END $$;

-- ---------------------------------------------------------------------
-- 3. IDENTITAS, AKSES, PENGATURAN
-- ---------------------------------------------------------------------
CREATE TABLE branches (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name        text NOT NULL,
  address     text,
  phone       text,
  timezone    text NOT NULL DEFAULT 'Asia/Jakarta',
  is_active   boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid,
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid
);

CREATE TABLE users (
  id                 uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id          uuid NOT NULL REFERENCES branches(id),
  username           text NOT NULL,
  email              text,
  password_hash      text NOT NULL,
  full_name          text NOT NULL,
  is_active          boolean NOT NULL DEFAULT true,
  last_login_at      timestamptz,
  failed_login_count int NOT NULL DEFAULT 0,
  locked_until       timestamptz,
  two_factor_enabled boolean NOT NULL DEFAULT false,
  two_factor_secret  text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE UNIQUE INDEX ux_users_username ON users (lower(username));
CREATE UNIQUE INDEX ux_users_email    ON users (lower(email)) WHERE email IS NOT NULL;

CREATE TABLE roles (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  code        text NOT NULL UNIQUE,
  name        text NOT NULL,
  description text
);

CREATE TABLE permissions (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  code        text NOT NULL UNIQUE,           -- format: sumberdaya.aksi
  description text,
  phase       smallint NOT NULL DEFAULT 2     -- fase rilis yang mengaktifkan (2 = MVP, 3 = integrasi)
);

CREATE TABLE role_permissions (
  role_id       uuid NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
  permission_id uuid NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
  restriction   text,                          -- kode pembatasan (tanda * di B4), dibaca lapisan kebijakan
  PRIMARY KEY (role_id, permission_id)
);

CREATE TABLE user_roles (
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  role_id uuid NOT NULL REFERENCES roles(id),
  PRIMARY KEY (user_id, role_id)
);

CREATE TABLE audit_logs (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  occurred_at timestamptz NOT NULL DEFAULT now(),
  user_id     uuid REFERENCES users(id),
  action      text NOT NULL,
  entity_type text NOT NULL,
  entity_id   uuid,
  old_value   jsonb,
  new_value   jsonb,
  reason      text,
  ip_address  inet
);
CREATE INDEX ix_audit_entity ON audit_logs (entity_type, entity_id, occurred_at DESC);
CREATE INDEX ix_audit_user   ON audit_logs (user_id, occurred_at DESC);
CREATE INDEX ix_audit_time   ON audit_logs (occurred_at DESC);

CREATE TABLE workshop_settings (
  branch_id   uuid NOT NULL REFERENCES branches(id),
  key         text NOT NULL,
  value       jsonb NOT NULL,
  description text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  PRIMARY KEY (branch_id, key)
);

CREATE TABLE business_calendar (
  id         uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id  uuid NOT NULL REFERENCES branches(id),
  date       date NOT NULL,
  is_closed  boolean NOT NULL DEFAULT true,
  open_time  time,
  close_time time,
  note       text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, date),
  CHECK (is_closed OR (open_time IS NOT NULL AND close_time IS NOT NULL AND close_time > open_time))
);

CREATE TABLE document_sequences (
  branch_id   uuid NOT NULL REFERENCES branches(id),
  doc_type    text NOT NULL,                  -- BKG, WO, INV, GR, OPN
  year        int  NOT NULL,
  last_number int  NOT NULL DEFAULT 0,
  PRIMARY KEY (branch_id, doc_type, year)
);

-- Nomor dokumen atomik: BKG-2026-000001. Kunci baris dipegang sampai commit sehingga berurutan.
CREATE FUNCTION fn_next_doc_no(p_branch uuid, p_type text) RETURNS text LANGUAGE plpgsql AS $$
DECLARE v_year int := EXTRACT(year FROM (now() AT TIME ZONE 'Asia/Jakarta'))::int; v_n int;
BEGIN
  INSERT INTO document_sequences (branch_id, doc_type, year, last_number)
  VALUES (p_branch, p_type, v_year, 1)
  ON CONFLICT (branch_id, doc_type, year)
  DO UPDATE SET last_number = document_sequences.last_number + 1
  RETURNING last_number INTO v_n;
  RETURN p_type || '-' || v_year || '-' || lpad(v_n::text, 6, '0');
END $$;

-- ---------------------------------------------------------------------
-- 4. MESIN STATUS (sumber kebenaran tunggal untuk B4 Bagian 6)
-- ---------------------------------------------------------------------
CREATE TABLE status_transitions (
  entity_type    text NOT NULL,               -- booking, estimate, work_order, invoice, payment, stock_opname
  from_status    text,                        -- NULL = status awal (baru)
  to_status      text NOT NULL,
  allowed_roles  text[] NOT NULL DEFAULT '{}',-- kode peran; SYS = sistem
  requires_reason boolean NOT NULL DEFAULT false,
  note           text
);
CREATE UNIQUE INDEX ux_status_transitions ON status_transitions (entity_type, COALESCE(from_status, ''), to_status);

CREATE TABLE status_history (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  entity_type text NOT NULL,
  entity_id   uuid NOT NULL,
  from_status text,
  to_status   text NOT NULL,
  changed_at  timestamptz NOT NULL DEFAULT now(),
  changed_by  uuid REFERENCES users(id),
  reason      text
);
CREATE INDEX ix_status_history ON status_history (entity_type, entity_id, changed_at);

CREATE FUNCTION fn_status_guard() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  v_type   text := TG_ARGV[0];
  v_from   text;
  v_to     text := NEW.status::text;
  v_rule   status_transitions%ROWTYPE;
  v_reason text := NULLIF(current_setting('app.reason', true), '');
BEGIN
  IF TG_OP = 'INSERT' THEN v_from := NULL; ELSE v_from := OLD.status::text; END IF;
  IF TG_OP = 'UPDATE' AND v_from = v_to THEN RETURN NEW; END IF;

  SELECT * INTO v_rule FROM status_transitions
   WHERE entity_type = v_type AND from_status IS NOT DISTINCT FROM v_from AND to_status = v_to;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'TRANSISI_STATUS_DITOLAK: % % -> %', v_type, COALESCE(v_from, '(baru)'), v_to
      USING ERRCODE = 'check_violation';
  END IF;
  IF v_rule.requires_reason AND v_reason IS NULL THEN
    RAISE EXCEPTION 'ALASAN_WAJIB: % % -> % memerlukan alasan (app.reason)', v_type, COALESCE(v_from, '(baru)'), v_to
      USING ERRCODE = 'check_violation';
  END IF;
  INSERT INTO status_history (entity_type, entity_id, from_status, to_status, changed_by, reason)
  VALUES (v_type, NEW.id, v_from, v_to, fn_app_user(), v_reason);
  RETURN NEW;
END $$;

-- ---------------------------------------------------------------------
-- 5. PELANGGAN, KENDARAAN, LAYANAN
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  id              uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id       uuid NOT NULL REFERENCES branches(id),
  name            text NOT NULL,
  phone           text NOT NULL CHECK (phone ~ '^62[0-9]{7,13}$'),   -- format 62xxxxxxxxxx
  email           text,
  address         text,
  consent_at      timestamptz,                                       -- persetujuan data pribadi (UU PDP)
  consent_channel text,
  is_active       boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE INDEX ix_customers_phone ON customers (branch_id, phone);          -- duplikat: peringatan, bukan unik
CREATE INDEX ix_customers_name  ON customers USING gin (name gin_trgm_ops);

CREATE TABLE vehicles (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  customer_id   uuid NOT NULL REFERENCES customers(id),
  plate_number  text NOT NULL CHECK (plate_number ~ '^[A-Z0-9]+$'),  -- huruf besar tanpa spasi
  brand         text,
  model         text,
  year          int CHECK (year BETWEEN 1950 AND 2100),
  vehicle_type  vehicle_type NOT NULL DEFAULT 'mobil',
  vin           text,
  last_odometer int CHECK (last_odometer >= 0),
  is_active     boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, plate_number)
);
CREATE INDEX ix_vehicles_customer ON vehicles (customer_id);

CREATE TABLE vehicle_ownership_history (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  vehicle_id  uuid NOT NULL REFERENCES vehicles(id),
  customer_id uuid NOT NULL REFERENCES customers(id),
  from_date   date NOT NULL DEFAULT current_date,
  to_date     date,
  CHECK (to_date IS NULL OR to_date >= from_date)
);
CREATE INDEX ix_vowner_vehicle ON vehicle_ownership_history (vehicle_id);

CREATE TABLE services (
  id                   uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id            uuid NOT NULL REFERENCES branches(id),
  code                 text NOT NULL,
  name                 text NOT NULL,
  description          text,
  default_duration_min int NOT NULL CHECK (default_duration_min > 0),
  default_price        bigint NOT NULL CHECK (default_price >= 0),     -- hanya harga bawaan; transaksi memakai snapshot
  is_active            boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, code)
);

-- ---------------------------------------------------------------------
-- 6. MASTER STOK (sebelum transaksi servis karena direferensikan)
-- ---------------------------------------------------------------------
CREATE TABLE sparepart_categories (
  id        uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id uuid NOT NULL REFERENCES branches(id),
  name      text NOT NULL,
  parent_id uuid REFERENCES sparepart_categories(id),
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);

CREATE TABLE spareparts (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id   uuid NOT NULL REFERENCES branches(id),
  sku         text NOT NULL,
  name        text NOT NULL,
  category_id uuid REFERENCES sparepart_categories(id),
  brand       text,
  spec        text,
  uom         text NOT NULL DEFAULT 'pcs',
  cost_price  bigint NOT NULL DEFAULT 0 CHECK (cost_price >= 0),
  sell_price  bigint NOT NULL DEFAULT 0 CHECK (sell_price >= 0),
  location    text,
  min_stock   numeric(14,3) NOT NULL DEFAULT 0 CHECK (min_stock >= 0),
  is_active   boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, sku)
);                                              -- sengaja TANPA kolom stok: stok = ledger mutasi
CREATE INDEX ix_spareparts_name ON spareparts USING gin (name gin_trgm_ops);

CREATE TABLE suppliers (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id    uuid NOT NULL REFERENCES branches(id),
  name         text NOT NULL,
  contact_name text,
  phone        text,
  address      text,
  note         text,
  is_active    boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);

-- ---------------------------------------------------------------------
-- 7. BOOKING, CHECK-IN, LAMPIRAN
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
  id               uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id        uuid NOT NULL REFERENCES branches(id),
  booking_no       text NOT NULL,
  customer_id      uuid REFERENCES customers(id),     -- NULL selama Pending dari web (hindari data sampah)
  vehicle_id       uuid REFERENCES vehicles(id),
  contact_name     text,                              -- data kontak dari form publik
  contact_phone    text,
  contact_vehicle  text,
  scheduled_start  timestamptz NOT NULL,
  scheduled_end    timestamptz NOT NULL,
  status           booking_status NOT NULL,
  source           booking_source NOT NULL,
  complaint_note   text,
  cancel_reason    text,
  expires_at       timestamptz,                       -- batas Pending sebelum otomatis dibatalkan
  consent_at       timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, booking_no),
  CHECK (scheduled_end > scheduled_start),
  -- BR-04: booking selain Pending/Cancelled wajib punya identitas pelanggan dan kendaraan
  CHECK (status IN ('pending','cancelled') OR (customer_id IS NOT NULL AND vehicle_id IS NOT NULL)),
  CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL),
  CHECK (status <> 'pending' OR customer_id IS NOT NULL OR (contact_name IS NOT NULL AND contact_phone IS NOT NULL))
);
CREATE INDEX ix_bookings_slot   ON bookings (branch_id, scheduled_start);
CREATE INDEX ix_bookings_status ON bookings (branch_id, status);
CREATE INDEX ix_bookings_vehicle ON bookings (vehicle_id);

CREATE TABLE booking_services (
  booking_id uuid NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
  service_id uuid NOT NULL REFERENCES services(id),
  PRIMARY KEY (booking_id, service_id)
);

CREATE TABLE intakes (
  id             uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id      uuid NOT NULL REFERENCES branches(id),
  booking_id     uuid UNIQUE REFERENCES bookings(id),   -- NULL = walk-in
  customer_id    uuid NOT NULL REFERENCES customers(id),
  vehicle_id     uuid NOT NULL REFERENCES vehicles(id),
  arrived_at     timestamptz NOT NULL DEFAULT now(),
  odometer       int CHECK (odometer >= 0),
  complaint_note text,
  condition_note text,
  received_by    uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE INDEX ix_intakes_walkin ON intakes (branch_id, arrived_at) WHERE booking_id IS NULL;

CREATE TABLE attachments (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id   uuid NOT NULL REFERENCES branches(id),
  entity_type text NOT NULL,
  entity_id   uuid NOT NULL,
  file_path   text NOT NULL,
  mime_type   text NOT NULL,
  size_bytes  bigint NOT NULL CHECK (size_bytes > 0),
  caption     text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE INDEX ix_attachments_entity ON attachments (entity_type, entity_id);

-- Kapasitas slot (strategi sederhana: maksimal N kendaraan per slot; D-05 dapat mengganti fungsi ini)
CREATE FUNCTION fn_setting_int(p_branch uuid, p_key text, p_default int) RETURNS int LANGUAGE sql STABLE AS
$$ SELECT COALESCE((SELECT (value #>> '{}')::int FROM workshop_settings WHERE branch_id = p_branch AND key = p_key), p_default) $$;

CREATE FUNCTION fn_slot_load(p_branch uuid, p_start timestamptz, p_exclude uuid DEFAULT NULL) RETURNS int
LANGUAGE sql STABLE AS $$
  SELECT (SELECT count(*) FROM bookings b
           WHERE b.branch_id = p_branch AND b.scheduled_start = p_start
             AND (p_exclude IS NULL OR b.id <> p_exclude)
             AND (b.status IN ('confirmed','rescheduled','checked_in')
                  OR (b.status = 'pending' AND (b.expires_at IS NULL OR b.expires_at > now()))))::int
       + (SELECT count(*) FROM intakes i
           WHERE i.branch_id = p_branch AND i.booking_id IS NULL
             AND i.arrived_at >= p_start
             AND i.arrived_at <  p_start + make_interval(mins => fn_setting_int(p_branch, 'capacity.slot_minutes', 60)))::int
$$;

CREATE FUNCTION fn_check_capacity() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_max int; v_load int;
BEGIN
  IF NEW.status NOT IN ('pending','confirmed','rescheduled') THEN RETURN NEW; END IF;
  IF TG_OP = 'UPDATE' THEN
    IF OLD.scheduled_start = NEW.scheduled_start AND OLD.status IN ('pending','confirmed','rescheduled','checked_in') THEN
      RETURN NEW;                                -- slot tidak berubah dan sudah menghitung kapasitas
    END IF;
  END IF;
  v_max := fn_setting_int(NEW.branch_id, 'capacity.max_per_slot', 0);
  IF v_max <= 0 THEN RETURN NEW; END IF;         -- 0 = tanpa batas
  PERFORM pg_advisory_xact_lock(hashtextextended(NEW.branch_id::text || NEW.scheduled_start::text, 0));
  v_load := fn_slot_load(NEW.branch_id, NEW.scheduled_start, NEW.id);
  IF v_load + 1 > v_max THEN
    RAISE EXCEPTION 'KAPASITAS_PENUH: slot % sudah terisi % dari %', NEW.scheduled_start, v_load, v_max
      USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_bk_capacity BEFORE INSERT OR UPDATE OF scheduled_start, status ON bookings
  FOR EACH ROW EXECUTE FUNCTION fn_check_capacity();
CREATE TRIGGER trg_bk_status BEFORE INSERT OR UPDATE OF status ON bookings
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('booking');

-- ---------------------------------------------------------------------
-- 8. WORK ORDER, INSPEKSI, ESTIMASI, PERSETUJUAN
-- ---------------------------------------------------------------------
CREATE TABLE work_orders (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  wo_no         text NOT NULL,
  intake_id     uuid NOT NULL UNIQUE REFERENCES intakes(id),    -- WO Draft dibuat saat check-in
  customer_id   uuid NOT NULL REFERENCES customers(id),
  vehicle_id    uuid NOT NULL REFERENCES vehicles(id),
  origin_wo_id  uuid REFERENCES work_orders(id),                -- pekerjaan ulang/komplain
  status        wo_status NOT NULL DEFAULT 'draft',
  started_at    timestamptz,
  completed_at  timestamptz,
  qc_result     qc_result,
  qc_note       text,
  qc_by         uuid REFERENCES users(id),
  delivered_at  timestamptz,
  delivered_to  text,
  delivered_odometer int CHECK (delivered_odometer >= 0),
  cancel_reason text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, wo_no),
  CHECK (status NOT IN ('completed','invoiced','closed') OR COALESCE(qc_result = 'pass', false)),  -- BR-08 (COALESCE: NULL tidak boleh lolos)
  CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)
);
CREATE INDEX ix_wo_status  ON work_orders (branch_id, status);
CREATE INDEX ix_wo_vehicle ON work_orders (vehicle_id);
CREATE INDEX ix_wo_customer ON work_orders (customer_id);
CREATE TRIGGER trg_wo_status BEFORE INSERT OR UPDATE OF status ON work_orders
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('work_order');

CREATE TABLE inspections (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  work_order_id uuid NOT NULL REFERENCES work_orders(id),
  inspected_by  uuid REFERENCES users(id),
  checklist     jsonb NOT NULL DEFAULT '[]',
  finding_note  text,
  inspected_at  timestamptz NOT NULL DEFAULT now(),
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE INDEX ix_inspections_wo ON inspections (work_order_id);

CREATE TABLE estimates (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  work_order_id uuid NOT NULL REFERENCES work_orders(id),
  version       int NOT NULL DEFAULT 1,
  status        estimate_status NOT NULL DEFAULT 'draft',
  total         bigint NOT NULL DEFAULT 0 CHECK (total >= 0),      -- dihitung trigger dari item
  sent_at       timestamptz,
  sent_channel  approval_channel,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (work_order_id, version)
);
CREATE UNIQUE INDEX ux_estimate_one_approved ON estimates (work_order_id) WHERE status = 'approved';
CREATE UNIQUE INDEX ux_estimate_one_open     ON estimates (work_order_id) WHERE status IN ('draft','sent');
CREATE TRIGGER trg_est_status BEFORE INSERT OR UPDATE OF status ON estimates
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('estimate');

CREATE TABLE estimate_items (
  id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  estimate_id uuid NOT NULL REFERENCES estimates(id) ON DELETE CASCADE,
  item_type   item_type NOT NULL,
  service_id  uuid REFERENCES services(id),
  sparepart_id uuid REFERENCES spareparts(id),
  description text NOT NULL,
  qty         numeric(14,3) NOT NULL CHECK (qty > 0),
  unit_price  bigint NOT NULL CHECK (unit_price >= 0),               -- snapshot harga
  line_total  bigint GENERATED ALWAYS AS (round(qty * unit_price)::bigint) STORED,
  CHECK ((item_type = 'jasa' AND sparepart_id IS NULL) OR (item_type = 'barang' AND sparepart_id IS NOT NULL))
);
CREATE INDEX ix_estimate_items ON estimate_items (estimate_id);

CREATE TABLE approvals (
  id                     uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  estimate_id            uuid NOT NULL REFERENCES estimates(id),
  decision               approval_decision NOT NULL,
  decided_by_name        text NOT NULL,
  channel                approval_channel NOT NULL,
  decided_at             timestamptz NOT NULL,
  recorded_by            uuid REFERENCES users(id),
  evidence_attachment_id uuid REFERENCES attachments(id),
  note                   text,
  created_at             timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ix_approvals_estimate ON approvals (estimate_id);

-- Item estimasi hanya boleh berubah saat estimasi masih Draft; total ikut terhitung otomatis
CREATE FUNCTION fn_estimate_items_guard() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_est uuid; v_status estimate_status;
BEGIN
  IF TG_OP = 'DELETE' THEN v_est := OLD.estimate_id; ELSE v_est := NEW.estimate_id; END IF;
  SELECT status INTO v_status FROM estimates WHERE id = v_est FOR UPDATE;
  IF v_status <> 'draft' THEN
    RAISE EXCEPTION 'ESTIMASI_TERKUNCI: item hanya dapat diubah saat estimasi Draft (status: %). Buat revisi.', v_status
      USING ERRCODE = 'check_violation';
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_est_items_guard BEFORE INSERT OR UPDATE OR DELETE ON estimate_items
  FOR EACH ROW EXECUTE FUNCTION fn_estimate_items_guard();

CREATE FUNCTION fn_estimate_recalc() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_est uuid;
BEGIN
  IF TG_OP = 'DELETE' THEN v_est := OLD.estimate_id; ELSE v_est := NEW.estimate_id; END IF;
  UPDATE estimates SET total = COALESCE((SELECT sum(line_total) FROM estimate_items WHERE estimate_id = v_est), 0)
   WHERE id = v_est;
  RETURN NULL;
END $$;
CREATE TRIGGER trg_est_items_recalc AFTER INSERT OR UPDATE OR DELETE ON estimate_items
  FOR EACH ROW EXECUTE FUNCTION fn_estimate_recalc();

-- BR-01: estimasi Approved/Rejected wajib punya catatan persetujuan yang sesuai
CREATE FUNCTION fn_estimate_require_approval() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.status = 'approved' AND NOT EXISTS
     (SELECT 1 FROM approvals WHERE estimate_id = NEW.id AND decision = 'approved') THEN
    RAISE EXCEPTION 'PERSETUJUAN_WAJIB: estimasi tidak dapat Approved tanpa catatan persetujuan (BR-01)' USING ERRCODE = 'check_violation';
  END IF;
  IF NEW.status = 'rejected' AND NOT EXISTS
     (SELECT 1 FROM approvals WHERE estimate_id = NEW.id AND decision = 'rejected') THEN
    RAISE EXCEPTION 'PENOLAKAN_WAJIB_DICATAT: estimasi Rejected harus punya catatan penolakan' USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_est_require_approval BEFORE UPDATE OF status ON estimates
  FOR EACH ROW EXECUTE FUNCTION fn_estimate_require_approval();

-- WO Approved (atau lanjut dari Pending Customer Decision) hanya bila ada estimasi Approved
CREATE FUNCTION fn_wo_require_approval() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF (NEW.status = 'approved' OR (OLD.status = 'pending_customer_decision' AND NEW.status = 'in_progress'))
     AND NOT EXISTS (SELECT 1 FROM estimates WHERE work_order_id = NEW.id AND status = 'approved') THEN
    RAISE EXCEPTION 'PERSETUJUAN_WAJIB: WO tidak dapat melanjutkan tanpa estimasi yang disetujui (BR-01/BR-02)'
      USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_wo_require_approval BEFORE UPDATE OF status ON work_orders
  FOR EACH ROW EXECUTE FUNCTION fn_wo_require_approval();

CREATE TABLE work_order_items (
  id               uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id        uuid NOT NULL REFERENCES branches(id),
  work_order_id    uuid NOT NULL REFERENCES work_orders(id),
  estimate_item_id uuid REFERENCES estimate_items(id),
  item_type        item_type NOT NULL,
  service_id       uuid REFERENCES services(id),
  sparepart_id     uuid REFERENCES spareparts(id),
  description      text NOT NULL,
  qty              numeric(14,3) NOT NULL CHECK (qty > 0),
  unit_price       bigint NOT NULL CHECK (unit_price >= 0),     -- snapshot harga jual
  cost_price       bigint NOT NULL DEFAULT 0 CHECK (cost_price >= 0), -- snapshot HPP untuk laporan laba
  line_total       bigint GENERATED ALWAYS AS (round(qty * unit_price)::bigint) STORED,
  is_additional    boolean NOT NULL DEFAULT false,
  is_done          boolean NOT NULL DEFAULT false,
  done_at          timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  CHECK ((item_type = 'jasa' AND sparepart_id IS NULL) OR (item_type = 'barang' AND sparepart_id IS NOT NULL))
);
CREATE INDEX ix_woi_wo ON work_order_items (work_order_id);
CREATE INDEX ix_woi_sparepart ON work_order_items (sparepart_id) WHERE sparepart_id IS NOT NULL;

-- Item WO terkunci setelah Invoiced/Closed
CREATE FUNCTION fn_woi_lock() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_status wo_status; v_wo uuid;
BEGIN
  IF TG_OP = 'DELETE' THEN v_wo := OLD.work_order_id; ELSE v_wo := NEW.work_order_id; END IF;
  SELECT status INTO v_status FROM work_orders WHERE id = v_wo;
  IF v_status IN ('invoiced','closed') THEN
    RAISE EXCEPTION 'WO_TERKUNCI: item tidak dapat diubah pada WO berstatus %', v_status USING ERRCODE = 'check_violation';
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_woi_lock BEFORE INSERT OR UPDATE OR DELETE ON work_order_items
  FOR EACH ROW EXECUTE FUNCTION fn_woi_lock();

CREATE TABLE mechanics (
  id        uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id uuid NOT NULL REFERENCES branches(id),
  user_id   uuid NOT NULL UNIQUE REFERENCES users(id),
  name      text NOT NULL,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);

CREATE TABLE work_order_mechanics (
  work_order_id uuid NOT NULL REFERENCES work_orders(id),
  mechanic_id   uuid NOT NULL REFERENCES mechanics(id),
  assigned_at   timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (work_order_id, mechanic_id)
);
CREATE INDEX ix_wom_mechanic ON work_order_mechanics (mechanic_id);

CREATE TABLE complaints (
  id               uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id        uuid NOT NULL REFERENCES branches(id),
  work_order_id    uuid NOT NULL REFERENCES work_orders(id),
  customer_id      uuid NOT NULL REFERENCES customers(id),
  description      text NOT NULL,
  status           complaint_status NOT NULL DEFAULT 'open',
  resolution_wo_id uuid REFERENCES work_orders(id),
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);

-- ---------------------------------------------------------------------
-- 9. STOK: LEDGER MUTASI, RESERVASI, PEMAKAIAN, PENERIMAAN, OPNAME
-- ---------------------------------------------------------------------
CREATE TABLE stock_movements (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  sparepart_id  uuid NOT NULL REFERENCES spareparts(id),
  movement_type movement_type NOT NULL,
  direction     smallint NOT NULL CHECK (direction IN (1, -1)),
  qty           numeric(14,3) NOT NULL CHECK (qty > 0),
  unit_cost     bigint NOT NULL DEFAULT 0 CHECK (unit_cost >= 0),
  moved_at      timestamptz NOT NULL DEFAULT now(),
  ref_type      text,
  ref_id        uuid,
  reason        text,
  approved_by   uuid REFERENCES users(id),
  created_at    timestamptz NOT NULL DEFAULT now(),
  created_by    uuid REFERENCES users(id) DEFAULT fn_app_user(),
  CHECK ((movement_type IN ('opening','receipt','customer_return') AND direction = 1)
      OR (movement_type IN ('wo_usage','supplier_return') AND direction = -1)
      OR movement_type = 'adjustment'),
  CHECK (movement_type = 'opening' OR (ref_type IS NOT NULL AND ref_id IS NOT NULL)),     -- BR-07
  CHECK (movement_type <> 'adjustment' OR reason IS NOT NULL)
);
CREATE INDEX ix_sm_sparepart ON stock_movements (sparepart_id, moved_at);
CREATE INDEX ix_sm_ref       ON stock_movements (ref_type, ref_id);
CREATE TRIGGER trg_sm_immutable BEFORE UPDATE OR DELETE ON stock_movements
  FOR EACH ROW EXECUTE FUNCTION fn_immutable();

-- Mutasi keluar tidak boleh membuat stok fisik negatif (NFR-09); baris sparepart dikunci
CREATE FUNCTION fn_stock_guard() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_on_hand numeric;
BEGIN
  PERFORM 1 FROM spareparts WHERE id = NEW.sparepart_id FOR UPDATE;
  IF NEW.direction = -1 THEN
    SELECT COALESCE(sum(direction * qty), 0) INTO v_on_hand FROM stock_movements WHERE sparepart_id = NEW.sparepart_id;
    IF v_on_hand - NEW.qty < 0 THEN
      RAISE EXCEPTION 'STOK_TIDAK_CUKUP: stok fisik % kurang dari permintaan %', v_on_hand, NEW.qty
        USING ERRCODE = 'check_violation';
    END IF;
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_sm_guard BEFORE INSERT ON stock_movements
  FOR EACH ROW EXECUTE FUNCTION fn_stock_guard();

CREATE TABLE stock_reservations (
  id                uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id         uuid NOT NULL REFERENCES branches(id),
  sparepart_id      uuid NOT NULL REFERENCES spareparts(id),
  work_order_item_id uuid NOT NULL REFERENCES work_order_items(id),
  qty               numeric(14,3) NOT NULL CHECK (qty > 0),
  status            reservation_status NOT NULL DEFAULT 'active',
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id)
);
CREATE UNIQUE INDEX ux_reservation_active_item ON stock_reservations (work_order_item_id) WHERE status = 'active';
CREATE INDEX ix_reservation_sparepart ON stock_reservations (sparepart_id) WHERE status = 'active';

-- Reservasi aktif tidak boleh melebihi stok fisik (B5 Bagian 4); mendukung reservasi parsial
CREATE FUNCTION fn_reservation_guard() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_on_hand numeric; v_reserved numeric;
BEGIN
  IF NEW.status <> 'active' THEN RETURN NEW; END IF;
  PERFORM 1 FROM spareparts WHERE id = NEW.sparepart_id FOR UPDATE;
  SELECT COALESCE(sum(direction * qty), 0) INTO v_on_hand FROM stock_movements WHERE sparepart_id = NEW.sparepart_id;
  SELECT COALESCE(sum(qty), 0) INTO v_reserved FROM stock_reservations
   WHERE sparepart_id = NEW.sparepart_id AND status = 'active' AND id <> NEW.id;
  IF v_reserved + NEW.qty > v_on_hand THEN
    RAISE EXCEPTION 'RESERVASI_MELEBIHI_STOK: tersedia %, diminta %', v_on_hand - v_reserved, NEW.qty
      USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_res_guard BEFORE INSERT OR UPDATE OF qty, status ON stock_reservations
  FOR EACH ROW EXECUTE FUNCTION fn_reservation_guard();

-- Pemakaian: Mekanik mencatat (requested) -> Gudang konfirmasi (confirmed) -> aplikasi membuat mutasi keluar
CREATE TABLE part_issues (
  id                 uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id          uuid NOT NULL REFERENCES branches(id),
  work_order_item_id uuid NOT NULL REFERENCES work_order_items(id),
  sparepart_id       uuid NOT NULL REFERENCES spareparts(id),
  qty                numeric(14,3) NOT NULL CHECK (qty > 0),
  status             issue_status NOT NULL DEFAULT 'requested',
  requested_by       uuid REFERENCES users(id),
  requested_at       timestamptz NOT NULL DEFAULT now(),
  confirmed_by       uuid REFERENCES users(id),
  confirmed_at       timestamptz,
  movement_id        uuid REFERENCES stock_movements(id),
  reject_reason      text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  CHECK (status <> 'confirmed' OR (movement_id IS NOT NULL AND confirmed_by IS NOT NULL)),
  CHECK (status <> 'rejected'  OR reject_reason IS NOT NULL)
);
CREATE INDEX ix_issues_status ON part_issues (branch_id, status);

CREATE TABLE goods_receipts (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  receipt_no    text NOT NULL,
  supplier_id   uuid REFERENCES suppliers(id),
  received_at   timestamptz NOT NULL DEFAULT now(),
  supplier_doc_no text,
  received_by   uuid REFERENCES users(id),
  status        receipt_status NOT NULL DEFAULT 'draft',
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, receipt_no)
);
CREATE TABLE goods_receipt_items (
  id               uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  goods_receipt_id uuid NOT NULL REFERENCES goods_receipts(id) ON DELETE CASCADE,
  sparepart_id     uuid NOT NULL REFERENCES spareparts(id),
  qty              numeric(14,3) NOT NULL CHECK (qty > 0),
  unit_cost        bigint NOT NULL CHECK (unit_cost >= 0)
);

CREATE TABLE stock_opnames (
  id         uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id  uuid NOT NULL REFERENCES branches(id),
  opname_no  text NOT NULL,
  status     opname_status NOT NULL DEFAULT 'draft',
  counted_by uuid REFERENCES users(id),
  posted_by  uuid REFERENCES users(id),
  posted_at  timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, opname_no)
);
CREATE TRIGGER trg_opname_status BEFORE INSERT OR UPDATE OF status ON stock_opnames
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('stock_opname');
CREATE TABLE stock_opname_items (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  opname_id    uuid NOT NULL REFERENCES stock_opnames(id) ON DELETE CASCADE,
  sparepart_id uuid NOT NULL REFERENCES spareparts(id),
  system_qty   numeric(14,3) NOT NULL,
  counted_qty  numeric(14,3) CHECK (counted_qty >= 0),
  diff_qty     numeric(14,3) GENERATED ALWAYS AS (counted_qty - system_qty) STORED,
  reason       text,
  UNIQUE (opname_id, sparepart_id)
);

-- Pandangan stok: fisik, direservasi, tersedia
CREATE VIEW v_stock_balance AS
SELECT s.id AS sparepart_id, s.branch_id, s.sku, s.name, s.min_stock,
       COALESCE(m.on_hand, 0)                          AS on_hand,
       COALESCE(r.reserved, 0)                         AS reserved,
       COALESCE(m.on_hand, 0) - COALESCE(r.reserved, 0) AS available,
       (s.min_stock > 0 AND COALESCE(m.on_hand, 0) < s.min_stock) AS below_min
  FROM spareparts s
  LEFT JOIN (SELECT sparepart_id, sum(direction * qty) AS on_hand FROM stock_movements GROUP BY sparepart_id) m
         ON m.sparepart_id = s.id
  LEFT JOIN (SELECT sparepart_id, sum(qty) AS reserved FROM stock_reservations WHERE status = 'active' GROUP BY sparepart_id) r
         ON r.sparepart_id = s.id;

-- Daftar kekurangan sparepart (INV-09): kebutuhan WO yang belum terpenuhi oleh reservasi atau pemakaian
CREATE VIEW v_stock_shortage AS
SELECT w.branch_id, w.id AS work_order_id, w.wo_no, w.status AS wo_status,
       i.id AS work_order_item_id, i.sparepart_id, sp.sku, sp.name,
       i.qty AS needed,
       COALESCE(res.qty, 0) AS reserved,
       COALESCE(iss.qty, 0) AS issued,
       i.qty - COALESCE(res.qty, 0) - COALESCE(iss.qty, 0) AS shortage
  FROM work_order_items i
  JOIN work_orders w ON w.id = i.work_order_id AND w.status IN ('approved','waiting_for_parts','in_progress')
  JOIN spareparts sp ON sp.id = i.sparepart_id
  LEFT JOIN (SELECT work_order_item_id, sum(qty) qty FROM stock_reservations WHERE status = 'active' GROUP BY 1) res
         ON res.work_order_item_id = i.id
  LEFT JOIN (SELECT work_order_item_id, sum(qty) qty FROM part_issues WHERE status = 'confirmed' GROUP BY 1) iss
         ON iss.work_order_item_id = i.id
 WHERE i.item_type = 'barang'
   AND i.qty - COALESCE(res.qty, 0) - COALESCE(iss.qty, 0) > 0;

-- ---------------------------------------------------------------------
-- 10. INVOICE DAN PEMBAYARAN
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  invoice_no    text NOT NULL,
  work_order_id uuid NOT NULL REFERENCES work_orders(id),
  customer_id   uuid NOT NULL REFERENCES customers(id),
  status        invoice_status NOT NULL DEFAULT 'issued',
  issued_at     timestamptz NOT NULL DEFAULT now(),
  subtotal      bigint NOT NULL CHECK (subtotal >= 0),
  discount      bigint NOT NULL DEFAULT 0 CHECK (discount >= 0),
  tax           bigint NOT NULL DEFAULT 0 CHECK (tax >= 0),
  total         bigint NOT NULL CHECK (total >= 0),
  paid_amount   bigint NOT NULL DEFAULT 0 CHECK (paid_amount >= 0),
  cancel_reason text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  UNIQUE (branch_id, invoice_no),
  CHECK (total = subtotal - discount + tax),
  CHECK (status <> 'cancelled' OR cancel_reason IS NOT NULL)
);
CREATE UNIQUE INDEX ux_invoice_one_active_per_wo ON invoices (work_order_id) WHERE status <> 'cancelled';
CREATE INDEX ix_invoices_status ON invoices (branch_id, status);
CREATE TRIGGER trg_inv_status BEFORE INSERT OR UPDATE OF status ON invoices
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('invoice');

CREATE TABLE invoice_items (
  id                 uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  invoice_id         uuid NOT NULL REFERENCES invoices(id),
  work_order_item_id uuid REFERENCES work_order_items(id),
  description        text NOT NULL,
  qty                numeric(14,3) NOT NULL CHECK (qty > 0),
  unit_price         bigint NOT NULL CHECK (unit_price >= 0),
  line_total         bigint GENERATED ALWAYS AS (round(qty * unit_price)::bigint) STORED
);
CREATE INDEX ix_invoice_items ON invoice_items (invoice_id);
CREATE TRIGGER trg_ii_immutable BEFORE UPDATE OR DELETE ON invoice_items
  FOR EACH ROW EXECUTE FUNCTION fn_immutable();

-- Invoice hanya dapat dibuat dari WO Completed
CREATE FUNCTION fn_invoice_require_completed() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_status wo_status;
BEGIN
  SELECT status INTO v_status FROM work_orders WHERE id = NEW.work_order_id;
  IF v_status <> 'completed' THEN
    RAISE EXCEPTION 'WO_BELUM_SELESAI: invoice hanya dari WO Completed (status: %)', v_status USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_inv_require_completed BEFORE INSERT ON invoices
  FOR EACH ROW EXECUTE FUNCTION fn_invoice_require_completed();

-- BR-10: kolom finansial invoice terbit tidak dapat diubah; pembatalan butuh pembayaran sudah di-void
CREATE FUNCTION fn_invoice_lock() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF (OLD.invoice_no, OLD.work_order_id, OLD.customer_id, OLD.issued_at, OLD.subtotal, OLD.discount, OLD.tax, OLD.total)
     IS DISTINCT FROM
     (NEW.invoice_no, NEW.work_order_id, NEW.customer_id, NEW.issued_at, NEW.subtotal, NEW.discount, NEW.tax, NEW.total) THEN
    RAISE EXCEPTION 'INVOICE_TERBIT_TIDAK_DAPAT_DIUBAH: batalkan lalu terbitkan ulang (BR-10)' USING ERRCODE = 'integrity_constraint_violation';
  END IF;
  IF NEW.status = 'cancelled' AND OLD.status <> 'cancelled' AND NEW.paid_amount > 0 THEN
    RAISE EXCEPTION 'PEMBAYARAN_MASIH_ADA: void pembayaran terlebih dahulu sebelum membatalkan invoice' USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_inv_lock BEFORE UPDATE ON invoices
  FOR EACH ROW EXECUTE FUNCTION fn_invoice_lock();

CREATE TABLE payments (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id    uuid NOT NULL REFERENCES branches(id),
  invoice_id   uuid NOT NULL REFERENCES invoices(id),
  method       payment_method NOT NULL,
  amount       bigint NOT NULL CHECK (amount > 0),
  paid_at      timestamptz NOT NULL DEFAULT now(),
  reference_no text,
  status       payment_status NOT NULL DEFAULT 'recorded',
  recorded_by  uuid REFERENCES users(id),
  void_reason  text,
  voided_by    uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  CHECK (status <> 'voided' OR void_reason IS NOT NULL)
);
CREATE INDEX ix_payments_invoice ON payments (invoice_id);
CREATE INDEX ix_payments_date    ON payments (branch_id, paid_at);
CREATE TRIGGER trg_pay_status BEFORE INSERT OR UPDATE OF status ON payments
  FOR EACH ROW EXECUTE FUNCTION fn_status_guard('payment');

-- Total pembayaran tercatat tidak boleh melebihi total invoice; invoice batal tidak menerima pembayaran
CREATE FUNCTION fn_payment_guard() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_total bigint; v_status invoice_status; v_paid bigint;
BEGIN
  IF NEW.status <> 'recorded' THEN RETURN NEW; END IF;
  SELECT total, status INTO v_total, v_status FROM invoices WHERE id = NEW.invoice_id FOR UPDATE;
  IF v_status = 'cancelled' THEN
    RAISE EXCEPTION 'INVOICE_BATAL: pembayaran tidak dapat dicatat pada invoice batal' USING ERRCODE = 'check_violation';
  END IF;
  SELECT COALESCE(sum(amount), 0) INTO v_paid FROM payments
   WHERE invoice_id = NEW.invoice_id AND status = 'recorded' AND id <> NEW.id;
  IF v_paid + NEW.amount > v_total THEN
    RAISE EXCEPTION 'PEMBAYARAN_MELEBIHI_TAGIHAN: sisa tagihan %, diminta %', v_total - v_paid, NEW.amount
      USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER trg_pay_guard BEFORE INSERT OR UPDATE OF amount, status ON payments
  FOR EACH ROW EXECUTE FUNCTION fn_payment_guard();

-- Status dan paid_amount invoice selalu diturunkan dari pembayaran tercatat (BR-11)
CREATE FUNCTION fn_invoice_recalc() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_id uuid := NEW.invoice_id; v_total bigint; v_status invoice_status; v_paid bigint; v_new invoice_status;
BEGIN
  SELECT total, status INTO v_total, v_status FROM invoices WHERE id = v_id FOR UPDATE;
  SELECT COALESCE(sum(amount), 0) INTO v_paid FROM payments WHERE invoice_id = v_id AND status = 'recorded';
  v_new := CASE WHEN v_status = 'cancelled' THEN v_status
                WHEN v_paid = 0 THEN 'issued'
                WHEN v_paid < v_total THEN 'partially_paid'
                ELSE 'paid' END;
  UPDATE invoices SET paid_amount = v_paid, status = v_new WHERE id = v_id;
  RETURN NULL;
END $$;
CREATE TRIGGER trg_pay_recalc AFTER INSERT OR UPDATE OF amount, status ON payments
  FOR EACH ROW EXECUTE FUNCTION fn_invoice_recalc();

CREATE VIEW v_daily_cash AS
SELECT branch_id, (paid_at AT TIME ZONE 'Asia/Jakarta')::date AS day, method, count(*) AS n, sum(amount) AS total
  FROM payments WHERE status = 'recorded' GROUP BY 1, 2, 3;

-- ---------------------------------------------------------------------
-- 10b. ANTREAN PERSETUJUAN OWNER (OWN-05): penyesuaian stok, pembatalan invoice, void pembayaran,
--      perubahan harga, diskon di atas ambang, posting opname. Bukan sama dengan tabel approvals
--      (persetujuan estimasi oleh pelanggan).
-- ---------------------------------------------------------------------
CREATE TABLE approval_requests (
  id            uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  branch_id     uuid NOT NULL REFERENCES branches(id),
  request_type  text NOT NULL CHECK (request_type IN
                ('stock_adjustment','opname_post','invoice_cancel','payment_void','price_change','discount')),
  entity_type   text NOT NULL,
  entity_id     uuid,
  payload       jsonb NOT NULL DEFAULT '{}',          -- nilai usulan; diterapkan aplikasi setelah disetujui
  reason        text NOT NULL,
  status        request_status NOT NULL DEFAULT 'pending',
  requested_by  uuid REFERENCES users(id) DEFAULT fn_app_user(),
  decided_by    uuid REFERENCES users(id),
  decided_at    timestamptz,
  decision_note text,
  created_at timestamptz NOT NULL DEFAULT now(), created_by uuid REFERENCES users(id),
  updated_at timestamptz NOT NULL DEFAULT now(), updated_by uuid REFERENCES users(id),
  CHECK (status IN ('pending','cancelled') OR (decided_by IS NOT NULL AND decided_at IS NOT NULL))
);
CREATE INDEX ix_approval_requests_open ON approval_requests (branch_id, status, created_at);

-- ---------------------------------------------------------------------
-- 11. AUDIT LOG OTOMATIS (jaring pengaman di basis data; aplikasi tetap mencatat alasan)
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_audit() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_old jsonb; v_new jsonb; v_id uuid;
BEGIN
  IF TG_OP IN ('UPDATE','DELETE') THEN v_old := to_jsonb(OLD) - 'password_hash' - 'two_factor_secret'; END IF;
  IF TG_OP IN ('INSERT','UPDATE') THEN v_new := to_jsonb(NEW) - 'password_hash' - 'two_factor_secret'; END IF;
  IF TG_OP = 'UPDATE' AND (v_old - 'updated_at' - 'updated_by') = (v_new - 'updated_at' - 'updated_by') THEN
    RETURN NULL;                                           -- tidak ada perubahan bermakna
  END IF;
  v_id := NULLIF(COALESCE(v_new, v_old) ->> 'id', '')::uuid;
  INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_value, new_value, reason, ip_address)
  VALUES (fn_app_user(), TG_OP, TG_TABLE_NAME, v_id, v_old, v_new,
          NULLIF(current_setting('app.reason', true), ''), NULLIF(current_setting('app.ip', true), '')::inet);
  RETURN NULL;
END $$;

CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON users             FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR DELETE           ON user_roles        FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON workshop_settings FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON services          FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON spareparts        FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT                     ON stock_movements   FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON invoices          FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON payments          FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON work_orders       FOR EACH ROW EXECUTE FUNCTION fn_audit();
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON approval_requests FOR EACH ROW EXECUTE FUNCTION fn_audit();

CREATE TRIGGER trg_audit_immutable BEFORE UPDATE OR DELETE ON audit_logs    FOR EACH ROW EXECUTE FUNCTION fn_immutable();
CREATE TRIGGER trg_history_immutable BEFORE UPDATE OR DELETE ON status_history FOR EACH ROW EXECUTE FUNCTION fn_immutable();
CREATE TRIGGER trg_approvals_immutable BEFORE UPDATE OR DELETE ON approvals  FOR EACH ROW EXECUTE FUNCTION fn_immutable();

-- Data bertransaksi tidak dihapus (soft delete / status)
DO $$
DECLARE t text;
BEGIN
  FOREACH t IN ARRAY ARRAY['customers','vehicles','bookings','intakes','work_orders','estimates',
                           'invoices','payments','spareparts','services','goods_receipts','stock_opnames']
  LOOP
    EXECUTE format('CREATE TRIGGER trg_nodelete BEFORE DELETE ON %I FOR EACH ROW EXECUTE FUNCTION fn_block_delete()', t);
  END LOOP;
END $$;

-- updated_at / created_by / updated_by otomatis untuk semua tabel yang memilikinya
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT c.table_name FROM information_schema.columns c
             JOIN pg_tables p ON p.tablename = c.table_name AND p.schemaname = 'public'
            WHERE c.table_schema = 'public' AND c.column_name = 'updated_at'
  LOOP
    EXECUTE format('CREATE TRIGGER trg_touch BEFORE INSERT OR UPDATE ON %I FOR EACH ROW EXECUTE FUNCTION fn_touch()', r.table_name);
  END LOOP;
END $$;

COMMIT;
