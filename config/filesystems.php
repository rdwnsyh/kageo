<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Upload Disk
    |--------------------------------------------------------------------------
    |
    | Disk untuk file yang diunggah user/admin (gambar koleksi, KTP, surat,
    | foto profil, audio/video/dokumen). "public" = storage/app/public (lokal),
    | "s3" = Object Storage ESDM (StorageGRID). Selalu akses lewat
    | App\Support\Uploads, jangan hardcode ->disk('public').
    |
    */

    'uploads' => env('UPLOAD_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            // URL storage dibuat ROOT-RELATIVE + sadar subpath (mis. "/kageo/storage").
            // Filament ImageColumn/FileUpload/ImageEntry me-resolve gambar lewat
            // Storage::disk('public')->url() — BUKAN asset()/url() — sehingga TIDAK
            // ikut URL::forceRootUrl(host+/kageo) dari ForceBasePath. Kalau di-hardcode
            // env('APP_URL').'/storage' hasilnya "https://domain/storage" (tanpa /kageo,
            // dan terkunci ke domain) -> gambar 404 di subpath & saat akses via IP.
            // Root-relative "/kageo/storage" ikut host+scheme halaman saat itu, jadi
            // aman via domain MAUPUN IP, http MAUPUN https. Root deploy (APP_BASE_PATH
            // kosong) -> "/storage" (perilaku relatif standar).
            'url' => rtrim((string) env('APP_BASE_PATH', ''), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        'exports' => [
            'driver' => 'local',
            'root' => storage_path('app/exports'),
            // Root-relative + sadar subpath, alasan sama dengan disk 'public' di atas.
            'url' => rtrim((string) env('APP_BASE_PATH', ''), '/').'/storage/exports',
            'visibility' => 'public',
            'throw' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            // S3 ESDM hanya bisa dijangkau dari jaringan internal/server yang
            // di-whitelist, BUKAN dari browser user. Jadi URL publik file
            // diarahkan ke route proxy app (MediaController, "/media/{path}")
            // yang men-stream object dari bucket. Root-relative + sadar subpath
            // seperti disk 'public'.
            'url' => env('AWS_URL', rtrim((string) env('APP_BASE_PATH', ''), '/').'/media'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            // Object selalu private: dibaca via proxy, tidak pernah langsung.
            'visibility' => 'private',
            'options' => ['ACL' => 'private'],
            // Gagal tulis ke S3 harus kelihatan, jangan sampai path tersimpan di DB
            // padahal object-nya tidak ada.
            'throw' => env('AWS_THROW', true),
            'http' => [
                'verify' => env('AWS_VERIFY_SSL', true),
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
