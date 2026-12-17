#!/usr/bin/env bash
# scripts/restore.sh - Pemulihan basis data dari berkas cadangan terenkripsi
# Hanya dijalankan pada database uji/staging, TIDAK pada produksi tanpa perintah eksplisit.
#
# Konfigurasi melalui variabel lingkungan:
#   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
#   BACKUP_ENCRYPTION_KEY (wajib untuk dekripsi)
#   BACKUP_FILE (berkas cadangan yang akan dipulihkan, wajib)
#
set -euo pipefail

BACKUP_FILE="${BACKUP_FILE:-}"

if [ -z "${BACKUP_FILE}" ]; then
  echo "[restore] ERROR: Variabel BACKUP_FILE harus diisi." >&2
  echo "[restore] Contoh: BACKUP_FILE=/var/backups/bengkel/bengkel_ku_20261217_010000.sql.gz.enc ./scripts/restore.sh" >&2
  exit 1
fi

if [ ! -f "${BACKUP_FILE}" ]; then
  echo "[restore] ERROR: Berkas cadangan tidak ditemukan: ${BACKUP_FILE}" >&2
  exit 1
fi

for v in DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD BACKUP_ENCRYPTION_KEY; do
  if [ -z "${!v:-}" ]; then
    echo "[restore] ERROR: Variabel ${v} harus diisi." >&2
    exit 1
  fi
done

echo "[restore] Memulai pemulihan basis data ${DB_DATABASE} dari ${BACKUP_FILE}"

# Verifikasi integritas cadangan sebelum pemulihan
HASH_FILE="${BACKUP_FILE}.sha256"
if [ -f "${HASH_FILE}" ]; then
  echo "[restore] Memeriksa integritas berkas cadangan..."
  if ! sha256sum -c "${HASH_FILE}" >/dev/null 2>&1; then
    echo "[restore] ERROR: Pemeriksa integritas gagal. Berkas cadangan mungkin rusak." >&2
    exit 1
  fi
  echo "[restore] Integritas berkas cadangan valid."
fi

export PGPASSWORD="${DB_PASSWORD}"

# Dekripsi dan gunakan pg_restore atau psql
openssl enc -d -aes-256-cbc -pbkdf2 -pass pass:"${BACKUP_ENCRYPTION_KEY}" -in "${BACKUP_FILE}" \
  | gunzip \
  | psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USERNAME}" -d "${DB_DATABASE}" --set ON_ERROR_STOP=on

unset PGPASSWORD

echo "[restore] Pemulihan berhasil pada $(date -Iseconds)"
