#!/usr/bin/env bash
# Gerbang penerimaan E0 untuk MANUSIA: memeriksa bahwa kerangka teknis ada dan sesuai pagar pengaman.
# Jalankan di akar repositori setelah agen melapor E0 selesai:  scripts/check-e0.sh
# Opsional: RUN_TESTS=1 untuk juga menjalankan Pest; VERIFY_DATABASE_URL=... untuk menjalankan verify-db.sh pada DB KOSONG.
set -u
cd "$(dirname "$0")/.."
fail=0
ok()  { echo "  [OK]      $1"; }
bad() { echo "  [GAGAL]   $1"; fail=1; }

echo "== Berkas wajib E0 =="
for f in AGENTS.md composer.json artisan docker-compose.yml .env.example docs/DEV.md docs/DECISIONS-LOG.md db/CHANGELOG.md tests/Pest.php \
         app/Support/DbContext.php app/Support/ErrorMapper.php app/Support/StatusMachine.php; do
  [ -e "$f" ] && ok "$f" || bad "$f tidak ada"
done
if ls .github/workflows/*.y*ml >/dev/null 2>&1 || [ -f scripts/ci.sh ]; then ok "konfigurasi CI"; else bad "konfigurasi CI tidak ada (.github/workflows/*.yml atau scripts/ci.sh)"; fi
if ls database/migrations/* >/dev/null 2>&1 && grep -lE "01_schema\.sql" database/migrations/* >/dev/null 2>&1; then ok "migrasi baseline merujuk db/01_schema.sql"; else bad "migrasi baseline yang membaca db/01_schema.sql tidak ditemukan"; fi

echo "== DbContext dan pemetaan galat =="
if [ -f app/Support/DbContext.php ]; then
  for k in "app.user_id" "app.reason" "app.ip" "set_config"; do grep -q "$k" app/Support/DbContext.php && ok "DbContext memuat $k" || bad "DbContext tidak memuat $k"; done
fi
if [ -d app ]; then
  for c in $(grep -oE "RAISE EXCEPTION '[A-Z_]+:" db/01_schema.sql | sed -E "s/RAISE EXCEPTION '//; s/://" | sort -u); do
    grep -RIq "$c" app && ok "kode galat $c dipetakan" || bad "kode galat $c belum dipetakan di app/"
  done
fi

echo "== Dokumen pendukung =="
if [ -f docs/DEV.md ]; then
  for k in "PHP" "Laravel" "PostgreSQL" "migrasi"; do grep -qi "$k" docs/DEV.md && ok "DEV.md menyebut $k" || bad "DEV.md tidak menyebut $k"; done
fi

echo "== Aturan emas =="
scripts/check-repo-rules.sh | sed 's/^/  /'
[ "${PIPESTATUS[0]}" -ne 0 ] && fail=1

if [ "${RUN_TESTS:-0}" = "1" ]; then
  echo "== Tes =="
  if [ -x vendor/bin/pest ]; then vendor/bin/pest && ok "Pest lulus" || bad "Pest gagal"; else bad "vendor/bin/pest tidak ada"; fi
fi
if [ -n "${VERIFY_DATABASE_URL:-}" ]; then
  echo "== verify-db (database KOSONG) =="
  DATABASE_URL="$VERIFY_DATABASE_URL" scripts/verify-db.sh && ok "verify-db lulus" || bad "verify-db gagal"
fi

echo
if [ $fail -ne 0 ]; then echo "E0 BELUM LOLOS. Kembalikan ke agen dengan daftar [GAGAL] di atas."; exit 1; fi
echo "E0 LOLOS pemeriksaan otomatis. Lanjutkan dengan tinjauan manual (README bagian 'Setelah tiap epik')."; exit 0
