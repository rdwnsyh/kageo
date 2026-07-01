# Analisis Migrasi ke PHP 8.5 dan Laravel 13

Dokumen ini berisi analisis kelayakan, risiko, dan daftar perubahan yang diperlukan untuk melakukan upgrade pada project ini dari **PHP 8.4** dan **Laravel 11** ke **PHP 8.5** dan **Laravel 13**.

## Ringkasan Eksekutif

* **Status Keamanan:** ⚠️ **Membutuhkan Perhatian Khusus**. Core PHP 8.5 dan Laravel 13 sangat stabil dan memiliki *backwards-compatibility* yang tinggi, tetapi **banyak package pihak ketiga di project ini (termasuk Filament v3 dan CAS) yang tidak mendukung Laravel 13 secara langsung.**
* **Tingkat Kesulitan Migrasi:** **Sedang - Tinggi** (dikarenakan perlu melakukan upgrade major pada Filament dari v3 ke v4, serta mengganti package CAS yang sudah tidak dimaintain).
* **Rekomendasi:** Jangan langsung melakukan upgrade di production. Buat branch baru dan lakukan migrasi secara bertahap di lingkungan lokal/staging.

---

## Analisis Kompatibilitas Dependensi ([composer.json](file:///Users/arifintajul4/Projects/koleksi-mg/composer.json))

Berikut adalah daftar package yang ada di project Anda saat ini beserta status kompatibilitasnya dengan Laravel 13:

| Nama Package | Versi Saat Ini | Kompatibilitas Laravel 13 | Solusi / Tindakan yang Diperlukan |
| :--- | :--- | :--- | :--- |
| `laravel/framework` | `^11.9` | ⚠️ Target: `^13.0` | Ubah constraint di `composer.json` menjadi `^13.0`. |
| `filament/filament` | `^3.2` | ❌ **Tidak Kompatibel** | Harus melakukan upgrade major ke **Filament v4.x**. |
| `bezhansalleh/filament-shield` | `3.2.6` | ❌ **Tidak Kompatibel** | Harus di-upgrade ke versi **v4.x** (sesuai Filament v4). |
| `subfission/cas` | `^5.1` | ❌ **Inkompatibel (Abandoned)** | Ganti dengan package aktif seperti `ecphp/laravel-cas` atau buat custom middleware CAS. |
| `rmsramos/activitylog` | `^1.0` | ⚠️ **Tidak Kompatibel di v4** | Migrasi ke plugin alternatif yang mendukung Filament v4, seperti `pxlrbt/filament-activity-log`. |
| `spatie/laravel-activitylog` | `^4.9` | ⚠️ **Perlu Upgrade** | Upgrade ke versi **v5.x** (mendukung Laravel 12/13 & PHP 8.4+). |
| `jantinnerezo/livewire-alert` | `^3.0` | ⚠️ **Perlu Upgrade** | Upgrade ke versi **v4.2.0+** agar mendukung Laravel 13. |
| `stancl/tenancy` | `^3.9` |  **Kompatibel** | Mendukung Laravel 13 secara native. |
| `pestphp/pest` | `^3.4` | ⚠️ **Perlu Upgrade** | Upgrade ke versi **^4.0** untuk menyesuaikan dengan PHPUnit 12 di Laravel 13. |

---

## Daftar Perubahan Penting (Changelog & Deprecations)

### 1. PHP 8.5
* **Deprecations (Peringatan Kerusakan):**
  * Penggunaan cast non-canonical seperti `(boolean)`, `(integer)`, `(double)`, dan `(binary)` telah didepresiasi. Anda harus menggunakan alias standar: `(bool)`, `(int)`, `(float)`, dan `(string)`.
  * Operator backtick (`` ` ``) untuk eksekusi shell (`shell_exec`) kini didepresiasi.
  * Beberapa fungsi eksternal seperti `curl_close()` dan `finfo_close()` tidak lagi diperlukan karena penutupan resource sekarang ditangani secara otomatis oleh PHP.
* **Fitur Baru (Opsional untuk Digunakan):**
  * **Pipe Operator (`|>`)**: Memungkinkan chaining pemanggilan fungsi secara lebih bersih.
  * Fungsi native `array_first()` dan `array_last()`.

### 2. Laravel 13
* **Persyaratan PHP**: Minimal PHP 8.3.
* **Carbon 3**: Laravel 13 sepenuhnya menggunakan Carbon v3. Pastikan tidak ada dependensi waktu Anda yang bergantung pada Carbon v2.
* **Laravel AI SDK**: Paket AI bawaan yang opsional untuk diintegrasikan.
* **Redis Key Prefix**: Perubahan minor pada format default penamaan fallback key pada sesi/cache Redis.

---

## Panduan Langkah Migrasi (Rekomendasi)

1. **Persiapan Awal:**
   Pastikan PHP di lokal Anda sudah menggunakan versi 8.5. Buat branch baru untuk proses upgrade:
   ```bash
   git checkout -b upgrade/php85-laravel13
   ```

2. **Deteksi Konflik Dependensi:**
   Jalankan perintah berikut untuk melihat dependensi yang memblokir secara rinci:
   ```bash
   composer why-not laravel/framework "^13.0"
   ```

3. **Perbarui `composer.json`:**
   Sesuaikan versi package sesuai dengan tabel kompatibilitas di atas, lalu jalankan:
   ```bash
   composer update
   ```

4. **Migrasi Filament v3 ke v4:**
   Ikuti panduan upgrade resmi dari Filament karena v4 menggunakan Tailwind CSS v4 sebagai default sedangkan v3 menggunakan Tailwind CSS v3.

5. **Bersihkan Cache & Jalankan Pengujian:**
   ```bash
   php artisan cache:clear
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   
   # Jalankan test suite Anda
   vendor/bin/pest
   ```
