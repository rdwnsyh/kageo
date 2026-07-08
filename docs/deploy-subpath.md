# Deploy di Subpath (mis. `https://domain/kageo`)

Aplikasi ini bisa dijalankan di **root domain** (`https://domain`) maupun di
**subpath** (`https://domain/kageo`) hanya dengan mengubah **satu variabel env**:
`APP_BASE_PATH`. Tidak ada path yang di-hardcode lagi.

```env
APP_BASE_PATH=        # kosong  -> deploy di root domain
APP_BASE_PATH=/kageo  # /kageo  -> app diakses di https://domain/kageo
```

## Cara kerja (singkat)

- Middleware global `app/Http/Middleware/ForceBasePath.php` berjalan **sebelum
  routing**. Ia menghapus prefix (`/kageo`) dari path sehingga router mencocokkan
  route seperti biasa (`/koleksi`, `/admin`, …), lalu memaksa semua
  `url()` / `asset()` / `route()` / `redirect()` menambahkan kembali prefix `/kageo`.
- Karena prefix di-strip di sisi PHP, **konfigurasi web server jadi sederhana**:
  cukup arahkan `/kageo` ke folder `public/` dan teruskan request PHP ke
  `index.php`. Tidak perlu utak-atik `SCRIPT_NAME` di FastCGI.
- Endpoint Livewire (`config/livewire.php`) mengikuti `APP_BASE_PATH`.
- **Upload file Livewire** dilayani controller custom
  `app/Http/Controllers/LivewireUploadController.php` yang memvalidasi signature
  **relatif** (`hasValidSignature(absolute: false)`) — tahan proxy/multi-host.
  Pasangannya: swap `GenerateSignedUploadUrl::forLocal()` di `AppServiceProvider`
  yang menandatangani **path telanjang** (`/livewire/upload-file`) lalu memasang
  prefix untuk browser. Lihat catatan penting di bawah (kalau tidak, upload → 401).
- `APP_BASE_PATH` dibaca lewat **`config('app.base_path')`** (di `ForceBasePath` &
  `AppServiceProvider`), **bukan `env()` langsung** — supaya tetap benar setelah
  `php artisan config:cache` (env() di luar file config jadi `null` saat di-cache).
- SSO/CAS (`SSOController`) memakai `route()`/`secure_url()`, jadi service-URL &
  redirect callback **otomatis** ikut `/kageo` — **tidak perlu diubah**.

## Checklist `.env` produksi

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kageo.my.id     # DOMAIN SAJA, tanpa /kageo
APP_BASE_PATH=/kageo            # <-- cukup ini untuk pindah ke subpath
```

> Penting: `APP_URL` **tanpa** subpath. Prefix ditambahkan oleh middleware.
> Jangan tulis `APP_URL=https://kageo.my.id/kageo` (akan dobel).

Setelah mengubah env:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
npm run build            # asset Vite di-generate; URL-nya ikut prefix saat runtime
```

Mau balik ke root domain? Set `APP_BASE_PATH=` (kosong), lalu `config:cache` ulang.

> **Kenapa upload file tidak 401 lagi.** `ForceBasePath` memaksa root URL =
> `host + /kageo`, sehingga `temporarySignedRoute(absolute:false)` bawaan ikut
> menandatangani prefix (`/kageo/livewire/upload-file`). Padahal controller
> memvalidasi path **telanjang** `/livewire/upload-file` (prefix sudah di-strip)
> → signature mismatch → `abort(401)`. Karena itu `forLocal()` menandatangani
> path telanjang secara manual (`hash_hmac('sha256', '/livewire/upload-file?expires=…', config('app.key'))`).
> Jangan kembalikan ke `temporarySignedRoute` tanpa memperhitungkan ini.

---

## Dev lokal (`php artisan serve` / `composer dev`)

`artisan serve` (server bawaan PHP) memetakan URL langsung ke filesystem, jadi
`/kageo/js/...` dicari di `public/kageo/...` yang tidak ada → **404 untuk semua
aset statis** (Filament css/js, favicon, dll). Route tetap jalan (di-strip
`ForceBasePath`), hanya file statis yang gagal.

Workaround lokal — symlink `public/kageo` ke `public/` (sudah di-`.gitignore`):

```bash
ln -sfn . public/kageo
```

Alternatif: set `APP_BASE_PATH=` (kosong) di `.env` lokal → jalan di root, tanpa
symlink. Di **produksi** ini bukan urusan aplikasi — nginx/Apache yang meng-`alias`
`/kageo/` ke `public/` (lihat bawah).

---

## Konfigurasi Nginx

Yang wajib disediakan web server hanya dua hal:
1. Melayani file statis (`build/`, `images/`, `storage/`) dari `public/`.
2. Meneruskan request `/kageo/*` lain ke `public/index.php` **dengan REQUEST_URI asli**.

### Opsi A — `alias` (tanpa symlink)

```nginx
server {
    listen 80;
    server_name kageo.my.id;

    # root untuk sisa domain (opsional; boleh halaman lain / kosong)
    root /var/www/other;
    index index.php index.html;

    # ---- Aplikasi KaGeo di /kageo ----
    location ^~ /kageo {
        alias /var/www/kageo/public;
        index index.php;

        try_files $uri $uri/ @kageo;

        location ~ \.php$ {
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            fastcgi_param REQUEST_URI     $request_uri;   # WAJIB: prefix /kageo ikut
            fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        }
    }

    location @kageo {
        rewrite ^/kageo/(.*)$ /kageo/index.php last;
        rewrite ^/kageo$      /kageo/index.php last;
    }
}
```

### Opsi B — `root` + symlink (paling anti-ribet)

`alias` + `try_files` di Nginx kadang rewel. Alternatif yang paling stabil:
buat symlink `public/` ke web root sebagai `kageo`, lalu pakai `root` biasa.

```bash
ln -s /var/www/kageo/public /var/www/html/kageo
```

```nginx
server {
    listen 80;
    server_name kageo.my.id;
    root /var/www/html;          # /var/www/html/kageo -> symlink ke public
    index index.php;

    location /kageo {
        try_files $uri $uri/ /kageo/index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param REQUEST_URI     $request_uri;
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
    }
}
```

---

## Konfigurasi Apache

Apache menangani subdirektori dengan mulus lewat `Alias`. `.htaccess` bawaan
Laravel di `public/` sudah cukup.

```apache
<VirtualHost *:80>
    ServerName kageo.my.id

    Alias /kageo /var/www/kageo/public

    <Directory /var/www/kageo/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Jika rewrite di dalam subpath bermasalah, tambahkan di `public/.htaccess`
(setelah `RewriteEngine On`):

```apache
RewriteBase /kageo/
```

---

## Verifikasi cepat setelah deploy

```bash
curl -I https://kageo.my.id/kageo/up        # -> 200 (health check)
curl -I https://kageo.my.id/kageo/login     # -> 200
curl -I https://kageo.my.id/kageo/livewire/livewire.js   # -> 200
```

Buka halaman & cek di HTML bahwa link/asset berawalan `/kageo/...`.

## Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| Semua halaman 404 | Web server tidak meneruskan `/kageo/*` ke `index.php` | Perbaiki block `location /kageo` / `Alias` |
| Halaman muncul tapi CSS/JS 404 | Static file tidak dilayani dari `public/` | Pastikan `try_files $uri` / `Alias` menunjuk ke `public/`, jalankan `npm run build` & `storage:link` |
| URL/link jadi `/kageo/kageo/...` (dobel) | `APP_URL` sudah memuat `/kageo` | `APP_URL` isi domain saja |
| Livewire error / tombol tidak jalan | Prefix Livewire tidak ikut | Pastikan `APP_BASE_PATH` benar lalu `php artisan config:cache` |
| **Upload file gagal, `upload-file` → 401** | Signature ditandatangani atas `/kageo/...` tapi divalidasi atas path telanjang | Sudah diperbaiki di `GenerateSignedUploadUrl::forLocal()` (tanda tangan manual path telanjang). Pastikan kode ter-deploy + `config('app.key')` sama antara web & queue |
| `/kageo` (tanpa trailing slash) → 404, tapi `/kageo/` & sub-path OK | Edge case path kosong setelah strip | Abaikan / redirect `/kageo` → `/kageo/` di web server |
| Semua aset `/kageo/*` 404 **hanya di lokal** | `php artisan serve` tidak melayani `public/kageo/...` | Symlink `ln -sfn . public/kageo` (lihat "Dev lokal"), atau `APP_BASE_PATH=` kosong lokal |
| `config:cache` di prod bikin `/kageo` hilang | `env('APP_BASE_PATH')` null saat config di-cache | Sudah diperbaiki: dibaca via `config('app.base_path')` (`config/app.php`). Pastikan kode ter-deploy |
| Redirect SSO keluar dari `/kageo` | `APP_URL` salah / config lama ter-cache | Cek `APP_URL`, jalankan `config:cache` ulang |
| Ganti env tapi tidak berubah | Config ter-cache | `php artisan config:cache` (bukan hanya `config:clear`) |

---

## Queue worker untuk fitur Import (Supervisor)

Import Filament (`DataKoleksiImporter`) diproses lewat **queue** (`QUEUE_CONNECTION=database`).
Tanpa worker, import "mulai" tapi tidak pernah selesai. Jalankan worker via Supervisor.

### Prasyarat

```bash
cd /home/kolmusdev/koleksi-mg
which php8.5                          # cek path binary PHP 8.5
php8.5 artisan migrate               # tabel jobs, job_batches, imports, dll.
chown -R kolmusdev:kolmusdev storage bootstrap/cache
```

`.env`: pastikan `DB_QUEUE_RETRY_AFTER=300` (harus > `--timeout` worker → cegah import diproses dobel).

### Config Supervisor

`/etc/supervisor/conf.d/kageo-worker.conf`:
```ini
[program:kageo-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php8.5 /home/kolmusdev/koleksi-mg/artisan queue:work --queue=default --sleep=3 --tries=3 --timeout=280 --max-time=3600
directory=/home/kolmusdev/koleksi-mg
user=kolmusdev
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/home/kolmusdev/koleksi-mg/storage/logs/worker.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=3
```

- `--timeout=280` < `DB_QUEUE_RETRY_AFTER=300` → tidak ada double-processing.
- `--max-time=3600` → daur-ulang worker tiap jam (cegah memory leak).
- `stopwaitsecs=3600` → import yang sedang jalan diselesaikan dulu saat restart.
- `numprocs` → naikkan ke 2+ bila import besar sering.

### Aktifkan & verifikasi

```bash
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl start kageo-worker:*
sudo supervisorctl status kageo-worker:*        # -> RUNNING
tail -f /home/kolmusdev/koleksi-mg/storage/logs/worker.log
```

### WAJIB setiap deploy

Worker memuat kode ke memori — restart agar pakai kode baru (Supervisor start ulang otomatis):
```bash
php8.5 artisan queue:restart
```

### Troubleshooting queue

| Gejala | Cek |
|---|---|
| Worker `FATAL`/`BACKOFF` | `tail storage/logs/worker.log` → path php salah / permission `storage/` |
| Import mentok "processing" | `sudo supervisorctl status` (worker mati?) + `php8.5 artisan queue:failed` |
| Job gagal berulang | `php8.5 artisan queue:failed` → perbaiki → `php8.5 artisan queue:retry all` |
