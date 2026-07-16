# Deploy di Subpath (`https://domain/kageo`)

Dokumen ini mencerminkan **konfigurasi VPS produksi saat ini**
(`ngembangin.esdm.go.id` / `10.22.4.207`, path `/kageo`).

| Komponen | Nilai di VPS sekarang |
|---|---|
| Path project | `/home/kolmusdev/koleksi-mg` |
| PHP-FPM | **8.5**, user **`www-data`**, socket `/var/run/php/php8.5-fpm.sock` (upgrade 8.4→8.5 pada 2026-07-16; composer butuh `php ^8.4`. 8.4 & 8.3 masih terpasang untuk rollback) |
| Web server | nginx (`/etc/nginx/sites-enabled/koleksi-mg`) |
| Database | PostgreSQL (`DB_CONNECTION=pgsql`) |
| Session | Redis (`SESSION_DRIVER=redis`) |
| Cache / Queue | `CACHE_STORE=database`, `QUEUE_CONNECTION=database` |
| Queue worker | systemd service **`kageo-queue`** (user `www-data`) |
| Akses | via domain **dan** IP, saat ini lewat **HTTP** |

> **Aturan emas #1:** jalankan semua perintah `php artisan` di server sebagai
> **`www-data`** (`sudo -u www-data php artisan …`) — sama dengan user PHP-FPM —
> supaya kepemilikan file cache/log konsisten. Kalau dijalankan sebagai
> `kolmusdev`, `route:cache`/log akan gagal `Permission denied`.

---

## 1. Cara kerja subpath (arsitektur)

Aplikasi berjalan di root domain **atau** subpath hanya dengan satu env:
`APP_BASE_PATH`. Prinsipnya **semua route ditulis TANPA prefix `/kageo`** —
prefix diurus otomatis oleh middleware:

- **`app/Http/Middleware/ForceBasePath.php`** (global, jalan **sebelum** routing):
  1. **Strip prefix langsung dari `REQUEST_URI`** (`/kageo/koleksi` → `/koleksi`,
     `/kageo/` → `/`). Tidak bergantung pada tebakan `baseUrl` Symfony via
     `SCRIPT_NAME` (tebakan itu meleset untuk root telanjang `/kageo/` → dulu
     menyebabkan **405**).
  2. `URL::forceRootUrl(host + APP_BASE_PATH)` → semua `url()`/`asset()`/
     `route()`/`redirect()` otomatis ber-prefix `/kageo`, mengikuti **host &
     skema request** (jadi tetap benar via domain maupun IP, http maupun https).

- **`AppServiceProvider::boot`**:
  - **Route Livewire dibiarkan default (prefix-less)** — `/livewire/update`,
    `/livewire/livewire.js`. **JANGAN** diprefix manual (`$basePath.'/livewire/...'`);
    itu bikin endpoint dobel `/kageo/kageo/livewire/update` → **419 "Page Expired"**.
  - Untuk **console/queue** (di mana `ForceBasePath` tidak jalan), root URL di-set
    manual dari `APP_URL + APP_BASE_PATH`, supaya URL di job/notifikasi (mis. link
    "download failed rows" import) tetap ber-prefix `/kageo`.

- **`APP_BASE_PATH` dibaca via `config('app.base_path')`** (bukan `env()` langsung)
  → tetap benar setelah `config:cache` (env() di luar file config jadi `null`
  saat di-cache).

- **SSO/CAS (`SSOController`)** memakai `route('login.sso')` (URL absolut, single
  prefix, ikut skema request). **Jangan** pakai `secure_url(route('login.sso', [], false))`
  — itu menambah root `/kageo` di atas path yang sudah `/kageo/...` → dobel
  `/kageo/kageo/login/sso` + dipaksa https. Service CAS **tidak di-URL-encode**.

- **Logout**: `FilamentSSOLogout` mengarahkan ke CAS Single Logout **hanya** bila
  sesi ini hasil login SSO (flag session `login_via_sso` di-set `SSOController`).
  Login via username/password → logout normal ke halaman login frontend
  (tidak dilempar ke SSO), walau user bertipe `internal`.

---

## 2. Checklist `.env` produksi

```env
APP_ENV=production
APP_DEBUG=false                       # ⚠️ di VPS sekarang masih 'true' — sebaiknya false di produksi
APP_URL=https://ngembangin.esdm.go.id # DOMAIN SAJA, tanpa /kageo
APP_BASE_PATH=/kageo                  # <-- cukup ini untuk pindah ke subpath
ASSET_URL=                            # kosong = ikut host+prefix runtime

DB_CONNECTION=pgsql
SESSION_DRIVER=redis
SESSION_COOKIE=kageo_session
SESSION_SECURE_COOKIE=false           # lihat catatan HTTP vs HTTPS di bawah
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=700              # harus > --timeout worker (lihat §5)
```

> **`APP_URL` tanpa subpath.** Prefix ditambahkan middleware. Jangan tulis
> `APP_URL=https://…/kageo` → akan dobel.

> **`SESSION_SECURE_COOKIE`.** `true` = cookie ber-flag `Secure` → **hanya**
> terkirim via HTTPS. Karena app ini juga diakses via **`http://10.22.4.207`**,
> flag `Secure` membuat cookie dibuang di HTTP → sesi tidak tersimpan → login
> password malah kelempar ke SSO. Maka di VPS ini **`false`**. Kalau nanti akses
> **hanya** via HTTPS domain, kembalikan ke `true` demi keamanan.

---

## 3. Konfigurasi Nginx (aktual VPS)

`/etc/nginx/sites-enabled/koleksi-mg`:

```nginx
server {
    listen 80 default_server;
    server_name 10.22.4.207 ngembangin.esdm.go.id;
    root /home/kolmusdev/koleksi-mg/public;
    index index.php;

    location /kageo {
        alias /home/kolmusdev/koleksi-mg/public;
        try_files $uri $uri/ @kageo;

        location ~ \.php$ {
            include fastcgi_params;                          # menyediakan REQUEST_URI & QUERY_STRING
            fastcgi_param SCRIPT_FILENAME $request_filename;
            fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        }
    }

    location @kageo {
        rewrite ^/kageo/(.*)$ /kageo/index.php last;
        rewrite ^/kageo$      /kageo/index.php last;
    }
}
```

> ### ⚠️ JANGAN pakai `?/$1` di `@kageo`
> Versi lama memakai `rewrite /kageo/(.*)$ /kageo/index.php?/$1 last;`. Karena
> replacement mengandung **`?`**, nginx **membuang query string asli** dan
> menggantinya dengan `/$1`. Akibatnya `QUERY_STRING` untuk PHP jadi
> `/livewire/upload-file` (bukan `expires=…&signature=…`) → validasi signature
> upload gagal → **upload file 401**, dan **semua query param subpath** (mis.
> `?page=2`) ikut hilang. Perbaikannya: hilangkan `?/$1` (seperti di atas). Laravel
> tidak butuh `?/$1` karena `REQUEST_URI` sudah diteruskan lewat `fastcgi_params`.

Setelah edit nginx:
```bash
sudo nginx -t && sudo systemctl reload nginx
```

---

## 4. Deploy / rilis kode

```bash
cd /home/kolmusdev/koleksi-mg
git pull

# jalankan sebagai www-data (user PHP-FPM)
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache      # penting: route Livewire ter-rebuild prefix-less
sudo -u www-data php artisan view:cache
sudo -u www-data php artisan migrate --force

# asset frontend (mis. hook header X-Livewire) — jalankan sbg pemilik public/build
npm run build

# refresh opcache + kode worker
sudo systemctl reload php8.5-fpm
sudo systemctl restart kageo-queue            # worker cache kode di memori (WAJIB tiap deploy)
```

Balik ke root domain? `APP_BASE_PATH=` (kosong) lalu `config:cache` ulang.

> **Header `X-Livewire`.** `resources/js/app.js` menyetel header `X-Livewire: 1`
> pada tiap request Livewire (agar tidak dibuang WAF/proxy yang menghapus header
> bernilai kosong). Nilai ini baru aktif setelah **`npm run build`** — kalau di
> Network tab masih kosong, build di server belum ter-rebuild.

---

## 5. Queue worker (systemd) — WAJIB untuk Import

Import Filament (`DataKoleksiImporter`) & notifikasi diproses lewat **queue**
(`QUEUE_CONNECTION=database`). **Tanpa worker, import ke-upload tapi tidak pernah
diproses** (job menumpuk di tabel `jobs`, data tak masuk).

`/etc/systemd/system/kageo-queue.service` (aktual di VPS):

```ini
[Unit]
Description=KaGeo Laravel Queue Worker (imports, notifications)
After=network.target postgresql.service

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=3
WorkingDirectory=/home/kolmusdev/koleksi-mg
ExecStart=/usr/bin/php8.5 /home/kolmusdev/koleksi-mg/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=600
TimeoutStopSec=630          # >= --timeout: beri worker waktu selesaikan job saat stop/restart
StartLimitIntervalSec=0

[Install]
WantedBy=multi-user.target
```

Aktifkan / kelola:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now kageo-queue
sudo systemctl status kageo-queue          # -> active (running)
sudo journalctl -u kageo-queue -f          # log
```

> **⚠️ Selaraskan `retry_after` dengan `--timeout`.** Koneksi queue `database`
> memakai `retry_after = env('DB_QUEUE_RETRY_AFTER', 90)`. Kalau `retry_after`
> (default **90**) **lebih kecil** dari `--timeout` (600), sebuah chunk yang jalan
> >90 dtk bisa dianggap "kadaluarsa" lalu **diproses ulang** saat worker restart →
> potensi baris dobel (untuk baris tanpa `no_registrasi`; baris ber-`no_registrasi`
> aman karena importer meng-upsert). Set **`DB_QUEUE_RETRY_AFTER=700`** di `.env`
> (> 600) lalu `config:cache`. `TimeoutStopSec=630` di unit juga mencegah systemd
> mem-`SIGKILL` job yang sedang jalan saat restart.

---

## 6. Import Data Koleksi

### Prasyarat: master data
Import butuh master data (FK `exists:`): **kelompok_koleksis → jenis_koleksis →
sub_jenis_koleksis**, dan **storages → lantais**. Isi lewat panel admin, atau
seed data contoh:

```bash
sudo -u www-data php artisan db:seed --class=MasterDataDummySeeder
```

### Cara import
1. **UI Filament** (utama): DataKoleksi → tombol **Import CSV** → upload → map
   kolom → jalan (diproses queue worker). Contoh file: `database/data/dummy-koleksi.csv`.
2. **CLI** (data besar / import awal, tanpa upload & queue):
   ```bash
   sudo -u www-data php artisan koleksi:import-csv /path/ke/file.csv
   ```

Catatan penting importer (`app/Filament/Imports/DataKoleksiImporter.php`):
- Semua kolom `nullable`; baris ditemukan/di-update via **`no_registrasi`** (unik).
- Koordinat menerima koma (`-6,9` → `-6.9`); enum (`kondisi`, `status_koleksi`,
  `ditemukan`, `skala`, `cara_perolehan`) dinormalisasi; kolom melebihi panjang
  di-truncate; `created_by/updated_by` di-stamp dari user pengunggah.
- Umur geologi bisa via nama Kala atau nomor urut.

---

## 7. Permission file (VPS)

`storage/` & `bootstrap/cache/` dimiliki **`www-data:www-data`** (sama dengan
PHP-FPM). Karena itu artisan dijalankan sebagai `www-data`. Kalau kepemilikan
berantakan:
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
```

---

## 8. Verifikasi cepat setelah deploy

```bash
# 200 semua:
curl -I http://10.22.4.207/kageo/                       # beranda (bukan 405)
curl -I http://10.22.4.207/kageo/login
curl -I http://10.22.4.207/kageo/livewire/livewire.js

# cookie sesi TIDAK ber-flag 'secure' (karena akses HTTP):
curl -sD - -o /dev/null http://10.22.4.207/kageo/login | grep -i set-cookie

# worker hidup:
sudo systemctl is-active kageo-queue                    # active
```

Di HTML, pastikan link/asset berawalan `/kageo/...` (satu `/kageo`, bukan dobel).
Saat interaksi Livewire, request ke `…/kageo/livewire/update` (bukan `/kageo/kageo/…`)
dan header `X-Livewire: 1`.

---

## 9. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `/kageo/` → **405** (tapi `/kageo/koleksi` OK) | ForceBasePath lama andalkan tebakan baseUrl | Sudah diperbaiki: strip `REQUEST_URI` langsung. Pastikan kode ter-deploy |
| Login → **419 "Page Expired"** | Endpoint Livewire dobel prefix `/kageo/kageo/livewire/update` | Route Livewire harus **prefix-less** (jangan diprefix di `AppServiceProvider`) + `route:cache` ulang |
| **Upload file → 401** | nginx `@kageo` pakai `?/$1` → query string (`signature`) dibuang | Hapus `?/$1` (lihat §3) lalu `reload nginx` |
| Login password → malah **ke SSO** | Cookie `Secure` + akses HTTP → sesi tak tersimpan | `SESSION_SECURE_COOKIE=false` **+ `config:cache` ulang** (atau akses via HTTPS) |
| URL SSO **dobel** `/kageo/kageo/login/sso` / ter-encode | `secure_url(route('login.sso', [], false))` | Pakai `route('login.sso')`, service tanpa `urlencode` |
| Logout (login biasa) → **ke SSO** | Keputusan logout pakai `$user->type` | Pakai flag session `login_via_sso`; non-SSO → `route('login')` |
| Import "mulai" tapi data tak masuk | **Queue worker tidak jalan** | `sudo systemctl status kageo-queue`; start/enable |
| Import baris dobel saat worker restart | `retry_after` < `--timeout` | `DB_QUEUE_RETRY_AFTER=700` + `TimeoutStopSec` di unit (§5) |
| Link "download failed rows" 404 | URL dibuat di queue (tanpa forceRootUrl) | Sudah diperbaiki: forceRootUrl di console (`AppServiceProvider`) |
| Query param subpath hilang (`?page=2`) | nginx `?/$1` menimpa `QUERY_STRING` | Hilangkan `?/$1` (§3) |
| Ganti `.env` tapi tak berubah | Config ter-cache | `sudo -u www-data php artisan config:cache` (bukan hanya `config:clear`) |
| `route:cache` gagal `CompiledRouteCollection` | Route cache lama masih ada | `route:clear` dulu, atau `optimize:clear` |
| artisan `Permission denied` (log/cache) | Dijalankan sebagai `kolmusdev`, file milik `www-data` | Jalankan `sudo -u www-data php artisan …` |
| Semua aset `/kageo/*` 404 **hanya di lokal** | `php artisan serve` tak melayani `public/kageo/...` | `ln -sfn . public/kageo`, atau `APP_BASE_PATH=` kosong di lokal |

---

## 10. Dev lokal (`php artisan serve` / `composer dev`)

`artisan serve` memetakan URL langsung ke filesystem, jadi `/kageo/js/...` dicari
di `public/kageo/...` → **404 aset statis**. Workaround (sudah di-`.gitignore`):

```bash
ln -sfn . public/kageo
```

Alternatif: `APP_BASE_PATH=` (kosong) di `.env` lokal → jalan di root, tanpa symlink.
