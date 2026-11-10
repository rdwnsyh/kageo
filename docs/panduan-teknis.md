# Panduan Teknis Aplikasi KaGeo

Dokumen ini memuat panduan **instalasi**, **migrasi ke server production**, dan **backup** aplikasi KaGeo (Laravel 12 + Filament 3).
Versi aplikasi: lihat file `VERSION` (semantic versioning, tampil di footer aplikasi). Ringkasan di bagian 6.

Dokumen rujukan detail: [`deploy-docker.md`](deploy-docker.md), [`deploy-subpath.md`](deploy-subpath.md), [`versioning.md`](versioning.md).

---

## 1. Spesifikasi & Kebutuhan Sistem

### 1.1 Kebutuhan Perangkat Keras (Hardware / VM Requirements)

Aplikasi KaGeo mengelola basis data spesimen geologi nasional, aset digital resolusi tinggi (foto, dokumen), transaksi peminjaman, serta rekam jejak audit trail. Kebutuhan infrastruktur server (bare-metal maupun Virtual Machine / VPS) dibagi ke dalam dua kategori:

| Komponen | Spesifikasi Minimal (Staging / Beban Ringan) | Spesifikasi Rekomendasi (Production) |
|---|---|---|
| **CPU (Processor)** | 2 vCPU / Cores (min. 2.0 GHz) | 4 vCPU / Cores (2.4 GHz atau lebih tinggi) |
| **Memory (RAM)** | 4 GB | 8 GB – 16 GB * |
| **Storage (Penyimpanan)** | 50 GB SSD / NVMe | 100 GB – 250 GB SSD / NVMe (High IOPS) |
| **Arsitektur Jaringan** | 100 Mbps bandwidth | 1 Gbps port link, akses terproteksi reverse proxy / F5 |

*\* Catatan RAM: Alokasi 8 GB disarankan bila database PostgreSQL berada pada server terpisah, atau 16 GB bila seluruh stack aplikasi (Nginx, PHP-FPM, PostgreSQL, Redis, Queue Worker) berjalan dalam satu server/VM yang sama (single-node) untuk mengakomodasi buffer cache database dan pemrosesan queue.*

#### Rincian Alokasi Sumber Daya:
- **CPU (Processor)**:
  - Penanganan request HTTP konkurensi pengguna (Nginx + worker pool PHP-FPM).
  - Eksekusi background process queue worker (pemrosesan import massal data CSV koleksi, kompresi dan generate thumbnail gambar dengan library GD/WebP).
  - Eksekusi query relasional PostgreSQL dan pencarian katalog koleksi.
- **Memory (RAM)**:
  - **PHP-FPM Pool**: ~2 – 3 GB (menampung 20–40 worker proses concurrent `pm.max_children`).
  - **PostgreSQL Buffer**: ~2 – 4 GB (`shared_buffers`, `effective_cache_size`, dan `work_mem` untuk kalkulasi query).
  - **Redis Cache & Session**: ~512 MB – 1 GB (penyimpanan sesi login SSO dan token CSRF).
  - **OS & File System Cache**: ~2 – 4 GB (buffer I/O sistem operasi dan kernel Linux).
- **Storage (Penyimpanan)**:
  - **Sistem Operasi & Dependensi Aplikasi**: ~15 – 20 GB (OS Linux, runtime PHP, Composer vendor, Node modules / Docker image layers).
  - **Database PostgreSQL (`pg-data`)**: ~15 – 30 GB (data tabular spesimen geologi, taksonomi, NUP BMN, serta tabel `activity_log` audit trail).
  - **Penyimpanan Media & Dokumen (`storage/app/public`)**: ~50 – 150 GB (foto spesimen multi-angle resolusi tinggi, audio, video, dokumen PDF surat dinas dan KTP peminjam). *Catatan: Untuk kebutuhan arsip skala sangat besar, disk upload dapat dialihkan ke S3 Object Storage (lihat `s3-object-storage.md`).*
  - **Penyimpanan Backup Lokal & Rotasi**: ~25 – 50 GB (retensi arsip `db.sql.gz` dan `storage.tar.gz` selama 14 hari sebelum disinkronkan ke backup server terpisah).
  - **Tipe Disk**: Wajib menggunakan media **SSD atau NVMe** (minimal 3.000 IOPS) guna memastikan performa I/O baca-tulis stabil saat pencarian katalog koleksi publik dan pemrosesan import data.

### 1.2 Kebutuhan Perangkat Lunak & Sistem

| Komponen | Kebutuhan | Keterangan |
|---|---|---|
| OS | Linux (Ubuntu 22.04 / 24.04 LTS atau Debian 12) | 64-bit architecture |
| PHP | 8.4 atau 8.5 | Ekstensi: `pdo_pgsql`, `pgsql`, `redis`, `gd`, `zip`, `intl`, `bcmath`, `exif`, `pcntl`, `opcache` |
| Database | PostgreSQL 15 / 16 / 17 | Relational database engine utama |
| Cache & Session | Redis (session), PostgreSQL (cache & queue) | Redis in-memory store untuk sesi pengguna |
| Web Server | Nginx 1.22+ + PHP-FPM (atau Docker Compose) | Reverse proxy & web server (subpath `/kageo`) |
| Build Tools | Composer 2.x, Node.js 20+ & npm | Diperlukan saat instalasi manual untuk build aset Vite |
| Integrasi Eksternal | SSO I AM ESDM (Keycloak / CAS), API SIPEG, API Wilayah, SMTP ESDM | Koneksi jaringan internal / eksternal kementerian |

---

## 2. Panduan Instalasi

### 2.1 Opsi A — Docker (disarankan)

```bash
git clone <url-repo-gitlab.esdm.go.id> koleksi-mg && cd koleksi-mg
git checkout vX.Y.Z                       # gunakan tag rilis (lihat file VERSION)

$EDITOR .env.docker                       # isi APP_URL, APP_BASE_PATH, DB_PASSWORD, WEB_PORT, CAS_*
docker compose --env-file .env.docker build
docker compose --env-file .env.docker run --rm app php artisan key:generate --show
$EDITOR .env.docker                       # tempel hasil ke APP_KEY=
docker compose --env-file .env.docker up -d
docker compose --env-file .env.docker logs -f app    # migrate otomatis saat boot
```

Service: `web` (nginx), `app` (php-fpm), `queue`, `scheduler`, `postgres`, `redis`. Detail: `deploy-docker.md`.

### 2.2 Opsi B — Manual (nginx + php-fpm)

```bash
# 1. Ambil kode
git clone <url-repo-gitlab.esdm.go.id> /var/www/koleksi-mg && cd /var/www/koleksi-mg
git checkout vX.Y.Z

# 2. Dependensi
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 3. Environment
cp .env.example .env                      # lalu isi sesuai bagian 3 (checklist .env production)
php artisan key:generate

# 4. Database & storage
createdb koleksidb                        # atau lewat psql
php artisan migrate --force
php artisan db:seed --force               # hanya instalasi baru (role/permission & master data)
php artisan storage:link

# 5. Izin file
sudo chown -R www-data:www-data storage bootstrap/cache

# 6. Cache production
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Konfigurasi nginx (subpath `/kageo`) dan service queue worker systemd `kageo-queue`: lihat Lampiran A (nginx) dan `deploy-subpath.md` bagian 5 (queue worker).
Jalankan semua `php artisan` di server sebagai `www-data`.

### 2.3 Verifikasi instalasi

- Buka `https://<domain>/kageo` → halaman publik tampil, footer menampilkan `KaGeo vX.Y.Z`.
- Buka `https://<domain>/kageo/admin` → halaman login panel tampil.
- `php artisan about` → `Environment: production`, `Debug Mode: OFF`.

---

## 3. Checklist `.env` Production

| Variabel | Nilai production |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | terisi (jangan diganti setelah ada data terenkripsi) |
| `APP_URL` | domain saja, tanpa subpath |
| `APP_BASE_PATH` | `/kageo` (atau kosong untuk root) |
| `LOG_LEVEL` | `error` |
| `DB_*` | kredensial PostgreSQL production, password kuat |
| `SESSION_SECURE_COOKIE` | `true` bila seluruh akses HTTPS |
| `MAIL_*` | SMTP production (bukan sandbox Mailtrap) |
| `CAS_*` | host/service SSO production |
| `SIPEG_*`, `WILAYAH_*` | endpoint production; `WILAYAH_VERIFY_SSL=true` |
| `RECAPTCHA_*` | key untuk domain production |
| `ALLOWED_IPS` | daftar IP yang diizinkan |

> File `.env` berisi rahasia — jangan di-commit dan batasi izin (`chmod 640 .env`).

---

## 4. Panduan Migrasi ke Server Production

### 4.1 Persiapan
1. Pastikan server tujuan memenuhi spesifikasi perangkat keras (CPU, Memory, Storage) dan perangkat lunak pada bagian 1 serta DNS/proxy (F5) mengarah ke server.
2. Pada server **lama/staging**, buat backup penuh (bagian 5): database, `storage/app`, dan `.env`.
3. Bekukan perubahan data (mode maintenance): `php artisan down`.

### 4.2 Langkah migrasi

```bash
# --- Di server lama ---
php artisan down
./scripts/backup.sh                        # hasil: backups/<tanggal>/{db.sql.gz,storage.tar.gz,env.bak}
scp -r backups/<tanggal> user@server-baru:/tmp/

# --- Di server baru ---
# 1) Instal aplikasi (bagian 2) sampai langkah composer/npm, TANPA seed
# 2) Salin .env lalu sesuaikan nilai production (bagian 3)
# 3) Restore database
createdb koleksidb
gunzip -c /tmp/<tanggal>/db.sql.gz | psql -U <user> -d koleksidb
# 4) Restore file upload
tar xzf /tmp/<tanggal>/storage.tar.gz -C storage/app
php artisan storage:link
# 5) Migrasi skema versi terbaru + cache
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
# 6) Aktifkan queue worker
sudo systemctl enable --now kageo-queue
# 7) Buka kembali
php artisan up
```

Untuk Docker: restore DB dengan `gunzip -c db.sql.gz | docker compose --env-file .env.docker exec -T postgres psql -U kageo -d kageo`, dan upload ke volume `storage-data` (bagian 5.3).

### 4.3 Validasi pasca-migrasi
- [ ] Login (username/password dan SSO) berhasil.
- [ ] Data koleksi, gambar, dan dokumen tampil.
- [ ] Upload file & import data berjalan (queue worker hidup).
- [ ] Email notifikasi terkirim (SMTP production).
- [ ] Footer menampilkan versi yang benar.
- [ ] `storage/logs/laravel.log` tidak ada error baru.

### 4.4 Rollback
Jika gagal: arahkan kembali DNS/proxy ke server lama, jalankan `php artisan up` di server lama. Data server lama tidak diubah selama migrasi.

### 4.5 Update versi berikutnya
```bash
php artisan down
git fetch --tags && git checkout vX.Y.Z
composer install --no-dev --optimize-autoloader && npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl restart kageo-queue
php artisan up
```
Backup dulu sebelum update (bagian 5).

---

## 5. Panduan Backup

### 5.1 Yang harus di-backup

| Data | Lokasi | Frekuensi |
|---|---|---|
| Database PostgreSQL | DB `koleksidb` (Docker: volume `pg-data`) | Harian |
| File upload | `storage/app` (Docker: volume `storage-data`) | Harian |
| Konfigurasi | `.env` (+ `.env.docker`) | Setiap ada perubahan |
| Kode | Git (gitlab.esdm.go.id) + tag versi | Otomatis via git |

Redis hanya berisi session; tidak wajib di-backup.

### 5.2 Backup manual / otomatis (non-Docker)

Gunakan [`scripts/backup.sh`](../scripts/backup.sh):

```bash
chmod +x scripts/backup.sh
./scripts/backup.sh                 # hasil di backups/<YYYY-MM-DD_HHMM>/
```

Penjadwalan harian pukul 01:00 (cron user `www-data`):
```cron
0 1 * * * cd /var/www/koleksi-mg && ./scripts/backup.sh >> storage/logs/backup.log 2>&1
```
Skrip membaca kredensial dari `.env`, menghapus backup lebih tua dari `KEEP_DAYS` (default 14 hari).
**Salin hasil backup ke server/storage terpisah** (mis. `rsync`/object storage) agar tidak hilang bersama server.

### 5.3 Backup (Docker)

```bash
# Database
docker compose --env-file .env.docker exec -T postgres pg_dump -U kageo kageo | gzip > backup-$(date +%F).sql.gz     # atau: make backup-db

# File upload
docker run --rm -v kageo_storage-data:/data -v "$PWD":/out alpine tar czf /out/storage-$(date +%F).tar.gz -C /data .
```
Nama volume diprefiks nama project; cek dengan `docker volume ls`.

### 5.4 Restore

```bash
# Database (non-Docker) — ke database kosong
gunzip -c backups/<tanggal>/db.sql.gz | psql -U <user> -d koleksidb

# File upload
tar xzf backups/<tanggal>/storage.tar.gz -C storage/app

# Docker
gunzip -c backup.sql.gz | docker compose --env-file .env.docker exec -T postgres psql -U kageo -d kageo
docker run --rm -v kageo_storage-data:/data -v "$PWD":/in alpine tar xzf /in/storage-<tanggal>.tar.gz -C /data
```
Setelah restore: `php artisan optimize:clear` lalu `php artisan config:cache`.

### 5.5 Uji restore
Lakukan uji restore ke server staging minimal sekali per kuartal untuk memastikan backup dapat dipulihkan.

---

## 6. Informasi Versioning

Aplikasi memakai **Semantic Versioning** (`MAJOR.MINOR.PATCH`, contoh `1.0.0`).

| Bagian | Kapan dinaikkan |
|---|---|
| MAJOR | Perubahan besar / tidak kompatibel (mis. perubahan skema data yang butuh migrasi manual) |
| MINOR | Penambahan fitur yang kompatibel |
| PATCH | Perbaikan bug / keamanan kecil |

**Sumber versi:** file `VERSION` di root proyek, dibaca ke `config('app.version')`. Dapat di-override dengan env `APP_VERSION` (mis. dari pipeline CI).

**Tampilan di aplikasi:** teks `KaGeo vX.Y.Z` muncul di footer halaman publik, halaman login, dan panel admin. Setelah mengubah versi di server, jalankan `php artisan config:cache` agar terbaca.

**Prosedur rilis (gitlab.esdm.go.id):**
```bash
echo "1.1.0" > VERSION
git add VERSION && git commit -m "chore: release v1.1.0"
git tag -a v1.1.0 -m "KaGeo v1.1.0"
git push origin main --tags
```
Server production selalu di-deploy dari **tag** (`git checkout vX.Y.Z`), sehingga versi yang tampil di aplikasi sama dengan tag di repositori.

**Versi saat ini:** 1.0.0

---

## Lampiran A. Konfigurasi Nginx

### A.1 Manual (nginx + php-fpm, subpath `/kageo`)

File `/etc/nginx/sites-enabled/koleksi-mg` (sesuaikan `server_name`, path project, dan versi socket PHP-FPM):

```nginx
server {
    listen 80 default_server;
    server_name ngembangin.esdm.go.id;
    root /home/kolmusdev/koleksi-mg/public;
    index index.php;

    client_max_body_size 50m;            # batas upload (bawaan nginx hanya 1 MB)

    location /kageo {
        alias /home/kolmusdev/koleksi-mg/public;
        try_files $uri $uri/ @kageo;

        location ~ \.php$ {
            include fastcgi_params;      # menyediakan REQUEST_URI & QUERY_STRING
            fastcgi_param SCRIPT_FILENAME $request_filename;
            fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
            fastcgi_read_timeout 300;
        }
    }

    location @kageo {
        rewrite ^/kageo/(.*)$ /kageo/index.php last;
        rewrite ^/kageo$      /kageo/index.php last;
    }

    location ~ /\.(?!well-known).* { deny all; }   # sembunyikan file tersembunyi
}
```

> Jangan memakai `?/$1` pada `rewrite` — query string asli akan hilang dan upload file gagal (401).

Terapkan: `sudo nginx -t && sudo systemctl reload nginx`.
Untuk TLS, pasang sertifikat di server ini atau terminasi di proxy/F5 dan teruskan header `Host`, `X-Forwarded-For`, `X-Forwarded-Proto`.

### A.2 Docker

Template: `docker/nginx/default.conf.template` (sudah memuat `client_max_body_size 50m`). Subpath diatur oleh `APP_BASE_PATH` di `.env.docker`, tidak perlu mengedit nginx.
