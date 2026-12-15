#!/usr/bin/env bash
# Memverifikasi skema PostgreSQL pada database KOSONG yang dibuat khusus untuk uji.
# Pakai:  DATABASE_URL=postgresql://user:pass@host:5432/bengkel_verify scripts/verify-db.sh
# PERINGATAN: jangan arahkan ke database yang berisi data. Skrip ini menjalankan 01_schema.sql
# (membuat objek) lalu 02_seed.sql lalu 03_smoke_test.sql (tidak meninggalkan data; ROLLBACK).
set -euo pipefail

: "${DATABASE_URL:?Set DATABASE_URL ke database uji yang KOSONG}"
DIR="$(cd "$(dirname "$0")/../db" && pwd)"

existing=$(psql "$DATABASE_URL" -tAc "select count(*) from information_schema.tables where table_schema='public'")
if [ "$existing" != "0" ]; then
  echo "DITOLAK: database tidak kosong ($existing tabel di schema public)." >&2
  exit 2
fi

psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q -f "$DIR/01_schema.sql"
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q -f "$DIR/02_seed.sql"
out=$(psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q -f "$DIR/03_smoke_test.sql")
echo "$out" | tail -6

gagal=$(psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q -t -A -f "$DIR/03_smoke_test.sql" | grep -E '^[0-9]+\|[0-9]+$' | tail -1 | cut -d'|' -f2)
if [ "${gagal:-x}" != "0" ]; then
  echo "GAGAL: ada uji yang tidak lulus." >&2
  exit 1
fi
echo "-- uji perjalanan (04_journey_test.sql) --"
gagal2=$(psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q -t -A -f "$DIR/04_journey_test.sql" | grep -E '^[0-9]+\|[0-9]+$' | tail -1 | cut -d'|' -f2)
if [ "${gagal2:-x}" != "0" ]; then
  echo "GAGAL: ada uji perjalanan yang tidak lulus." >&2
  psql "$DATABASE_URL" -q -f "$DIR/04_journey_test.sql" | grep GAGAL >&2 || true
  exit 1
fi
echo "OK: seluruh uji asap dan uji perjalanan lulus."
