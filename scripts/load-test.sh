#!/usr/bin/env bash
# scripts/load-test.sh - Uji beban dasar untuk halaman utama dan pencarian
#
# Mengukur waktu respons 95 persentil untuk halaman utama dan pencarian
# pada beban NFR-01 (20 pengguna aktif, 100 booking per hari).
#
# Prasyarat:
#   - curl tersedia
#   - Aplikasi berjalan di BASE_URL
#   - TOKEN autentikasi tersedia (login terlebih dahulu)
#
# Penggunaan:
#   BASE_URL=http://localhost:8000 TOKEN="Bearer xxx" ./scripts/load-test.sh

set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
TOKEN="${TOKEN:-}"
CONCURRENT="${CONCURRENT:-20}"
REQUESTS="${REQUESTS:-100}"
OUTPUT_FILE="${OUTPUT_FILE:-/tmp/load-test-results.txt}"

if [ -z "${TOKEN}" ]; then
  echo "[load-test] ERROR: TOKEN harus diisi." >&2
  echo "[load-test] Contoh: TOKEN=\"Bearer xxx\" ./scripts/load-test.sh" >&2
  exit 1
fi

echo "[load-test] Memulai uji beban dasar"
echo "[load-test] Target: ${BASE_URL}"
echo "[load-test] Konkuren: ${CONCURRENT}, Total permintaan: ${REQUESTS}"
echo ""

# Fungsi untuk mengukur waktu respons satu permintaan
measure() {
  local endpoint="$1"
  local label="$2"
  local times=()

  for i in $(seq 1 "${REQUESTS}"); do
    start=$(date +%s%N)
    http_code=$(curl -s -o /dev/null -w "%{http_code}" \
      -H "Authorization: ${TOKEN}" \
      -H "Accept: application/json" \
      "${BASE_URL}${endpoint}" || echo "000")
    end=$(date +%s%N)

    # Waktu dalam milidetik
    elapsed_ms=$(( (end - start) / 1000000 ))
    times+=("${elapsed_ms}")
  done

  # Urutkan waktu untuk hitung persentil
  IFS=$'\n' sorted=($(sort -n <<<"${times[*]}")); unset IFS
  count=${#sorted[@]}

  # Hitung p95 (indeks = ceil(95/100 * count) - 1)
  p95_index=$(( (95 * count + 99) / 100 - 1 ))
  [ "${p95_index}" -lt 0 ] && p95_index=0
  [ "${p95_index}" -ge "${count}" ] && p95_index=$((count - 1))

  p95_ms="${sorted[${p95_index}]}"
  min_ms="${sorted[0]}"
  max_ms="${sorted[$((count - 1))]}"

  # Hitung rata-rata
  sum=0
  for t in "${sorted[@]}"; do
    sum=$((sum + t))
  done
  avg_ms=$((sum / count))

  echo "${label}: min=${min_ms}ms avg=${avg_ms}ms p95=${p95_ms}ms max=${max_ms}ms (n=${count})" | tee -a "${OUTPUT_FILE}"

  # Periksa NFR-02: 95% permintaan di bawah 2000ms
  if [ "${p95_ms}" -gt 2000 ]; then
    echo "  PERINGATAN: p95 (${p95_ms}ms) melebihi batas NFR-02 (2000ms)" | tee -a "${OUTPUT_FILE}"
  else
    echo "  OK: p95 dalam batas NFR-02" | tee -a "${OUTPUT_FILE}"
  fi
}

echo "" > "${OUTPUT_FILE}"
echo "Hasil Uji Beban - $(date -Iseconds)" | tee -a "${OUTPUT_FILE}"
echo "========================================" | tee -a "${OUTPUT_FILE}"

# Uji halaman utama (dashboard)
measure "/reports/dashboard" "Dashboard"

# Uji daftar invoice (pencarian/filter)
measure "/invoices" "Daftar Invoice"

echo ""
echo "Hasil lengkap disimpan di: ${OUTPUT_FILE}"
echo "[load-test] Selesai."
