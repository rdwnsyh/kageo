# Object Storage S3 ESDM (StorageGRID)

Dokumen ini merangkum penyimpanan file unggahan KaGeo di **Object Storage S3
ESDM** (NetApp StorageGRID, S3-compatible), mengikuti *Panduan Konfigurasi
Object Storage S3* dari Pusdatin (PDF ada di folder `docs/`).

## Ringkasan

| Hal                     | Keterangan |
|-------------------------|------------|
| Endpoint                | `https://s3.esdm.go.id` (172.16.25.245:443), **path-style** |
| Region                  | `us-east-1` |
| Bucket                  | `<env>-kageo-<tahun>`, mis. `dev-kageo-2026` / `prod-kageo-2026` |
| Pemilihan disk          | env `UPLOAD_DISK` (`public` = lokal, `s3` = S3 ESDM) |
| Akses dari browser      | **Tidak bisa langsung** — file di-stream lewat app di `/kageo/media/{path}` |
| Visibility object       | Selalu private (ACL `private`); hanya dibaca app |

S3 ESDM hanya bisa dijangkau dari IP yang sudah di-whitelist (ajukan lewat JIRA
ESDM), jadi URL bucket / presigned URL tidak bisa dipakai browser user. Semua
URL file diarahkan ke route proxy app.

## Kunci akses

Setiap project dapat minimal 3 kunci (diminta via JIRA ESDM):

| Kunci                  | Hak akses |
|------------------------|-----------|
| PIC                    | Kelola bucket (buat/hapus bucket) |
| Aplikasi development   | Kelola object di bucket berawalan `dev*` |
| Aplikasi production    | Kelola object di bucket berawalan `prod*` |

Kunci **tidak** ditulis di repo — simpan di `.env` server / `.env` lokal saja.

## Env di VPS

```env
# Upload Storage (S3 ESDM)
UPLOAD_DISK=s3
AWS_ACCESS_KEY_ID=            # kunci aplikasi dev / prod
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=dev-kageo-2026     # production: prod-kageo-<tahun> + kunci prod
AWS_ENDPOINT=https://s3.esdm.go.id
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_VERIFY_SSL=true
```

- **Jangan isi `AWS_URL`.** Default-nya `APP_BASE_PATH + /media` (mis.
  `/kageo/media`) — root-relative, sama seperti disk `public`.
- `AWS_VERIFY_SSL=true` aman: sertifikat `s3.esdm.go.id` valid.
- `AWS_THROW` (default `true`): gagal tulis ke S3 melempar error, supaya path tidak
  tersimpan di DB padahal object-nya tidak ada.

## Langkah deploy

1. **Update `.env`** sesuai bagian di atas.
2. **Install & cek koneksi**

   ```bash
   composer install --no-dev -o          # package league/flysystem-aws-s3-v3
   php scripts/tes-s3.php                # cek koneksi (whitelist IP) & kunci
   php artisan config:cache              # wajib, config di-cache di prod
   ```

   Kalau `tes-s3.php` gagal di langkah socket → IP server belum di-whitelist ke
   172.16.25.245:443.
3. **Pindahkan file lama ke S3**

   ```bash
   php artisan uploads:sync --dry-run
   php artisan uploads:sync              # salin storage/app/public -> S3
   ```

   Aman diulang: file yang sudah ada di S3 dilewati (`--force` untuk menimpa).
   Path tetap sama, jadi data di DB tidak perlu diubah.
4. **Update nginx (wajib)**: tutup akses lama ke KTP & surat, lihat di bawah.

### Update nginx: tutup akses lama ke KTP & surat

File lama di `storage/app/public` masih bisa dibuka **tanpa login** lewat
symlink `/kageo/storage/...`, karena nginx menyajikannya langsung tanpa lewat
Laravel. Tambahkan ke server block situs (`/etc/nginx/sites-enabled/koleksi-mg`)
supaya KTP/surat hanya bisa diakses lewat `/media`, yang mewajibkan login:

```nginx
location ~ ^/kageo/storage/(ktp|surat)/ { deny all; }
```

Lalu terapkan dan cek:

```bash
sudo nginx -t && sudo systemctl reload nginx

# harus 403
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/kageo/storage/ktp/<nama-file>
# tanpa login harus 302 ke /kageo/login
curl -s -o /dev/null -w "%{http_code}\n" https://<domain>/kageo/media/ktp/<nama-file>
```

- Location regex (`~`) didahulukan nginx daripada location prefix biasa. Kalau
  blok yang menyajikan `/kageo/` memakai `^~`, regex ini **tidak** akan
  dievaluasi, jadi taruh aturan `deny` di dalam blok tersebut. Hasil `curl`
  pertama harus 403.
- Tampilan app tidak terpengaruh. Di mode S3 semua link sudah lewat `/media`,
  dan fallback file lama dibaca langsung dari disk, bukan lewat nginx.

## Cara kerja di kode

| Bagian | Fungsi |
|--------|--------|
| `config/filesystems.php` → `uploads`, disk `s3` | Pilih disk upload; konfigurasi endpoint/ACL/URL proxy |
| `App\Support\Uploads` | `diskName()`, `disk()`, `url($path, $fallback)` — **selalu pakai ini**, jangan hardcode `->disk('public')` atau `url('storage', …)` |
| `App\Http\Controllers\MediaController` | Proxy `/media/{path}`: stream dari S3, dukung `Range` (seek video/audio) & `If-None-Match` (304) |
| Route di `bootstrap/app.php` (`then:`) | `media` (publik, tanpa session) & `media.private` (`ktp/`, `surat/` — wajib login) |
| `php artisan uploads:sync` | Salin file dari disk `public` ke disk uploads aktif |
| `scripts/tes-s3.php` | Tes koneksi & kunci (baca kredensial dari `.env` / env var) |

Perilaku proxy `/media`:

- **File lama tetap bisa diakses**: kalau object belum ada di S3, file dibaca dari
  `storage/app/public` (fallback).
- Path dari DB dipakai **apa adanya**; data lama berawalan `storage/` juga dicoba
  tanpa awalan itu.
- `ktp/` dan `surat/` hanya untuk user yang login (admin maupun peminjam) dan
  dikirim dengan `Cache-Control: no-store, private`. Sengaja tidak memakai grup
  `web` penuh karena `FrontendAccessControl` me-redirect admin ke `/admin`.
- Tipe selain gambar/audio/video/PDF (dan SVG) dipaksa download + CSP `sandbox`,
  supaya file unggahan tidak bisa menjalankan script di origin app.
- Route publik tidak memulai session, supaya tiap `<img>` tidak menulis session.

## Struktur folder di bucket

Sama persis dengan folder lokal (`storage/app/public`):

| Isi | Folder | Akses |
|-----|--------|-------|
| Gambar koleksi | `storage/` | publik |
| Audio / video / dokumen koleksi | `audio/`, `video/`, `document/` | publik |
| Gambar kelompok koleksi | `jenis/` | publik |
| Foto profil user | `user-photos/` | publik |
| KTP / surat peminjaman & pengembalian | `ktp/`, `surat/` | wajib login |
| Gambar default | `default.jpg` | publik |

## Development lokal

Laptop pengembang hanya boleh ke S3 **dev**, lewat SSH tunnel ke server yang
sudah di-whitelist:

```bash
scripts/tunnel-s3.sh                  # buka 127.0.0.1:8443 -> 172.16.25.245:443
```

```env
UPLOAD_DISK=s3                        # atau public untuk tetap lokal
AWS_ENDPOINT=https://127.0.0.1:8443
AWS_VERIFY_SSL=false                  # hostname 127.0.0.1 tidak cocok dg sertifikat
AWS_BUCKET=dev-kageo-2026
AWS_USE_PATH_STYLE_ENDPOINT=true
```

## Catatan & keterbatasan

- **Bucket baru per tahun.** Panduan ESDM meminta bucket baru tiap tahun, tapi
  DB hanya menyimpan path (tanpa nama bucket). Kalau `AWS_BUCKET` diganti,
  file tahun sebelumnya tidak akan ditemukan — salin dulu ke bucket baru, atau
  tetap pakai bucket lama.
- Preview file lama di form edit Filament baru muncul setelah file ada di S3
  (jalankan `uploads:sync`); halaman frontend sudah aman lewat fallback.
- Kunci aplikasi dev tidak punya izin `GetObjectAcl` — wajar, tidak dibutuhkan app.
- Mode `UPLOAD_DISK=public` tetap memakai URL `/storage/...` (symlink), jadi
  proteksi login KTP/surat hanya berlaku penuh di mode `s3` + aturan nginx di atas.
