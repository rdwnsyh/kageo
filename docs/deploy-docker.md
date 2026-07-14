# Deploy KaGeo dengan Docker (subpath `/kageo`)

Panduan menjalankan **koleksi-mg / KaGeo** di produksi memakai Docker Compose —
seluruh stack (app, nginx, queue, scheduler, PostgreSQL, Redis) dalam container,
sekali `up` langsung jadi. Ditujukan untuk **VPS baru dengan data fresh**.

> Untuk deploy bare-metal (nginx + php-fpm host, tanpa Docker), lihat
> [`deploy-subpath.md`](deploy-subpath.md). Dokumen ini **alternatif**, bukan pengganti.

---

## 1. Arsitektur

```
        Proxy / F5  (terminasi TLS, teruskan HTTP)
             │  http://VPS:${WEB_PORT}
             ▼
   ┌─────────────────┐      fastcgi      ┌──────────────────────┐
   │  web  (nginx)    │ ────────────────▶ │  app  (php 8.4-fpm)  │
   │  render /kageo   │   app:9000        │  Laravel + Filament  │
   └─────────────────┘                    └──────────────────────┘
             │ serve /kageo/storage/*                │
             └──────────  volume storage-data  ──────┤
                                                     │
        queue (queue:work) ── scheduler (schedule:run) ── image sama dgn app
                                                     │
             ┌──────────────┐      ┌──────────────┐
             │  postgres    │      │    redis     │
             │ vol pg-data  │      │ vol redis-…  │
             └──────────────┘      └──────────────┘
```

**Kenapa subpath tetap jalan:** nginx meneruskan URI asli `/kageo/...` ke PHP;
`App\Http\Middleware\ForceBasePath` yang meng-strip prefix dan memaksa
`URL::forceRootUrl(host + /kageo)`. Jadi akses via **domain (lewat proxy)** maupun
**IP langsung** dua-duanya bekerja identik.

---

## 2. Prasyarat (di VPS)

- Docker Engine + plugin Compose v2 (`docker compose version`).
- Port `${WEB_PORT}` (default `8080`) bebas, dan proxy/F5 di depan mengarah ke sana.
- Cukup disk untuk image + volume (DB, upload).

---

## 3. Struktur file Docker

| File | Fungsi |
|---|---|
| `Dockerfile` | Multi-stage, 2 target: `app` (php-fpm) & `web` (nginx). |
| `docker-compose.yml` | 6 service + volume `pg-data`, `redis-data`, `storage-data`. |
| `docker/nginx/default.conf.template` | Config nginx (di-render saat start; subpath dari env). |
| `docker/php/php.ini`, `opcache.ini` | Tuning PHP produksi. |
| `docker/entrypoint.sh` | Wait-DB → storage:link → migrate/seed → cache → start. |
| `.env.docker` | Semua konfigurasi runtime (**wajib disesuaikan**). |
| `.dockerignore` | Menjaga vendor/node_modules/.env keluar dari image. |

---

## 4. 🔀 Saklar subpath vs root — SATU variabel

Diatur **hanya** oleh `APP_BASE_PATH` di `.env.docker`. Nilai ini otomatis
menggerakkan **Laravel** (ForceBasePath) **dan** **nginx** (via `BASE_LOCATION`/
`BASE_PREFIX` yang diturunkan compose ke container web).

| `.env.docker` | Diakses di | nginx location |
|---|---|---|
| `APP_BASE_PATH=/kageo` | `https://domain/kageo` | `location /kageo` |
| `APP_BASE_PATH=` (kosong) | `https://domain` (root) | `location /` |

Ganti nilainya, lalu:

```bash
docker compose --env-file .env.docker up -d   # cukup restart, TANPA rebuild
```

nginx me-render ulang template dari env, dan entrypoint app membangun ulang
config cache. (Kalau ganti path, akses lama akan 404 — wajar.)

> Ganti subpath jadi mis. `/koleksi`? Cukup `APP_BASE_PATH=/koleksi`. Tidak ada
> path yang di-hardcode di nginx.

---

## 5. Deploy pertama (fresh)

```bash
# 1) Clone repo di VPS
git clone <repo> koleksi-mg && cd koleksi-mg

# 2) Siapkan environment
cp .env.docker .env.docker.local   # opsional; atau edit .env.docker langsung
#   WAJIB isi/ubah di .env.docker:
#   - APP_URL         = domain publik final (tanpa /kageo)
#   - APP_BASE_PATH   = /kageo  (atau kosong untuk root)
#   - DB_PASSWORD     = password kuat
#   - WEB_PORT        = port yang diarah proxy/F5
#   - CAS_*           = sesuaikan server SSO
$EDITOR .env.docker

# 3) Build image (app + web)
docker compose --env-file .env.docker build

# 4) Generate APP_KEY, lalu tempel hasilnya ke APP_KEY= di .env.docker
docker compose --env-file .env.docker run --rm app php artisan key:generate --show
$EDITOR .env.docker      # APP_KEY=base64:....

# 5) Jalankan semua service
docker compose --env-file .env.docker up -d

# 6) Pantau boot (migrate + seed jalan otomatis di service app)
docker compose --env-file .env.docker logs -f app
```

Saat DB fresh, entrypoint `app` menjalankan **sekali**:
`migrate --force` → `db:seed` (Shield/role, User/admin, UmurGeologi) →
`MasterDataDummySeeder` (master data + contoh). Ditandai file `storage/.seeded`
(di volume) supaya tidak re-seed saat restart.

Akses: `http://<VPS>:<WEB_PORT>/kageo` (atau lewat domain proxy).

> **Tip `--env-file`:** selalu sertakan `--env-file .env.docker` agar substitusi
> `${...}` di compose (postgres, WEB_PORT, subpath) memakai file yang sama dengan
> yang di-inject ke container. Biar tidak ketik berulang, bisa buat alias atau
> symlink `ln -s .env.docker .env`.

---

## 6. Kredensial default & keamanan

Seeder membuat akun UAT, **password semua = `password`**:

| Email | Peran |
|---|---|
| `admin@admin.com` | Administrator (login utama) |
| `adminkoleksi@kageo.id` | Admin Koleksi |
| `dataentry@kageo.id` | Data Entry |

⚠️ **Untuk produksi nyata:**
- Ganti password admin segera setelah login pertama.
- Set `RUN_SEED=false` bila tidak ingin data contoh, lalu buat user manual.
- Pastikan `APP_DEBUG=false` dan `APP_KEY` terisi.
- Gunakan `DB_PASSWORD` yang kuat (dipakai container postgres & app).

---

## 7. Operasi harian

> **Ada `Makefile`** — semua perintah di bawah punya shortcut yang otomatis
> menyertakan `--env-file .env.docker`. Jalankan `make help` untuk daftar lengkap.
> Contoh: `make build`, `make up`, `make deploy`, `make logs s=queue`,
> `make artisan cmd="route:list"`, `make key`, `make backup-db`, `make fresh`.

```bash
# tanpa Makefile — jalankan dengan --env-file agar konsisten
alias dc='docker compose --env-file .env.docker'

dc ps                         # status service
dc logs -f app                # log app (php-fpm/entrypoint)
dc logs -f queue              # log worker
dc exec app php artisan ...   # artisan apa pun
dc exec app php artisan tinker
dc restart app web            # restart setelah ubah .env.docker
```

**Deploy versi baru (setelah git pull):**
```bash
dc build            # rebuild image dari kode terbaru
dc up -d            # recreate container; entrypoint migrate + re-cache
```
OPcache `validate_timestamps=0`, jadi kode baru terbaca setelah container
di-recreate (langkah `up -d` sudah menangani).

**Import Data Koleksi (UI Filament):** master data sudah ter-seed; contoh CSV ada
di `database/data/dummy-koleksi.csv`. Lihat bagian Import di `deploy-subpath.md`.

---

## 8. Persistensi & backup

Data hidup di named volume — **aman saat container di-rebuild/di-recreate**:

| Volume | Isi |
|---|---|
| `pg-data` | Database PostgreSQL |
| `redis-data` | Redis (session/AOF) |
| `storage-data` | Upload (foto profil, gambar, dokumen) + `storage/.seeded` |

**Backup DB:**
```bash
dc exec -T postgres pg_dump -U kageo kageo | gzip > backup-$(date +%F).sql.gz
```
**Restore DB:**
```bash
gunzip -c backup.sql.gz | dc exec -T postgres psql -U kageo -d kageo
```
**Backup upload:**
```bash
docker run --rm -v kageo_storage-data:/data -v "$PWD":/out alpine \
  tar czf /out/storage-$(date +%F).tar.gz -C /data .
```
> Nama volume diprefiks nama project (`kageo_`). Cek: `docker volume ls`.

---

## 9. Di belakang proxy / F5

Container `web` berbicara **HTTP** di `WEB_PORT`; TLS diterminasi proxy/F5.
Arahkan proxy ke `http://<VPS>:<WEB_PORT>` dan teruskan header:

```
proxy_set_header Host              $host;
proxy_set_header X-Real-IP         $remote_addr;
proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

- `SESSION_SECURE_COOKIE=false` (default) cocok saat trafik ke container HTTP.
  Set `true` hanya bila end-to-end benar-benar HTTPS.
- Prefix `/kageo` **tidak perlu** di-strip proxy — biarkan utuh, app yang urus.
  (Kalau proxy justru menghapus `/kageo`, kosongkan `APP_BASE_PATH` — tapi akses
  via IP langsung ke `/kageo` jadi tidak berlaku.)

---

## 10. Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| `app` restart / "APP_KEY" error | `APP_KEY` kosong di `.env.docker`. Isi dari `key:generate --show`, `up -d` ulang. |
| Gambar/foto 404 di `/kageo` atau via IP | Sudah ditangani: `Storage::url` root-relative (`/kageo/storage`). Pastikan `APP_BASE_PATH` benar & container `web` sudah restart. |
| CSS/JS Filament 404 | Asset vite ada di image (`public/build`). Rebuild bila kode berubah: `dc build`. |
| 405/404 di `/kageo` | `BASE_LOCATION`/`BASE_PREFIX` tak ter-set → jalankan compose dengan `--env-file .env.docker`. |
| Login "Page Expired" (419) | Cek `SESSION_DRIVER=redis` & container redis hidup; `APP_URL`/proxy header benar. |
| Job import tak jalan | Cek `dc logs queue`; `QUEUE_CONNECTION=database` & `queue` service hidup. |
| Re-seed tak mau jalan | Marker `storage/.seeded` ada. Hapus di volume atau `down -v` (HATI-HATI: hapus semua data) untuk benar-benar fresh. |
| Ganti subpath tak berefek | Restart container `web` & `app` setelah ubah `APP_BASE_PATH`. |

**Reset total (buang semua data & mulai fresh):**
```bash
dc down -v          # -v menghapus volume DB/redis/storage — TIDAK bisa dibatalkan
dc build && dc up -d
```

---

## 11. Catatan desain

- Satu `Dockerfile` menghasilkan dua image (`target: app` & `target: web`); nginx
  hanya membawa `public/` + symlink `storage`, PHP diteruskan ke `app:9000`.
- Symlink `public/storage` dibuat **saat build** agar salinan `public/` di image
  nginx sudah membawanya; volume `storage-data` di-mount di app (rw) & web (ro).
- `migrate`/`seed` hanya dijalankan service **app** (`RUN_MIGRATIONS=true`); queue
  & scheduler `false` supaya tidak balapan migrasi.
- Subpath 100% dari `APP_BASE_PATH` — tidak ada path yang di-hardcode.
