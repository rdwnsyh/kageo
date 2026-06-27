# Ringkasan Pembaruan Akses Kontrol (Access Control)

Berikut adalah daftar pembaruan yang telah diimplementasikan untuk memenuhi kebutuhan **Access Control Matriks** aplikasi KaGeo:

---

### 1. Penamanan Error Page 404 pada Admin Panel
* **Berkas yang Diubah**: [bootstrap/app.php](file:///Users/arifintajul4/Projects/koleksi-mg/bootstrap/app.php)
* **Deskripsi**: Semua upaya akses ilegal atau tidak sah (unauthorized/403) pada area admin (`/admin/*` atau `/kageo/admin*`) sekarang akan menangkap pengecualian (`AuthorizationException` & `HttpException` status 403) dan mengembalikan respons **Error Page 404 (Not Found)**. Ini menyembunyikan eksistensi modul administrasi dari pengguna yang tidak berhak.

### 2. Registrasi Policy untuk Model Pihak Ketiga (Spatie)
* **Berkas yang Diubah**: [AppServiceProvider.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Providers/AppServiceProvider.php)
* **Deskripsi**: Mendaftarkan model pihak ketiga (Spatie Role dan Spatie Activity Log) ke policy-nya masing-masing secara eksplisit dalam `Gate`:
  * `Spatie\Permission\Models\Role` -> `App\Policies\RolePolicy`
  * `Spatie\Activitylog\Models\Activity` -> `App\Policies\ActivityPolicy`
* **Hasil**: Navigasi sidebar menu serta akses URL ke modul peran (`shield/roles`) dan log aktivitas (`activity-log`) akan disembunyikan/ditolak secara tepat berdasarkan hak akses pengguna.

### 3. Pemisahan Hak Akses Resource Koleksi & Storage (Decoupling)
* **Berkas yang Diubah**: 
  * [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php)
  * [ViewStorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/ViewStorageResource.php)
* **Deskripsi**: Kedua resource ini menggunakan satu model database yang sama (`DataKoleksi`). Kami mengesampingkan (override) metode otorisasi bawaan (`canViewAny`, `canCreate`, `canEdit`, `canDelete`, `canDeleteAny`, dsb.) langsung di kelas resource masing-masing:
  * `DataKoleksiResource` memvalidasi izin spesifik model: `data::koleksi` (CRUD).
  * `ViewStorageResource` memvalidasi izin spesifik: `view::storage` (Read-only) dan mengembalikan nilai `false` untuk semua aksi penulisan data (create, edit, delete).
* **Hasil**: Tombol hapus dan aksi hapus massal (Bulk Delete Action) otomatis tersembunyi bagi pengguna berspesifikasi peran `Data Entry` (CRU).

### 4. Middleware Keamanan untuk Halaman Depan (Frontend)
* **Berkas Baru**: [FrontendAccessControl.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Http/Middleware/FrontendAccessControl.php) (didaftarkan di `bootstrap/app.php`)
* **Deskripsi**: Middleware ini memeriksa peran pengguna yang masuk untuk halaman frontend:
  * **Auditor**: Mengembalikan 404 ketika mengakses `/koleksi`, `/categories`, `/search`, `/cart`, `/my-loans`, `/checkout`, `/success`, dan `/cancel`.
  * **Pengunjung**: Mengembalikan 404 ketika mengakses `/cart`, `/my-loans`, `/checkout`, `/success`, dan `/cancel`.
  * **Admin Koleksi / Data Entry**: Mengembalikan 404 ketika mengakses `/checkout`, `/success`, dan `/cancel`.
  * **Tamu / Pengunjung Belum Login (Guest)**: Otomatis dialihkan ke halaman login saat mencoba membuka keranjang (`/cart`).

### 5. Penyesuaian Antarmuka Pengguna (UI/Blade)
* **Berkas yang Diubah**:
  * [navbar.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/partials/navbar.blade.php) - Menyembunyikan menu Kategori, Koleksi, Keranjang, dan My Loans dari peran yang tidak berhak (Auditor & Pengunjung).
  * [cart-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/cart-page.blade.php) - Menghilangkan tombol checkout aktif dan menggantinya dengan pesan peringatan bagi peran non-Peminjam/non-Administrator.
  * [koleksi-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-page.blade.php) - Menyembunyikan aksi "Tambah ke Keranjang" dari pengguna dengan peran `Pengunjung`.
  * [koleksi-detail-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-detail-page.blade.php) - Menonaktifkan tombol keranjang di halaman detail untuk peran `Pengunjung`.

### 6. Pengabaian Redirect SSO CAS untuk Lingkungan Lokal (Development Bypass)
* **Berkas yang Diubah**:
  * [Navbar.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Livewire/Partials/Navbar.php)
  * [FilamentSSOLogout.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Http/Middleware/FilamentSSOLogout.php)
  * [SSOController.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Http/Controllers/Auth/SSOController.php)
* **Deskripsi**: Ketika mendeteksi lingkungan pengembangan lokal (`config('app.env') === 'local'`), aksi logout untuk akun pengguna internal/SSO tidak akan dialihkan ke server Single Logout (SLO) CAS di domain `ngembangin.esdm.go.id` (yang memicu blokir firewall/WAF). Sebaliknya, sistem langsung menghapus sesi lokal dan mengarahkan kembali ke halaman login lokal (`/login`).

### 7. Pengalihan Otomatis Halaman Landing Panel Admin
* **Berkas yang Diubah**: [Dashboard.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Pages/Dashboard.php)
* **Deskripsi**: Jika pengguna masuk ke panel admin tetapi tidak memiliki akses ke Dashboard default (atau harus langsung mendarat di halamannya), sistem akan otomatis melakukan pengalihan (`mount()`):
  * **Auditor** dialihkan langsung ke halaman **Activity Logs** (`/admin/activitylogs`).
  * **Admin Koleksi / Data Entry** dialihkan langsung ke halaman **Data Koleksi** (`/admin/data-koleksi`).

### 8. Penyaringan Hak Akses pada Custom Navigation Builder Sidebar
* **Berkas yang Diubah**: [AdminPanelProvider.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Providers/Filament/AdminPanelProvider.php)
* **Deskripsi**: Penyesuaian navigasi kustom agar mengevaluasi izin `canViewAny()` untuk setiap resource. Jika peran tidak memiliki izin (seperti Auditor), menu terkait dan grup navigasi induknya akan otomatis disembunyikan. Selain itu, menu tautan **Dashboard** juga disembunyikan untuk peran **Auditor, Data Entry, dan Admin Koleksi**.

### 9. Perbaikan AJAX/Route Update Livewire Lingkungan Lokal
* **Berkas yang Diubah**:
  * [AppServiceProvider.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Providers/AppServiceProvider.php)
  * [livewire.php](file:///Users/arifintajul4/Projects/koleksi-mg/config/livewire.php)
  * [FrontendAccessControl.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Http/Middleware/FrontendAccessControl.php)
* **Deskripsi**:
  * Mengabaikan override rute kustom Livewire `/kageo/livewire/update` saat berjalan di lokal (`local`) sehingga menggunakan endpoint standard `/livewire/update` (menghindari error 404).
  * Menambahkan pengecualian pada middleware `FrontendAccessControl` agar tidak mencegat request AJAX milik Livewire (sehingga halaman Livewire/Filament dapat dimuat tanpa error 404 bagi semua peran).
