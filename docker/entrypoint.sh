#!/bin/sh
# KaGeo — entrypoint container app (php-fpm), juga dipakai queue & scheduler.
#
# Alur boot:
#   1. Tunggu Postgres siap.
#   2. Pastikan struktur storage/ ada (volume bisa kosong saat deploy fresh).
#   3. storage:link (idempotent).
#   4. HANYA di service dengan RUN_MIGRATIONS=true: migrate + seed sekali (fresh).
#   5. Bangun cache config/route/view.
#   6. exec CMD (php-fpm / queue:work / scheduler loop).
set -e
cd /var/www/html

log() { echo "[entrypoint] $*"; }

# ---------------------------------------------------------------------------
# 1. Tunggu Postgres
# ---------------------------------------------------------------------------
DB_HOST="${DB_HOST:-postgres}"
DB_PORT="${DB_PORT:-5432}"
log "menunggu Postgres di ${DB_HOST}:${DB_PORT} ..."
until pg_isready -h "${DB_HOST}" -p "${DB_PORT}" >/dev/null 2>&1; do
    sleep 2
done
log "Postgres siap."

# ---------------------------------------------------------------------------
# 2. Struktur storage (volume mungkin kosong saat fresh) + kepemilikan
# ---------------------------------------------------------------------------
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/app/public \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# ---------------------------------------------------------------------------
# 3. Symlink public/storage -> ../storage/app/public (idempotent)
# ---------------------------------------------------------------------------
php artisan storage:link 2>/dev/null || true

# ---------------------------------------------------------------------------
# 4. Migrasi + seed (hanya sekali, hanya di service app)
#    Marker disimpan di storage volume (persisten) -> tidak re-seed tiap restart.
# ---------------------------------------------------------------------------
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    log "menjalankan migrate ..."
    php artisan migrate --force

    if [ "${RUN_SEED:-true}" = "true" ] && [ ! -f storage/.seeded ]; then
        log "database fresh -> seeding (Shield/User/UmurGeologi + master data) ..."
        # Bootstrap wajib: role/permission + akun admin + data referensi.
        php artisan db:seed --force || true
        # Master data untuk import (kelompok/jenis/subjenis/storage/lantai) + contoh.
        php artisan db:seed --class=MasterDataDummySeeder --force || true
        touch storage/.seeded
        log "seeding selesai (admin default: admin@admin.com / password)."
    else
        log "lewati seeding (marker storage/.seeded ada atau RUN_SEED=false)."
    fi
fi

# ---------------------------------------------------------------------------
# 5. Cache produksi (tiap container punya bootstrap/cache sendiri; tidak balapan)
# ---------------------------------------------------------------------------
php artisan package:discover --ansi 2>/dev/null || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

log "siap. menjalankan: $*"
exec "$@"
