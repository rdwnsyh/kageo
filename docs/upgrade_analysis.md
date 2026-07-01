| Nama Package                   | Versi Saat Ini | Kompatibilitas Laravel 13       | Solusi / Tindakan yang Diperlukan                                                                |
| :----------------------------- | :------------- | :------------------------------ | :----------------------------------------------------------------------------------------------- |
| `laravel/framework`            | `^11.9`        | ⚠️ Target: `^13.0`              | Ubah constraint di `composer.json` menjadi `^13.0`.                                              |
| `filament/filament`            | `^3.2`         | ❌ **Tidak Kompatibel**         | Harus melakukan upgrade major ke **Filament v4.x**.                                              |
| `bezhansalleh/filament-shield` | `3.2.6`        | ❌ **Tidak Kompatibel**         | Harus di-upgrade ke versi **v4.x** (sesuai Filament v4).                                         |
| `subfission/cas`               | `^5.1`         | ❌ **Inkompatibel (Abandoned)** | Ganti dengan package aktif seperti `ecphp/laravel-cas` atau buat custom middleware CAS.          |
| `rmsramos/activitylog`         | `^1.0`         | ⚠️ **Tidak Kompatibel di v4**   | Migrasi ke plugin alternatif yang mendukung Filament v4, seperti `pxlrbt/filament-activity-log`. |
| `spatie/laravel-activitylog`   | `^4.9`         | ⚠️ **Perlu Upgrade**            | Upgrade ke versi **v5.x** (mendukung Laravel 12/13 & PHP 8.4+).                                  |
| `jantinnerezo/livewire-alert`  | `^3.0`         | ⚠️ **Perlu Upgrade**            | Upgrade ke versi **v4.2.0+** agar mendukung Laravel 13.                                          |
| `stancl/tenancy`               | `^3.9`         | **Kompatibel**                  | Mendukung Laravel 13 secara native.                                                              |
| `pestphp/pest`                 | `^3.4`         | ⚠️ **Perlu Upgrade**            | Upgrade ke versi **^4.0** untuk menyesuaikan dengan PHPUnit 12 di Laravel 13.                    |

---
