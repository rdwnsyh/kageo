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
- Endpoint Livewire (`config/livewire.php`) & route upload juga otomatis mengikuti
  `APP_BASE_PATH`.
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
            fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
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
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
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
| Redirect SSO keluar dari `/kageo` | `APP_URL` salah / config lama ter-cache | Cek `APP_URL`, jalankan `config:cache` ulang |
| Ganti env tapi tidak berubah | Config ter-cache | `php artisan config:cache` (bukan hanya `config:clear`) |
