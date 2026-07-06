# Analisis Migrasi Database: MySQL → PostgreSQL

> Dokumen analisis dampak. Belum ada perubahan kode yang dilakukan.
> Dibuat: 2026-07-06

## Status saat ini

- **`.env` aktif**: MySQL (`DB_CONNECTION=mysql`, host `127.0.0.1`, port `3307`, db `koleksidb`, user `root`)
- **`.env.example`**: sudah PostgreSQL (`DB_CONNECTION=pgsql`, port `5432`, db `kageo_production`, user `kageo_user`) — arah migrasi memang sudah disiapkan sebagian
- Sebagian kode **sudah ditulis untuk Postgres** (lihat bagian "Sudah Postgres-ready")

---

## 1. WAJIB diubah (akan error kalau tidak)

### 1.1 Seeder — `SET FOREIGN_KEY_CHECKS` ⚠️ paling kritis
`database/seeders/PeminjamanPengembalianSeeder.php:23,28`

```php
DB::statement('SET FOREIGN_KEY_CHECKS = 0;');   // MySQL-only, error di Postgres
// ...
DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
```

Postgres tidak mengenal perintah ini. Alternatif:
- `TRUNCATE nama_tabel RESTART IDENTITY CASCADE;`
- Atur ulang urutan `delete()` sesuai dependency foreign key
- `SET session_replication_role = 'replica';` (butuh privilege superuser)

### 1.2 Konfigurasi koneksi
- `.env`: ganti `DB_CONNECTION`, `DB_PORT` (3306/3307 → 5432), dan kredensial
- Pasang ekstensi PHP `pdo_pgsql` di lingkungan lokal & server
- `config/database.php` blok `pgsql` **sudah tersedia** — tidak perlu diubah

---

## 2. PERLU DIPERIKSA (beda perilaku, bukan error langsung)

### 2.1 Pencarian `LIKE` — case sensitivity (~28 pemakaian)
Lokasi antara lain: `app/Livewire/KoleksiPage.php`, `KoleksiDetailPage.php`, `SearchPage.php`, `app/Models/DataKoleksi.php`

- **MySQL**: `LIKE` case-insensitive (default collation `utf8mb4_unicode_ci`)
- **Postgres**: `LIKE` **case-sensitive** → cari "batu" tidak cocok dengan "Batu"

Solusi:
- Ganti ke `ILIKE` via `whereRaw` / `orWhereRaw`, atau
- Pakai helper Laravel 11+ `whereLike($col, $val, caseSensitive: false)`

> Catatan: sebagian filter `LIKE` untuk kode registrasi/inventaris (`'MGB%'`, prefix `no_inventaris`) yang selalu uppercase kemungkinan aman, tapi fitur search bebas-teks pengguna **harus** diperbaiki.

### 2.2 Kolom `enum` (11 kolom)
Tabel: `loans`, `loan_items`, `users`, `pengembalian_items`, `outbounds`, `inbounds`, `data_koleksis`

- `migrate:fresh` biasanya aman — Laravel membuat `varchar + CHECK constraint` di Postgres
- Risiko muncul jika ada migration yang memakai **`->change()`** pada kolom enum — di Postgres sering butuh penanganan manual (drop/recreate constraint)
- **TODO**: audit apakah ada migrasi `->change()` pada kolom enum

Daftar kolom enum:
| Tabel | Kolom |
|---|---|
| `loan_items` | `status` |
| `loans` | `status` |
| `users` | `type` |
| `pengembalian_items` | `kondisi` |
| `outbounds` | `tujuan` |
| `inbounds` | `asal_koleksi` |
| `data_koleksis` | `kondisi`, `ditemukan`, `skala`, `cara_perolehan`, `status_koleksi` |

---

## 3. Sudah Postgres-ready

### 3.1 Chart widgets
`app/Filament/Widgets/PeminjamanChartWidget.php`, `PengembalianChartWidget.php`

```php
->selectRaw('EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count')
->groupBy(DB::raw('EXTRACT(MONTH FROM created_at)'))
```

`EXTRACT()` adalah sintaks standar SQL yang berjalan di Postgres (indikasi kode memang diarahkan ke Postgres).

---

## 4. TIDAK bermasalah
- Tipe kolom lain: `json` (7), `longText` (12), `mediumText`, `foreignId` (27), `uuid` (3), `string` (100), `char`, dll. — didukung penuh Postgres
- Tidak ditemukan `GROUP_CONCAT`, `DATE_FORMAT`, `IFNULL`, `FIND_IN_SET`, `RAND()`, fulltext index, atau raw query MySQL lain di kode aplikasi

---

## 5. Ringkasan prioritas kerjaan

1. **Fix seeder** `SET FOREIGN_KEY_CHECKS` → padanan Postgres
2. **Fix `LIKE` → `ILIKE`** untuk fitur search bebas-teks
3. **Update `.env`** + pasang ekstensi `pdo_pgsql`
4. **Audit migrasi** enum yang memakai `->change()`
5. **Tes ulang** seluruh seeder & fitur pencarian setelah migrasi
