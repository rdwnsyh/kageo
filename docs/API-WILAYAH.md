# Integrasi API Wilayah ESDM

Dokumentasi lengkap untuk integrasi API Wilayah ESDM ke dalam sistem KaGeo.

## 📋 Daftar Isi

1. [Konfigurasi](#konfigurasi)
2. [Struktur File](#struktur-file)
3. [Cara Penggunaan](#cara-penggunaan)
4. [Endpoint API](#endpoint-api)
5. [Troubleshooting](#troubleshooting)

## 🔧 Konfigurasi

### 1. Environment Variables

Tambahkan konfigurasi berikut ke file `.env`:

```env
# API Wilayah ESDM Configuration
WILAYAH_API_URL=https://apicdev.esdm.go.id/development/dev-sandbox
WILAYAH_CLIENT_ID=your_client_id_here
WILAYAH_CLIENT_SECRET=your_client_secret_here
WILAYAH_API_KEY=WILAYAH
WILAYAH_VERIFY_SSL=false
```

### 2. Credentials

Dapatkan credentials dari:

-   **Client ID** dan **Client Secret**: Hubungi tim API ESDM atau administrator
-   **API Key**: Default adalah `WILAYAH` (bisa disesuaikan dengan dokumentasi API)

## 📁 Struktur File

```
app/
├── Services/
│   └── WilayahApiService.php          # Service class untuk API Wilayah
├── Filament/
│   └── Resources/
│       └── DataKoleksiResource.php    # Resource dengan dropdown dinamis
config/
└── services.php                        # Konfigurasi API
```

## 🚀 Cara Penggunaan

### Di DataKoleksiResource

Dropdown wilayah sekarang mengambil data dari API secara otomatis:

```php
// Provinsi - otomatis load dari API
Forms\Components\Select::make('propinsi')
    ->label('Provinsi')
    ->options(function () {
        $wilayahService = app(WilayahApiService::class);
        return $wilayahService->getProvinsi();
    })
    ->searchable()
    ->live()

// Kota - load berdasarkan provinsi yang dipilih
Forms\Components\Select::make('kota')
    ->options(function (Get $get) {
        $provinsiId = $get('propinsi');
        if (!$provinsiId) return [];

        $wilayahService = app(WilayahApiService::class);
        return $wilayahService->getKotaByProvinsi($provinsiId);
    })
    ->searchable()
    ->live()
```

### Cache System

Data wilayah di-cache untuk meningkatkan performa:

-   **Provinsi**: Cache 30 hari
-   **Kota**: Cache 30 hari per provinsi
-   **Kecamatan**: Cache 30 hari per kota
-   **Desa**: Cache 30 hari per kecamatan

#### Clear Cache

Untuk clear cache wilayah:

```php
$wilayahService = app(WilayahApiService::class);
$wilayahService->clearCache();
```

Atau via Artisan command:

```bash
php artisan cache:clear
```

## 🔌 Endpoint API

### 1. Get Provinsi

**Endpoint:** `GET /wilayah/provinsi`

**Response:**

```json
{
    "data": [
        {
            "id": "11",
            "kode": "11",
            "nama": "ACEH"
        },
        {
            "id": "12",
            "kode": "12",
            "nama": "SUMATERA UTARA"
        }
    ]
}
```

### 2. Get Kota by Provinsi

**Endpoint:** `GET /wilayah/kota/{provinsi_id}`

**Example:** `GET /wilayah/kota/11`

**Response:**

```json
{
    "data": [
        {
            "id": "1101",
            "kode": "1101",
            "nama": "KABUPATEN SIMEULUE",
            "provinsi_id": "11"
        }
    ]
}
```

### 3. Get Kecamatan by Kota

**Endpoint:** `GET /wilayah/kecamatan/{kota_id}`

**Example:** `GET /wilayah/kecamatan/1101`

**Response:**

```json
{
    "data": [
        {
            "id": "1101010",
            "kode": "1101010",
            "nama": "TEUPAH SELATAN",
            "kota_id": "1101"
        }
    ]
}
```

### 4. Get Desa by Kecamatan

**Endpoint:** `GET /wilayah/desa/{kecamatan_id}`

**Example:** `GET /wilayah/desa/1101010`

**Response:**

```json
{
    "data": [
        {
            "id": "1101010001",
            "kode": "1101010001",
            "nama": "LATIUNG",
            "kecamatan_id": "1101010"
        }
    ]
}
```

## 🔍 Troubleshooting

### 1. Dropdown Kosong / Tidak Muncul Data

**Penyebab:**

-   Credentials salah
-   API endpoint tidak tersedia
-   SSL verification error

**Solusi:**

```bash
# 1. Check logs
tail -f storage/logs/laravel.log

# 2. Test API connection
php artisan tinker
>>> $service = app(\App\Services\WilayahApiService::class);
>>> $service->getProvinsi();

# 3. Clear cache
php artisan cache:clear
```

### 2. Error: "Wilayah API Error"

**Solusi:**

1. Pastikan credentials benar di `.env`
2. Pastikan `WILAYAH_VERIFY_SSL=false` untuk development
3. Check koneksi internet
4. Check log di `storage/logs/laravel.log`

### 3. Data Tidak Update

**Solusi:**

```bash
# Clear cache wilayah
php artisan cache:clear

# Atau via Tinker
php artisan tinker
>>> $service = app(\App\Services\WilayahApiService::class);
>>> $service->clearCache();
```

### 4. Fallback ke Data Default

Jika API gagal, sistem akan menggunakan data default provinsi Indonesia.

**Check di log:**

```
[timestamp] Wilayah API Error - Provinsi
[timestamp] Using fallback default provinces
```

## 📝 Catatan Penting

1. **Development vs Production:**

    - Development: `WILAYAH_VERIFY_SSL=false`
    - Production: `WILAYAH_VERIFY_SSL=true`

2. **Rate Limiting:**

    - API mungkin memiliki rate limit
    - Cache system membantu mengurangi API calls

3. **Data Consistency:**

    - Cache 30 hari memastikan data konsisten
    - Clear cache jika ada update data wilayah

4. **Error Handling:**
    - Sistem memiliki fallback untuk provinsi
    - Log semua error di `storage/logs/laravel.log`

## 🔐 Security

-   **Jangan commit credentials** ke repository
-   Gunakan `.env` untuk sensitive data
-   Enable SSL verification di production
-   Rotate credentials secara berkala

## 📞 Support

Untuk bantuan lebih lanjut:

-   Check documentation: `/docs/API-WILAYAH.md`
-   Check logs: `storage/logs/laravel.log`
-   Contact: Administrator sistem

---

**Last Updated:** December 16, 2025
**Version:** 1.0.0
