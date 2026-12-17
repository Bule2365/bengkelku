#!/usr/bin/env bash
# scripts/backup.sh - Cadangan basis data harian terenkripsi
# Digunakan oleh scheduler harian (A15) dan latihan restore E9.
#
# Konfigurasi melalui variabel lingkungan atau berkas .env:
#   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
#   BACKUP_DIR (default: /var/backups/bengkel)
#   BACKUP_ENCRYPTION_KEY (wajib untuk enkripsi)
#   BACKUP_REMOTE_HOST (opsional: salinan ke server luar via scp)
#   BACKUP_REMOTE_DIR (opsional: direktori tujuan di server luar)
#   RETENTION_DAYS (default: 30)
#
# Keluaran:
#   ${BACKUP_DIR}/bengkel_ku_YYYYMMDD_HHMMSS.sql.gz.enc
#   ${BACKUP_DIR}/bengkel_ku_YYYYMMDD_HHMMSS.sql.gz.enc.sha256

set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/bengkel}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
DUMP_FILE="${BACKUP_DIR}/bengkel_ku_${TIMESTAMP}.sql.gz.enc"
HASH_FILE="${DUMP_FILE}.sha256"

mkdir -p "${BACKUP_DIR}"

echo "[backup] Memulai cadangan basis data bengkel_ku pada $(date -Iseconds)"

# Validasi variabel wajib
for v in DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD BACKUP_ENCRYPTION_KEY; do
  if [ -z "${!v:-}" ]; then
    echo "[backup] ERROR: Variabel ${v} harus diisi." >&2
    exit 1
  fi
done

# Dump basis data dengan pg_dump
export PGPASSWORD="${DB_PASSWORD}"

pg_dump \
  -h "${DB_HOST}" \
  -p "${DB_PORT}" \
  -U "${DB_USERNAME}" \
  -d "${DB_DATABASE}" \
  --no-owner \
  --no-privileges \
  --verbose \
  | gzip \
  | openssl enc -aes-256-cbc -salt -pbkdf2 -pass pass:"${BACKUP_ENCRYPTION_KEY}" \
  > "${DUMP_FILE}"

unset PGPASSWORD

if [ ! -s "${DUMP_FILE}" ]; then
  echo "[backup] ERROR: Berkas cadangan kosong, pembuatan gagal." >&2
  exit 1
fi

# Buat berkas pemeriksa integritas (sha256)
sha256sum "${DUMP_FILE}" > "${HASH_FILE}"

echo "[backup] Cadangan berhasil: ${DUMP_FILE}"
echo "[backup] Pemeriksa integritas: ${HASH_FILE}"

# Salinan ke server luar (opsional)
if [ -n "${BACKUP_REMOTE_HOST:-}" ] && [ -n "${BACKUP_REMOTE_DIR:-}" ]; then
  echo "[backup] Menyalin ke server luar ${BACKUP_REMOTE_HOST}:${BACKUP_REMOTE_DIR}"
  scp "${DUMP_FILE}" "${HASH_FILE}" "${BACKUP_REMOTE_HOST}:${BACKUP_REMOTE_DIR}/"
  echo "[backup] Salinan luar berhasil."
fi

# Hapus cadangan lebih dari retensi (lokal)
find "${BACKUP_DIR}" -name 'bengkel_ku_*.sql.gz.enc' -mtime "+${RETENTION_DAYS}" -delete
find "${BACKUP_DIR}" -name 'bengkel_ku_*.sql.gz.enc.sha256' -mtime "+${RETENTION_DAYS}" -delete

# Jika ada server luar, hapus pula cadangan tua di sana (opsional, best effort)
if [ -n "${BACKUP_REMOTE_HOST:-}" ] && [ -n "${BACKUP_REMOTE_DIR:-}" ]; then
  ssh "${BACKUP_REMOTE_HOST}" "find ${BACKUP_REMOTE_DIR} -name 'bengkel_ku_*.sql.gz.enc' -mtime +${RETENTION_DAYS} -delete" 2>/dev/null || true
  ssh "${BACKUP_REMOTE_HOST}" "find ${BACKUP_REMOTE_DIR} -name 'bengkel_ku_*.sql.gz.enc.sha256' -mtime +${RETENTION_DAYS} -delete" 2>/dev/null || true
fi

echo "[backup] Selesai pada $(date -Iseconds)"
