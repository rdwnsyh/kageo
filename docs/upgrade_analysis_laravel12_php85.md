# Analisis Upgrade: Laravel 12 + PHP 8.5

> **Skenario**: Upgrade dari Laravel 11 (`^11.9`) + PHP `^8.4` → Laravel 12 (`^12.0`) + PHP `^8.5`
>
> **Tanggal Analisis**: 2026-07-01
>
> **Tingkat Kesulitan Keseluruhan**: 🟡 **Sedang** — Lebih mudah dibanding lompat ke Laravel 13, namun tetap ada beberapa breaking change yang perlu diperhatikan.

---

## Ringkasan Eksekutif

Upgrade ke Laravel 12 merupakan langkah yang **lebih konservatif** dibanding langsung ke Laravel 13. Laravel 12 adalah rilis LTS (Long-Term Support) yang menawarkan stabilitas jangka panjang. PHP 8.5 hanya membawa perubahan minor yang hampir sepenuhnya backward-compatible dengan PHP 8.4.

**Keuntungan utama skenario ini:**
- Filament v3 **masih kompatibel** dengan Laravel 12 → tidak perlu upgrade Filament major
- Risiko breaking change jauh lebih rendah dibanding skenario Laravel 13
- PHP 8.5 tidak memperkenalkan perubahan besar pada sintaks atau behaviour

---

## Tabel Kompatibilitas Package

| Nama Package | Versi Saat Ini | Kompatibilitas Laravel 12 + PHP 8.5 | Solusi / Tindakan yang Diperlukan |
| :--- | :--- | :--- | :--- |
| `laravel/framework` | `^11.9` | ✅ **Target: `^12.0`** | Ubah constraint di `composer.json` menjadi `^12.0`. |
| `filament/filament` | `^3.2` | ✅ **Kompatibel** | Filament v3.x mendukung Laravel 12. Tidak perlu upgrade major. |
| `filament/forms` | `^3.2` | ✅ **Kompatibel** | Tidak ada perubahan yang diperlukan. |
| `filament/spatie-laravel-media-library-plugin` | `^3.2` | ✅ **Kompatibel** | Tidak ada perubahan yang diperlukan. |
| `filament/widgets` | `^3.2` | ✅ **Kompatibel** | Tidak ada perubahan yang diperlukan. |
| `bezhansalleh/filament-shield` | `3.2.6` | ✅ **Kompatibel** | Karena Filament v3 tetap digunakan, Shield v3 tetap kompatibel. |
| `subfission/cas` | `^5.1` | ❌ **Inkompatibel (Abandoned)** | Harus **diganti** dengan `ecphp/laravel-cas` atau custom middleware CAS. |
| `rmsramos/activitylog` | `^1.0` | ⚠️ **Perlu Verifikasi** | Kompatibel selama Filament v3 & spatie-activitylog kompatibel. Test setelah `composer update`. |
| `spatie/laravel-activitylog` | `^4.9` | ✅ **Kompatibel** | Versi `^4.9` mendukung Laravel 12 dan PHP 8.5. |
| `jantinnerezo/livewire-alert` | `^3.0` | ⚠️ **Perlu Update Minor** | Mungkin memerlukan update patch terbaru dalam versi `^3.x`. |
| `stancl/tenancy` | `^3.9` | ✅ **Kompatibel** | Mendukung Laravel 12 secara native. |
| `mansoor/blade-lets-icons` | `^1.0` | ✅ **Kompatibel** | Package UI stateless, tidak ada breaking change. |
| `ryangjchandler/blade-tabler-icons` | `^2.3` | ✅ **Kompatibel** | Package UI stateless, tidak ada breaking change. |
| `predis/predis` | `^3.2` | ✅ **Kompatibel** | Tidak ada perubahan yang diperlukan. |
| `laravel/tinker` | `^2.9` | ✅ **Kompatibel** | Akan otomatis diperbarui oleh Composer. |
| `pestphp/pest` | `^3.4` | ✅ **Kompatibel** | Pest v3 mendukung Laravel 12. Tidak perlu upgrade ke v4. |
| `pestphp/pest-plugin-laravel` | `^3.0` | ✅ **Kompatibel** | Tidak ada perubahan yang diperlukan. |

---

## Detail Risiko: Package Bermasalah

### ❌ `subfission/cas` — WAJIB DIGANTI

| Aspek | Detail |
| :--- | :--- |
| **Status** | Package **Abandoned** — tidak mendukung Laravel 12 |
| **Risiko** | 🔴 Tinggi — Fitur autentikasi CAS akan **gagal total** setelah upgrade |
| **Solusi** | Migrasi ke `ecphp/laravel-cas` atau buat custom middleware CAS |
| **Estimasi** | 1–3 hari kerja |

### ⚠️ `jantinnerezo/livewire-alert` — Update Minor

| Aspek | Detail |
| :--- | :--- |
| **Status** | Perlu dicek kompatibilitas exact dengan Laravel 12 dan Livewire terbaru |
| **Risiko** | 🟡 Rendah — Kemungkinan besar hanya perlu `composer update` |
| **Solusi** | Jalankan `composer update jantinnerezo/livewire-alert` dan verifikasi di UI |

---

## Perubahan Breaking Laravel 11 → 12

| Area | Perubahan |
| :--- | :--- |
| **Carbon 3** | Laravel 12 menggunakan Carbon 3 by default. Periksa custom Carbon usage. |
| **Queue / Job** | Perubahan minor pada serialisasi Job — verifikasi semua queued job |
| **Config** | Beberapa default config baru ditambahkan — jalankan `php artisan config:publish` |
| **PHP Minimum** | Tidak berubah dari PHP 8.2+. PHP 8.5 tetap didukung penuh. |

> Referensi lengkap: https://laravel.com/docs/12.x/upgrade

---

## Perubahan PHP 8.4 → 8.5

| Fitur / Perubahan | Dampak |
| :--- | :--- |
| **Property Hooks (stable)** | Fitur baru opsional, tidak ada breaking change |
| **Asymmetric Visibility** | Fitur baru opsional, tidak ada breaking change |
| **Deprecation warnings** | Beberapa fungsi deprecated di 8.4 mungkin lebih ketat — perlu diperiksa |

> ✅ Migrasi dari PHP 8.4 ke PHP 8.5 adalah yang **paling aman** dari semua skenario upgrade.

---

## Perbandingan Skenario Upgrade

| Aspek | 🟡 Laravel 12 + PHP 8.5 | 🔴 Laravel 13 + PHP 8.5 |
| :--- | :--- | :--- |
| **Filament** | ✅ v3 tetap bisa dipakai | ❌ Wajib upgrade ke v4 |
| **filament-shield** | ✅ v3 tetap bisa dipakai | ❌ Wajib upgrade ke v4 |
| **subfission/cas** | ❌ Wajib ganti (abandoned) | ❌ Wajib ganti (abandoned) |
| **pestphp/pest** | ✅ v3 cukup | ⚠️ Perlu v4 |
| **spatie/laravel-activitylog** | ✅ v4 cukup | ⚠️ Perlu v5 |
| **livewire-alert** | ⚠️ Update minor | ⚠️ Update mayor |
| **Estimasi Total Effort** | **~2–5 hari kerja** | **~7–14 hari kerja** |
| **Risiko Regresi** | 🟡 Sedang | 🔴 Tinggi |
| **Cocok untuk** | Upgrade jangka menengah (LTS) | Upgrade jangka panjang |

---

## Rencana Migrasi yang Direkomendasikan

### Fase 1: Persiapan (1 hari)
- [ ] Buat branch baru: `upgrade/laravel-12-php-85`
- [ ] Update PHP runtime ke 8.5 di environment lokal dan staging
- [ ] Baca Laravel 12 Upgrade Guide secara lengkap
- [ ] Catat semua method/fitur deprecated yang digunakan di codebase

### Fase 2: Ganti Package Bermasalah (1–3 hari)
- [ ] **Migrasi `subfission/cas`** → `ecphp/laravel-cas` atau custom middleware
- [ ] Verifikasi alur autentikasi CAS end-to-end di staging

### Fase 3: Update `composer.json` (setengah hari)

```json
{
    "require": {
        "php": "^8.5",
        "laravel/framework": "^12.0"
    }
}
```

- [ ] Jalankan `composer update` dan perbaiki semua dependency conflict

### Fase 4: Perbaikan Breaking Changes (1–2 hari)
- [ ] Periksa dan perbaiki penggunaan Carbon 3 jika ada
- [ ] Jalankan `php artisan config:publish --force` untuk sync config baru
- [ ] Perbaiki semua deprecation warning yang muncul

### Fase 5: Testing & Validasi (1 hari)
- [ ] Jalankan full test suite: `php artisan test`
- [ ] Manual testing alur CAS login, multi-tenancy, dan activity log
- [ ] Verifikasi semua panel Filament berfungsi normal
- [ ] Deploy ke staging dan lakukan smoke test

---

## Kesimpulan

> **Rekomendasi**: Skenario **Laravel 12 + PHP 8.5** adalah pilihan yang **paling pragmatis dan aman** untuk jangka menengah.
>
> - Effort upgrade jauh lebih rendah (~2–5 hari vs ~7–14 hari untuk Laravel 13)
> - Tidak perlu upgrade major Filament (perubahan terbesar di skenario Laravel 13)
> - Laravel 12 adalah versi LTS dengan dukungan security fix jangka panjang
> - Satu-satunya pekerjaan besar yang tidak bisa dihindari adalah **penggantian `subfission/cas`**
