# syntax=docker/dockerfile:1
#
# KaGeo (koleksi-mg) — image produksi, deploy di subpath /kageo.
# Multi-stage, DUA target dari satu Dockerfile:
#   - target "app" : PHP 8.4-fpm berisi seluruh kode + vendor + asset (juga
#                    dipakai untuk service queue & scheduler).
#   - target "web" : nginx yang menyajikan /kageo dan meneruskan PHP ke app:9000.
#
# Build (di VPS):  docker compose build
# Lihat dokumentasi lengkap di docs/deploy-docker.md
# ---------------------------------------------------------------------------

# ============================  base (php-fpm + ekstensi)  ===================
FROM php:8.4-fpm-bookworm AS base

# Installer ekstensi PHP siap-pakai (menangani lib sistem otomatis).
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/bin/
RUN install-php-extensions \
        pdo_pgsql pgsql \
        redis \
        gd \
        zip \
        intl \
        bcmath \
        exif \
        pcntl \
        opcache

# postgresql-client -> pg_isready untuk wait-for-db di entrypoint. git/unzip -> composer.
RUN apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client git unzip \
    && rm -rf /var/lib/apt/lists/*

# Composer (binary; versi PHP mengikuti image ini = 8.4, jadi platform check lolos).
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Tuning PHP produksi.
COPY docker/php/php.ini      /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/opcache.ini  /usr/local/etc/php/conf.d/zz-opcache.ini

# ============================  vendor (composer install)  ===================
FROM base AS vendor
COPY composer.json composer.lock ./
# --no-scripts: JANGAN bootstrap app (package:discover) saat build; dijalankan
# di entrypoint. --no-dev: tanpa dependensi dev.
RUN composer install \
        --no-dev --no-scripts --no-autoloader \
        --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ============================  assets (vite build)  =========================
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# ============================  app (final php-fpm)  =========================
FROM base AS app

# Kode aplikasi (public/build & public/storage dikecualikan via .dockerignore).
COPY . .
# vendor teroptimasi + asset hasil vite.
COPY --from=vendor  /var/www/html/vendor        ./vendor
COPY --from=assets  /app/public/build           ./public/build

# Symlink storage dibuat SAAT BUILD supaya salinan public/ yang di-COPY ke image
# nginx (target web) sudah membawa symlink -> saat runtime storage volume di-mount,
# /kageo/storage/* langsung resolve. Target: ../storage/app/public (relatif).
RUN rm -rf public/storage \
    && ln -s ../storage/app/public public/storage \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/app/public \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ============================  web (nginx)  =================================
FROM nginx:1.27-alpine AS web
# Template di-render saat start (envsubst) memakai BASE_LOCATION/BASE_PREFIX ->
# subpath dikontrol APP_BASE_PATH lewat docker-compose, tanpa rebuild image.
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
# Hanya butuh public/ (static + symlink storage). PHP diteruskan ke app:9000.
COPY --from=app /var/www/html/public /var/www/html/public
