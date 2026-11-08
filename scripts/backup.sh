#!/usr/bin/env bash
# KaGeo — backup database (PostgreSQL), file upload (storage/app), dan .env.
# Pemakaian: ./scripts/backup.sh   (jalankan dari mana saja; KEEP_DAYS=14 default)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

[ -f .env ] || { echo "ERROR: .env tidak ditemukan di $ROOT" >&2; exit 1; }

# Ambil nilai dari .env (tanpa meng-eksekusi file)
env_get() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

DB_HOST="$(env_get DB_HOST)"; DB_PORT="$(env_get DB_PORT)"
DB_NAME="$(env_get DB_DATABASE)"; DB_USER="$(env_get DB_USERNAME)"
export PGPASSWORD="$(env_get DB_PASSWORD)"

KEEP_DAYS="${KEEP_DAYS:-14}"
DEST="$ROOT/backups/$(date +%F_%H%M)"
mkdir -p "$DEST"
umask 077

echo "[backup] database $DB_NAME ..."
pg_dump -h "${DB_HOST:-127.0.0.1}" -p "${DB_PORT:-5432}" -U "$DB_USER" "$DB_NAME" | gzip > "$DEST/db.sql.gz"

echo "[backup] storage/app ..."
tar czf "$DEST/storage.tar.gz" -C storage/app .

echo "[backup] .env ..."
cp .env "$DEST/env.bak"

if [ -f VERSION ]; then cp VERSION "$DEST/VERSION"; fi

# Hapus backup lama
find "$ROOT/backups" -mindepth 1 -maxdepth 1 -type d -mtime +"$KEEP_DAYS" -exec rm -rf {} +

echo "[backup] selesai: $DEST"

