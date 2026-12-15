#!/usr/bin/env bash
# Pemeriksaan otomatis aturan emas AGENTS.md yang dapat diperiksa mesin.
# Jalankan di akar repositori: scripts/check-repo-rules.sh
# Kode keluar 0 = tidak ada pelanggaran pasti; 1 = ada [GAGAL]. Baris [PERIKSA] = curiga, tinjau manual.
# Skrip ini PEMBANTU, bukan pengganti tinjauan manusia atau scripts/verify-db.sh.
set -u
cd "$(dirname "$0")/.."
fail=0; warned=0
ok()   { echo "  [OK]      $1"; }
bad()  { echo "  [GAGAL]   $1"; fail=1; }
warn() { echo "  [PERIKSA] $1"; warned=1; }
show() { echo "$1" | head -8 | sed 's/^/              /'; }

APP_DIRS=""; for d in app database/migrations routes resources; do [ -d "$d" ] && APP_DIRS="$APP_DIRS $d"; done

echo "Aturan 1 - berkas baseline db/ tidak berubah"
if [ -f db/CHECKSUMS.sha256 ] && (cd db && sha256sum -c CHECKSUMS.sha256 --quiet >/dev/null 2>&1); then
  ok "01_schema.sql, 02_seed.sql, 03_smoke_test.sql identik dengan baseline"
else
  bad "berkas db/ berubah atau CHECKSUMS.sha256 hilang/diubah (perubahan skema harus berupa migrasi baru)"
fi

if [ -z "$APP_DIRS" ]; then
  echo "(Belum ada kode aplikasi: pemeriksaan kode dilewati)"
else
  echo "Aturan 4 - tidak ada UPDATE/DELETE ke tabel append-only"
  h=$(grep -RInE "(UPDATE|DELETE[[:space:]]+FROM)[[:space:]]+\"?(stock_movements|audit_logs|status_history|approvals|invoice_items)\b" $APP_DIRS 2>/dev/null || true)
  h2=$(grep -RInE "(StockMovement|AuditLog|StatusHistory|InvoiceItem)::[^;]*->(update|delete|forceDelete)\(" $APP_DIRS 2>/dev/null || true)
  if [ -n "$h$h2" ]; then bad "ditemukan pola ubah/hapus tabel append-only"; show "$h"; show "$h2"; else ok "tidak ditemukan"; fi

  echo "Aturan 3 - stok tidak punya kolom saldo"
  h=$(grep -RInEi "spareparts[^;]*(add[[:space:]]+column|->(integer|decimal|bigInteger|float)\()[^;]*(stock|qty|saldo|on_hand)" database/migrations 2>/dev/null || true)
  if [ -n "$h" ]; then bad "migrasi menambah kolom saldo ke spareparts"; show "$h"; else ok "tidak ditemukan"; fi

  echo "Aturan 9 - tidak ada hapus pada data bertransaksi"
  h=$(grep -RInE "(Customer|Vehicle|Booking|Intake|WorkOrder|Estimate|Invoice|Payment|Sparepart|GoodsReceipt|StockOpname)\b[^;]*->(delete|forceDelete)\(\)" $APP_DIRS 2>/dev/null || true)
  h2=$(grep -RInE "DELETE[[:space:]]+FROM[[:space:]]+\"?(customers|vehicles|bookings|intakes|work_orders|estimates|invoices|payments|spareparts|services|goods_receipts|stock_opnames)\b" app 2>/dev/null || true)
  if [ -n "$h$h2" ]; then bad "ditemukan pola hapus data bertransaksi (gunakan is_active atau status)"; show "$h"; show "$h2"; else ok "tidak ditemukan"; fi

  echo "Aturan 2 - penulisan lewat DbContext (heuristik)"
  h=$(grep -RInE "DB::(insert|update|delete|statement|unprepared)\(" app 2>/dev/null | grep -v "^app/Support/" || true)
  if [ -n "$h" ]; then warn "DB:: tulis langsung di luar app/Support; pastikan berada di dalam DbContext::transaction"; show "$h"; else ok "tidak ada DB:: tulis di luar app/Support"; fi

  echo "Aturan 10 - uang bukan float (heuristik)"
  h=$(grep -RInE "(float|double)[^;]*(price|amount|total|cost|harga|subtotal|discount|tax)|(price|amount|total|cost|harga|subtotal|discount|tax)[a-z_]*[^;]*(\(float\)|: float)" app 2>/dev/null || true)
  if [ -n "$h" ]; then warn "kemungkinan float untuk uang; uang harus int rupiah"; show "$h"; else ok "tidak ditemukan"; fi

  echo "Keamanan - mass assignment dan rahasia"
  h=$(grep -RIn "unguard(" app 2>/dev/null || true)
  if [ -n "$h" ]; then bad "Model::unguard() ditemukan"; show "$h"; else ok "tidak ada unguard()"; fi
fi

echo "Aturan 11 - di luar lingkup MVP (heuristik pada composer.json)"
if [ -f composer.json ]; then
  h=$(grep -InEi "midtrans|xendit|doku|stripe|paypal|openai|anthropic|twilio|vonage|botman|chatbot|firebase|onesignal" composer.json || true)
  if [ -n "$h" ]; then warn "dependensi yang tampak di luar lingkup MVP (gateway, chatbot, notifikasi)"; show "$h"; else ok "tidak ada dependensi di luar lingkup yang terdeteksi"; fi
else ok "composer.json belum ada"; fi

echo "Aturan 13 - rahasia"
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  if git ls-files --error-unmatch .env >/dev/null 2>&1; then bad ".env ikut dilacak git"; else ok ".env tidak dilacak git"; fi
  h=$(git ls-files | grep -vE '\.(png|jpg|jpeg|gif|pdf|zip|ico|woff2?)$' | xargs -r grep -InE "AKIA[0-9A-Z]{16}|-----BEGIN ((RSA|EC|OPENSSH|DSA) )?PRIVATE KEY-----" 2>/dev/null || true)
  if [ -n "$h" ]; then bad "kunci privat atau kredensial cloud ditemukan di berkas terlacak"; show "$h"; else ok "tidak ada kunci privat di berkas terlacak"; fi
else
  warn "bukan repositori git; pemeriksaan rahasia dilewati"
fi

echo
if [ $fail -ne 0 ]; then echo "HASIL: ADA PELANGGARAN (lihat [GAGAL])."; exit 1; fi
if [ $warned -ne 0 ]; then echo "HASIL: tidak ada pelanggaran pasti, tetapi ada [PERIKSA] untuk ditinjau manusia."; exit 0; fi
echo "HASIL: bersih."; exit 0
