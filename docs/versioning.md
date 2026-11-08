# Versioning & Konfigurasi Production

## Versi aplikasi (Semantic Versioning)
- Sumber: file `VERSION` di root (format `MAJOR.MINOR.PATCH`), dibaca ke `config('app.version')`.
- Override opsional: env `APP_VERSION` (mis. dari CI).
- Tampil di footer halaman publik, login, dan panel admin (`resources/views/components/app-version.blade.php`).
- Rilis: ubah `VERSION`, commit, lalu `git tag vX.Y.Z && git push --tags`; di server jalankan `php artisan config:cache`.

## Checklist konfigurasi server production
- `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error` (lihat `.env.production`; file ini tidak di-commit).
- Ganti kredensial sandbox: Mailtrap -> SMTP asli, `SIPEG_*`/`WILAYAH_*` -> endpoint production, `WILAYAH_VERIFY_SSL=true`.
- `SESSION_SECURE_COOKIE=true` bila semua akses via https.
- Deploy: `docs/deploy-docker.md` (Docker) atau `docs/deploy-subpath.md` (subpath `/kageo`).
- Setelah deploy: `php artisan migrate --force && php artisan config:cache route:cache view:cache`.
