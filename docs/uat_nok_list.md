# Daftar Temuan NOK - User Acceptance Testing (UAT) KaGeo

Berikut adalah daftar temuan dengan status **NOK** berdasarkan dokumen [Salinan dari Form UAT Kageo 3 - Administrator.csv](file:///Users/arifintajul4/Projects/koleksi-mg/docs/Salinan%20dari%20Form%20UAT%20Kageo%203%20-%20Administrator.csv), dikelompokkan berdasarkan modul aplikasi.

---

## 1. Modul: Dashboard
* **No. Baris CSV**: 21 & 22
* **Fitur**: Akses lihat dan tutup data grafik (Pie Chart/Doughnut)
* **Deskripsi Masalah**: 
  - Saat memilih/uncheck "Peminjaman" pada pie chart, chart menampilkan grafik pengembalian, namun tidak bisa di-uncheck kembali.
  - Saat memilih/uncheck "Pengembalian" pada pie chart, chart menampilkan grafik peminjaman, namun tidak bisa di-uncheck kembali.
* **Penyebab**: Segment legend pada Chart.js bertipe doughnut/pie di Filament memiliki batasan interaksi bawaan, atau diperlukan penyesuaian dataset agar peminjaman dan pengembalian lebih responsif dan dapat difilter secara independen.

---

## 2. Modul: Master Data -> Data Koleksi
* **No. Baris CSV**: 79 & 142
* **Fitur**: Tambah/Ubah Data Koleksi (Lokasi Temuan)
* **Deskripsi Masalah**: Ketika memilih opsi "Luar Negeri" pada kolom "Ditemukan", pilihan input wilayah lainnya (seperti negara/benua, provinsi luar, kota luar) tidak muncul atau tidak dapat diisi secara manual.
* **Penyebab**: Kolom provinsi dan kota saat ini terkunci menggunakan opsi dropdown dinamis dari API Wilayah Indonesia (yang hanya berlaku jika ditemukan di "Dalam Negeri").
* **Rencana Solusi**: Menampilkan input teks biasa (`TextInput`) untuk `pulau` (Negara/Benua), `propinsi`, dan `kota` jika "Luar Negeri" dipilih, dan menyembunyikan dropdown wilayah dinamis Indonesia.

* **No. Baris CSV**: 84 & 149
* **Fitur**: Tambah/Ubah Data Koleksi (Media)
* **Deskripsi Masalah**: Gagal mengunggah gambar/audio/video/dokumen (muncul pesan error) dan tidak ada petunjuk batasan tipe serta ukuran file maksimal.
* **Penyebab**: Masalah konfigurasi symlink storage local atau direktori temporary Livewire (`livewire-tmp`) yang tidak memiliki hak akses tulis yang tepat. Batasan validasi ukuran dan tipe belum ditampilkan dengan jelas di UI helper text.
* **Rencana Solusi**: Memberikan helper text tipe dan ukuran maksimal di form, dan memperbaiki hak akses/direktori upload di lokal.

* **No. Baris CSV**: 154 - 155
* **Fitur**: Impor Data Koleksi
* **Deskripsi Masalah**: Proses impor data dari CSV gagal atau tidak berjalan.
* **Penyebab**:
  1. Driver antrean (`QUEUE_CONNECTION`) di `.env` diatur ke `database` tetapi worker antrean (`php artisan queue:work`) tidak dijalankan di lokal, sehingga proses impor tertahan selamanya di tabel `jobs`.
  2. Kolom `kolektor` pada `DataKoleksiImporter` diatur sebagai `required` padahal di database bersifat `nullable`, sehingga baris CSV tanpa kolektor akan gagal diimpor.
* **Rencana Solusi**: Mengubah `kolektor` menjadi `nullable` di importer, dan menyarankan perubahan `QUEUE_CONNECTION=sync` untuk lokal.

* **No. Baris CSV**: 156 - 158
* **Fitur**: Ekspor Data Koleksi (Tunggal & Massal/Bulk)
* **Deskripsi Masalah**: Ekspor data ke CSV tidak berjalan dan file tidak terunduh.
* **Penyebab**: Masalah antrean (`QUEUE_CONNECTION=database`) yang sama seperti proses impor.

---

## 3. Modul: Master Data -> Lihat Data Storage
* **No. Baris CSV**: 159
* **Fitur**: Filter data storage (Saringan Kriteria)
* **Deskripsi Masalah**: Tidak bisa menemukan lokasi "Non Storage" saat menyaring data.
* **Penyebab**: Bug penamaan variabel di indikator filter `ViewStorageResource.php`. Mengakses `$data['lokasi']` padahal input form bernama `lokasi_search`.
* **Rencana Solusi**: Memperbaiki indikator filter agar membaca `$data['lokasi_search']`.

* **No. Baris CSV**: 161
* **Fitur**: Pencarian data dengan kata kunci
* **Deskripsi Masalah**: Muncul error 500 (Internal Server Error) saat melakukan pencarian kata kunci.
* **Penyebab**: Di `ViewStorageResource.php` tabel, kolom `peta` ditandai sebagai `searchable()`, namun kolom `peta` tidak ada di tabel database `data_koleksis`.
* **Rencana Solusi**: Menghapus kolom `peta` dari daftar kolom pencarian tabel.

---

## 4. Modul: Jenis Koleksi Geologi -> Kelompok Koleksi
* **No. Baris CSV**: 173 & 181
* **Fitur**: Tambah/Ubah Data Kelompok Koleksi
* **Deskripsi Masalah**: Gagal mengunggah gambar kelompok koleksi.
* **Penyebab**: Masalah permission penulisan storage/antrean file upload temporary Livewire di server/lokal.

---

## 5. Modul: Transaksi -> Peminjaman
* **No. Baris CSV**: 226
* **Fitur**: Pencarian Data Peminjaman
* **Deskripsi Masalah**: Pencarian gagal, data tidak muncul saat mencari berdasarkan nama peminjam.
* **Penyebab**: Kolom `user.name` (Peminjam) di tabel `LoanResource` belum diatur sebagai `searchable()`.
* **Rencana Solusi**: Menambahkan `->searchable()` pada kolom `user.name` di `LoanResource.php`.

* **No. Baris CSV**: 245 - 249 & 265 - 266
* **Fitur**: Tambah/Ubah Data Peminjaman
* **Deskripsi Masalah**: Gagal mengunggah KTP/Surat sehingga tidak bisa melanjutkan ke langkah berikutnya (wizard terhambat).
* **Penyebab**: Masalah permission storage local dan ketiadaan petunjuk batas ukuran/format file.
* **Rencana Solusi**: Menambahkan batasan validasi dan helper text yang jelas pada field upload KTP dan Surat.

---

## 6. Modul: Transaksi -> Pengembalian
* **No. Baris CSV**: 271, 272, 274, 275, 293, 294, 307 - 311
* **Fitur**: Pengujian Halaman Pengembalian
* **Deskripsi Masalah**: Status NOK karena "belum bisa dicoba karena belum bisa input data peminjaman" (tergantung pada kegagalan upload KTP/Surat peminjaman).
* **Rencana Solusi**: Diatasi otomatis setelah perbaikan upload file pada transaksi peminjaman selesai.

* **No. Baris CSV**: 288
* **Fitur**: Unggah Surat Pengembalian
* **Deskripsi Masalah**: Gagal mengunggah surat pengembalian.
* **Penyebab**: Masalah permission storage local yang sama.

---

## 7. Modul: User Management -> Users
* **No. Baris CSV**: 360 - 362 & 371 - 373
* **Fitur**: Tambah/Ubah User (Password & Otorisasi)
* **Deskripsi Masalah**:
  1. Tidak bisa unggah foto profil user.
  2. Tidak ada email verifikasi yang dikirimkan setelah pembuatan/pembaruan user.
  3. Kebutuhan validasi password:
     - Saat registrasi baru (Create): minimal 16 karakter, kombinasi huruf besar, kecil, angka, dan simbol.
     - Saat ubah data (Edit/Update): minimal 12 karakter, kombinasi huruf besar, kecil, angka, dan simbol.
* **Rencana Solusi**:
  - Menambahkan implementasi `MustVerifyEmail` pada model `User` dan mengirimkan email verifikasi setelah pembuatan/pembaruan user eksternal.
  - Menerapkan aturan validasi password menggunakan regex dinamis di `UserResource.php`.

* **No. Baris CSV**: 354 & 378
* **Fitur**: Ekspor Data User ke CSV
* **Deskripsi Masalah**: Ekspor tidak berjalan.
* **Penyebab**: Masalah antrean queue local.

---

## 8. Modul: User Management -> Roles
* **No. Baris CSV**: 382
* **Fitur**: Tampilan Kolom di Tabel Roles
* **Deskripsi Masalah**: Tidak ada tombol columns untuk memilih kolom tabel.
* **Penyebab**: Resource `RoleResource` bawaan package (Shield) belum dipublikasikan sehingga kolomnya tidak diatur agar `toggleable()`.
* **Rencana Solusi**: Mengubah kolom di `RoleResource` (yang baru dipublikasikan) menjadi `toggleable()`.

* **No. Baris CSV**: 388
* **Fitur**: Hak Akses Role
* **Deskripsi Masalah**: User yang sudah diberikan role view tetap tidak bisa membuka halaman (403 Forbidden).
* **Penyebab**:
  - Model `DataKoleksi` digunakan oleh dua resource (`DataKoleksiResource` untuk CRUD koleksi dan `ViewStorageResource` untuk lihat storage).
  - Kebijakan `DataKoleksiPolicy.php` saat ini hanya mengevaluasi izin `'view::storage'`, sehingga pengguna dengan hak akses CRUD (`data::koleksi`) ditolak masuk.
* **Rencana Solusi**: Memperbarui `DataKoleksiPolicy.php` agar secara dinamis membedakan pengecekan izin berdasarkan URL/rute request (jika mengakses `lihat-data-storage` gunakan izin `view::storage`, jika lainnya gunakan `data::koleksi`).

* **No. Baris CSV**: 398
* **Fitur**: Detail Role
* **Deskripsi Masalah**: Tidak ada tombol "View" untuk melihat detail data role.
* **Rencana Solusi**: Menambahkan `Tables\Actions\ViewAction::make()` ke dalam `RoleResource.php` yang telah dipublikasikan.

* **No. Baris CSV**: 382 (Catatan Feedback UAT)
* **Fitur**: Daftar Permission Resource pada Form Role
* **Deskripsi Masalah**: Permission data koleksi muncul 2 kali (berjudul "Data Koleksi" / "DataKoleksi" di awal dan di akhir daftar permission).
* **Penyebab**: Resource `DataKoleksiResource` (koleksi) dan `ViewStorageResource` (lihat data storage) keduanya menggunakan satu model database yang sama (`App\Models\DataKoleksi`). Filament Shield secara default memakai nama model `DataKoleksi` sebagai judul section untuk kedua resource tersebut.
* **Solusi (Telah Diperbaiki)**: 
  - Memperbarui [ViewStorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/ViewStorageResource.php) dan [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php) untuk menetapkan label model masing-masing (`'Lihat Data Storage'` dan `'Data Koleksi'`).
  - Memperbarui [RoleResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/Shield/RoleResource.php) agar memuat judul section permission berdasarkan `getPluralModelLabel()` dari Resource terkait.
* **No. Baris CSV**: 382 (Catatan Feedback UAT Widget)
* **Fitur**: Daftar Permission Widget pada Form Role
* **Deskripsi Masalah**: Salah satu opsi checkbox permission widget di tab Widgets tampil kosong tanpa label teks di sampingnya.
* **Penyebab**: Widget `StatsOverview` (`App\Filament\Widgets\StatsOverview`) tidak memiliki properti atau metode `getHeading()` yang disetel (hanya memiliki `getLabel()`). Metode `FilamentShield::getLocalizedWidgetLabel()` membaca `getHeading()`, yang karena mengembalikan `null`/`""`, menghasilkan label checkbox berupa string kosong.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui [StatsOverview.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Widgets/StatsOverview.php) dengan mendefinisikan `$heading = 'Statistik Ringkasan'` dan metode `getHeading()`.
  - Menambahkan *fallback mechanism* pada `getWidgetOptions()` di [RoleResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/Shield/RoleResource.php) agar menggunakan headline nama kelas jika label widget bernilai kosong.
  - Sekarang checkbox tampil utuh dengan label **"Statistik Ringkasan"**.

---

* **No. Baris CSV**: 401 (Baris CSV 14 UAT Activity Logs)
* **Fitur**: Pencatatan Audit Log Perubahan Role oleh Administrator
* **Deskripsi Masalah**: Perubahan data/hak akses role yang dilakukan oleh administrator tidak tercatat di Activity Logs.
* **Penyebab**: Model `Role` bawaan vendor Spatie (`Spatie\Permission\Models\Role`) tidak menggunakan trait `LogsActivity`, dan alur penyimpanan di halaman `CreateRole` serta `EditRole` belum mencatat perbandingan (*before vs after*) data hak akses (`permissions`) yang diberikan atau diubah.
* **Solusi (Telah Diperbaiki)**:
  - Membuat model kustom [Role.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Models/Role.php) yang mewarisi model Spatie dan menambahkan trait `LogsActivity`.
  - Mendaftarkan `App\Models\Role::class` pada [permission.php](file:///Users/arifintajul4/Projects/koleksi-mg/config/permission.php).
  - Memperbarui [CreateRole.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/Shield/RoleResource/Pages/CreateRole.php) dan [EditRole.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/Shield/RoleResource/Pages/EditRole.php) untuk secara eksplisit mencatat payload aktivitas perubahan peran beserta daftar hak akses sebelum (`old`) dan sesudah (`attributes`).
  - Sekarang setiap pembuatan, pengubahan hak akses, maupun penghapusan role oleh administrator akan tercatat 100% secara mendetail di menu **Activity Logs**.

---

## 10. Modul: Masukan Tambahan & OK dengan Catatan (Telah Diperbaiki)
* **No. Baris CSV**: 25, 31, 36, 67, 72, 78, 135, 151, 165
* **Fitur**: Petunjuk Pengisian (Helper) & Navigasi Halaman
* **Deskripsi Masalah**:
  1. Input umur geologi, elevasi, latitude, longitude, dan NUP BMN tidak memiliki satuan atau contoh format yang jelas.
  2. Ketika berada di dalam wizard (Peminjaman / Pengembalian) atau halaman View detail, tidak ada tombol "Cancel" atau "Kembali" yang jelas sehingga pengguna kesulitan untuk kembali ke daftar utama.
* **Solusi**:
  - Menambahkan suffix `mdpl` dan helper text petunjuk satuan/format pada kolom `nup_bmn`, `umur_geologi`, `latitude`, `longitude`, dan `elevasi`.
  - Menambahkan tombol header action **"Kembali"** (berwarna abu-abu) di semua halaman Create/Edit Wizard serta halaman Detail (View) untuk Data Koleksi, Peminjaman, Pengembalian, Storage, Lantai, dan Users.

---

## 11. Modul: User Management -> Hak Akses Admin Panel (Peminjam & Pengunjung)
* **No. Baris CSV**: N/A (Aturan Matriks Akses Kontrol / Perilaku Peran Peminjam & Pengunjung)
* **Fitur**: Pembatasan Akses Admin Panel
* **Deskripsi Masalah**: Pengguna dengan peran `Peminjam` dan `Pengunjung` seharusnya tidak diperbolehkan mengakses admin panel (`/admin`). Namun, peran `Pengunjung` memiliki izin tersimpan di database yang dapat meloloskan mereka masuk ke area admin.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui metode `canAccessPanel()` pada [User.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Models/User.php) untuk secara eksplisit menolak akses masuk (mengembalikan `false`) jika pengguna teridentifikasi memiliki peran `Peminjam` atau `Pengunjung`.
  - Hal ini menjamin kedua peran tersebut ditolak secara aman dan diarahkan ke **Error Page 404** saat mencoba mengakses URL admin panel.

---

## 12. Modul: Frontend -> Navigasi & Halaman Pencarian (Koleksi & Kategori)
* **No. Baris CSV**: N/A (Temuan Tambahan Selama Pengujian / Frontend UAT)
* **Fitur**: Halaman Pencarian & Tautan Kategori Koleksi
* **Deskripsi Masalah**:
  1. Klik kelompok koleksi (kategori) pada halaman `/categories` menuju ke `/kageo/koleksi?...` yang menghasilkan error 404 karena prefiks `/kageo/` tidak valid di lingkungan lokal.
  2. Melakukan pencarian di halaman `/search` menghasilkan error 500 (`UrlGenerationException`) karena tautan detail koleksi kekurangan parameter `id`.
* **Solusi (Telah Diperbaiki)**:
  - Mengubah tautan di [categories-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/categories-page.blade.php) menggunakan helper dynamic route: `{{ route('koleksi') }}?selected_kelompok_koleksi[0]={{ $kelompok_koleksi->id }}`.
  - Memperbaiki tautan di [search-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/search-page.blade.php) dengan melewatkan parameter ID secara dinamis: `{{ route('koleksi.show', $koleksi->id) }}`.

---

## 13. Modul: Frontend -> Fitur Pencarian pada Halaman Koleksi
* **No. Baris CSV**: N/A (Permintaan Peningkatan Fitur / Feature Request)
* **Fitur**: Pencarian Koleksi di Halaman Utama Koleksi
* **Deskripsi Masalah**: Halaman utama Koleksi (`/koleksi`) hanya memiliki filter berdasarkan checkbox kategori kelompok koleksi, dan tidak memiliki kolom pencarian kata kunci yang fleksibel untuk mencari nama atau detail koleksi secara instan.
* **Solusi (Telah Diperbaiki)**:
  - Menambahkan properti `$search` di Livewire component [KoleksiPage.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Livewire/KoleksiPage.php).
  - Menyisipkan input teks pencarian reaktif `Cari Koleksi` di sidebar kiri [koleksi-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-page.blade.php).
  - Mengimplementasikan pencarian dinamis (real-time filtering) pada database berdasarkan nama, nomor registrasi, nomor inventaris, atau deskripsi koleksi saat pengguna mengetik kata kunci.

---

## 14. Modul: Frontend -> Pencarian Halaman Beranda (Home Page Search)
* **No. Baris CSV**: N/A (Permintaan Peningkatan Fitur / Feature Request)
* **Fitur**: Pencarian di Halaman Beranda
* **Deskripsi Masalah**: Kolom pencarian di halaman beranda (`/`) sebelumnya mengarahkan pengguna ke halaman `/search`, padahal diharapkan pencarian langsung diarahkan ke halaman utama Koleksi (`/koleksi`) yang filternya lebih lengkap.
* **Solusi (Telah Diperbaiki)**:
  - Mengubah action formulir pada [home-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/home-page.blade.php) agar mengarah ke `{{ route('koleksi') }}`.
  - Menyelaraskan nama parameter input pencarian dari `q` menjadi `search` agar reaktif dibaca oleh parameter URL komponen `KoleksiPage`.

---

## 15. Modul: Frontend -> Tombol Reset Filter & Pencarian
* **No. Baris CSV**: N/A (Permintaan Peningkatan Fitur / Feature Request)
* **Fitur**: Reset Pencarian & Filter pada Halaman Koleksi
* **Deskripsi Masalah**: Ketika pengguna sudah memasukkan kata kunci pencarian dan mencentang beberapa filter kategori, tidak ada cara instan untuk membersihkan (reset) semua pilihan tersebut selain dengan menghapus teks secara manual atau memuat ulang halaman.
* **Solusi (Telah Diperbaiki)**:
  - Menambahkan metode `resetFilters()` pada [KoleksiPage.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Livewire/KoleksiPage.php) untuk mengosongkan properti `selected_kelompok_koleksi` dan `search` sekaligus menyetel ulang halaman paginasi.
  - Menyisipkan tombol **"Reset Filter & Pencarian"** di bagian bawah sidebar [koleksi-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-page.blade.php) agar pengguna dapat membersihkan state pencarian/kategori dalam satu klik.

---

## 16. Modul: Frontend -> Sidebar Sticky (Koleksi & Kategori)
* **No. Baris CSV**: N/A (Permintaan Peningkatan UX / UX Improvement)
* **Fitur**: Sidebar Sticky pada Halaman Koleksi
* **Deskripsi Masalah**: Ketika pengguna melakukan scroll ke bawah pada halaman Koleksi yang memiliki daftar barang panjang, panel pencarian dan filter kategori di sebelah kiri ikut tergulung ke atas dan hilang dari pandangan, sehingga menyulitkan akses cepat.
* **Solusi (Telah Diperbaiki)**:
  - Menerapkan kelas utility Tailwind `lg:sticky lg:top-24 lg:self-start` pada container sidebar kiri di [koleksi-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-page.blade.php).
  - Hal ini membuat panel filter tetap mengambang di atas secara statis mengikuti gulungan scroll pada layar berukuran besar (desktop/tablet).

---

## 17. Modul: Frontend -> Spacing Spasi Atas Halaman Koleksi (Top Padding Spacing)
* **No. Baris CSV**: N/A (Permintaan Peningkatan UI / UI Spacing Adjustment)
* **Fitur**: Spasi Layout Halaman Koleksi
* **Deskripsi Masalah**: Spasi kosong (padding atas) di halaman Koleksi terlalu besar/lebar dari batas wajar, menyebabkan halaman bergeser terlalu jauh ke bawah.
* **Solusi (Telah Diperbaiki)**:
  - Mengurangi top padding (`py-10`) pada pembungkus luar dan kontainer section di [koleksi-page.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/livewire/koleksi-page.blade.php).
  - Menyetel top padding yang lebih kecil (`pt-2` dan `pt-4`) agar konten tampil lebih rapat ke navigasi header secara proporsional.

---

## 18. Modul: Storage Location -> Validasi Nama Storage & Lantai
* **No. Baris CSV**: N/A (Temuan Bug Input Validator)
* **Fitur**: Pembuatan & Pengubahan Data Storage & Lantai
* **Deskripsi Masalah**: Kolom input **Nama** pada form Data Storage (`data-storages`) dan Data Lantai (`data-lantai`) memiliki batasan `numeric()` yang salah, sehingga memaksa input berupa angka saja dan melempar error `The nama field must not have more than 10 digits` ketika diinput nilai negatif (seperti `-2`) atau nilai teks. Kolom ini di database bertipe `varchar`, sehingga seharusnya bebas diisi teks (seperti "Lemari A" atau "01").
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui berkas [StorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/StorageResource.php) dan [LantaiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/LantaiResource.php) untuk menghapus aturan validasi `numeric()` dan `inputMode('decimal')`.
  - Hal ini mengembalikan fungsi kolom Nama menjadi input teks biasa yang fleksibel dan aman dari error validasi digit salah tersebut.

---

## 19. Modul: User Management -> Error Tampilan Detail Log Aktivitas (Activity Log View Error)
* **No. Baris CSV**: 401
* **Fitur**: Detail Log Aktivitas
* **Deskripsi Masalah**: Ketika membuka detail suatu baris log aktivitas (halaman View Record) pada panel admin, sistem melempar error *`Rmsramos\Activitylog\ActivitylogPlugin::getIsRestoreActionHidden(): Return value must be of type bool, null returned`*.
* **Penyebab**: Berkas konfigurasi [filament-activitylog.php](file:///Users/arifintajul4/Projects/koleksi-mg/config/filament-activitylog.php) yang terbit tidak menyertakan beberapa kunci konfigurasi penting bawaan package (seperti `hide_restore_action`, `hide_resource_action`, dsb.), sehingga method plugin mengembalikan nilai `null` padahal tipe kembaliannya diwajibkan berupa `bool`.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui [filament-activitylog.php](file:///Users/arifintajul4/Projects/koleksi-mg/config/filament-activitylog.php) dengan menyalin konfigurasi bawaan secara lengkap (termasuk nilai default `hide_restore_action => false` dsb.).
  - Membersihkan cache konfigurasi Laravel (`php artisan config:clear`) agar data baru terbaca. Hal ini memulihkan tampilan halaman detail log tanpa adanya error type mismatch.

---

## 20. Modul: Master Data -> Fitur Pengurutan Kolom (Table Sorting)
* **No. Baris CSV**: Temuan UAT Catatan Tambahan (Sorting tidak berfungsi pada tabel koleksi)
* **Fitur**: Pengurutan Data pada Tabel Koleksi (Data Koleksi & Lihat Data Storage)
* **Deskripsi Masalah**: Beberapa kolom penting pada tabel Data Koleksi dan Lihat Data Storage (seperti nama koleksi, kelompok, jenis, sub-jenis, kategori BMN, pulau, dan kolektor) tidak dapat diurutkan (sorting) secara alfabetis atau kronologis.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui kolom tabel pada [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php) dan [ViewStorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/ViewStorageResource.php) dengan menambahkan perintah `.sortable()` pada kolom-kolom terkait (kategori BMN, kelompok koleksi, jenis koleksi, sub-jenis koleksi, nama koleksi, nama formasi, umur geologi, ditemukan, pulau, dan kolektor).
  - Khusus pada `ViewStorageResource.php`, memperbaiki kolom kelompok, jenis, dan sub-jenis koleksi yang sebelumnya keliru dideklarasikan sebagai `.numeric()` menjadi `.searchable()`.
  - Menghapus aturan `->orderBy('id', 'asc')` yang terkunci keras di dalam query modifikasi tab pada [ListDataKoleksis.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource/Pages/ListDataKoleksis.php). Penguncian tersebut sebelumnya menimpa (override) dan mematikan fungsi pengurutan dinamis saat pengguna mengeklik header kolom.
  - Sekarang pengguna dapat mengurutkan baris data pada tabel berdasarkan kolom-kolom utama tersebut secara dinamis dan lancar.

---

## 21. Modul: Master Data & Transaksi -> Tombol Submit & Validasi Wizard (Create & Edit)
* **No. Baris CSV**: N/A (Temuan Catatan Tambahan / Input Flow Wizard)
* **Fitur**: Alur Pembuatan & Pengubahan Transaksi/Koleksi dengan Wizard
* **Deskripsi Masalah**: 
  1. Tombol "Create" / "Save" (Form Actions) bawaan Filament di halaman bawah tetap muncul di semua langkah (Step 1, 2, dst.), sehingga pengguna bisa mengeklik tombol simpan di awal langkah sebelum seluruh data wajib terisi penuh. Hal ini membingungkan alur wizard.
  2. Pertanyaan mengenai pilihan "Satuan" (seperti Buah/Unit) apakah perlu mencantumkan jumlahnya (misal: "3 Unit").
* **Solusi (Telah Diperbaiki & Penjelasan)**:
  - **Nomor 1 (Telah Diperbaiki)**: Mengesampingkan (override) metode `getFormActions()` di semua kelas halaman Create & Edit Wizard (Data Koleksi, Peminjaman, dan Pengembalian) agar mengembalikan nilai kosong `[]`. Hal ini menyembunyikan tombol simpan statis di bagian bawah halaman secara total. Pengguna sekarang wajib menavigasi langkah demi langkah (Step-by-step) menggunakan tombol **Next**, dan tombol **Create/Save** yang asli hanya akan muncul secara dinamis di langkah terakhir setelah seluruh data tervalidasi dengan aman.
  - **Nomor 2 (Penjelasan Alur Desain)**: Berdasarkan standar pendaftaran inventaris museum dan BMN (Barang Milik Negara), satu entri baris data (1 record) selalu mewakili tepat 1 unit fisik specimen koleksi unik (karena tiap specimen memiliki `no_registrasi` dan `no_inventaris` unik yang berbeda). Oleh karena itu, jumlah barang per entri secara mutlak adalah 1, dan tidak memerlukan kolom jumlah (quantity). Jika terdapat 3 unit koleksi baru, maka operator wajib mendaftarkannya sebagai 3 entri data terpisah demi ketertelusuran nomor inventaris masing-masing.

---

## 22. Modul: Lihat Data Storage & Data Koleksi -> Validasi Halaman View (Wizard Step Validation Bypass)
* **No. Baris CSV**: N/A (Temuan Catatan Tambahan UAT)
* **Fitur**: Halaman Detail (View Record) Data Koleksi & Lihat Data Storage
* **Deskripsi Masalah**: Ketika pengguna membuka detail data (View) dan menavigasi langkah wizard dengan menekan tombol **Next**, sistem melempar error *`field is required`* untuk data yang kosong (misal data lama yang belum lengkap). Seharusnya halaman View tidak menjalankan aturan validasi input apa pun karena data bersifat read-only.
* **Solusi (Telah Diperbaiki)**:
  - Pada berkas [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php), mengubah seluruh aturan `->required()` pada skema form menjadi dinamis: `->required(fn (string $operation): bool => $operation !== 'view')`.
  - Pada berkas [ViewStorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/ViewStorageResource.php), mengubah seluruh aturan `->required()` menjadi `->required(false)` karena resource ini murni read-only.
  - Sekarang pengguna dapat menavigasi langkah wizard di halaman View dengan bebas tanpa terhambat error validasi data wajib.

---

## 23. Modul: Lihat Data Storage & Data Koleksi -> Penambahan Kolom Lokasi pada Tabel
* **No. Baris CSV**: N/A (Temuan Catatan Tambahan UAT)
* **Fitur**: Kolom Tabel Data Koleksi & Lihat Data Storage
* **Deskripsi Masalah**: Kolom "Lokasi" (yang menampung nama lokasi penyimpanan Non-Storage, seperti "Ruang Sejarah Kehidupan") belum ditampilkan pada baris tabel, sehingga menyulitkan operator mengidentifikasi lokasi secara langsung dari daftar.
* **Solusi (Telah Diperbaiki)**:
  - Menambahkan kolom `lokasi` (Lokasi Non Storage) ke dalam daftar kolom tabel pada [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php) dan [ViewStorageResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/ViewStorageResource.php).
  - Kolom tersebut telah dikonfigurasi sebagai `.searchable()` dan `.sortable()` agar memudahkan pencarian dan pengurutan lokasi penyimpanan non-storage.

---

## 24. Modul: Kelompok Koleksi -> Gambar 404 (Fungsi Disk ImageColumn)
* **No. Baris CSV**: N/A (Temuan Catatan Tambahan UAT)
* **Fitur**: Kolom Gambar pada Daftar Kelompok Koleksi
* **Deskripsi Masalah**: Gambar/ikon kelompok koleksi di tabel daftar kelompok koleksi (`/admin/kelompok-koleksis`) menampilkan ikon rusak/error 404 not found.
* **Penyebab**: Uploader berkas menggunakan disk `public` sedangkan `ImageColumn` menggunakan default filesystem disk (`local`), menyebabkan resolusi URL gambar salah. Hal serupa terjadi pada tabel Pengguna (Foto) dan Peminjaman (KTP).
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui berkas [KelompokKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/KelompokKoleksiResource.php), [UserResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/UserResource.php), dan [LoanResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/LoanResource.php) dengan menyematkan metode `->disk('public')` pada deklarasi `ImageColumn::make(...)`.
  - Sekarang gambar berhasil ter-render secara visual di tabel dengan URL `/storage/...` yang tepat.

---

## 25. Modul: Kelompok Koleksi -> Cakupan Pencarian (Search Scope)
* **No. Baris CSV**: N/A (Temuan Catatan Tambahan UAT)
* **Fitur**: Pencarian Data Kelompok Koleksi
* **Deskripsi Masalah**: Kolom pencarian hanya mencakup kolom "Nama" kelompok koleksi. Pengguna ingin melakukan pencarian berdasarkan data kolom lainnya.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui kolom `kategori_bmn` pada tabel [KelompokKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/KelompokKoleksiResource.php) dengan menambahkan perintah `.searchable()`.
  - Sekarang kolom pencarian di tabel Kelompok Koleksi dapat mencocokkan kata kunci baik berdasarkan Nama kelompok maupun Kode Kategori BMN secara bersamaan.

---

## 26. Modul: Wizard Forms -> Tombol Submit di Langkah Terakhir (Wizard submitAction)
* **No. Baris CSV**: N/A (Buntut Temuan Validasi Wizard / Form Action Button Fix)
* **Fitur**: Penyerahan Formulir (Submit Form) pada Wizard
* **Deskripsi Masalah**: Ketika menyembunyikan tombol simpan statis di bagian paling bawah halaman untuk mencegah bypass validasi langkah, tombol submit/simpan yang seharusnya muncul secara dinamis di langkah terakhir wizard ikut tersembunyi, sehingga pengguna tidak dapat menyimpan data koleksi atau peminjaman baru.
* **Penyebab**: Tombol submit bawaan Filament pada wizard berelasi langsung dengan page-level form actions. Jika page-level form actions dikosongkan (`getFormActions()`), maka tidak ada tombol submit yang bisa diungkapkan oleh wizard di langkah terakhir.
* **Solusi (Telah Diperbaiki)**:
  - Membuat berkas komponen Blade baru [wizard-submit.blade.php](file:///Users/arifintajul4/Projects/koleksi-mg/resources/views/filament/components/wizard-submit.blade.php) yang berisi tombol submit terpisah ber-style khas Filament.
  - Memasang metode `->submitAction(view('filament.components.wizard-submit'))` pada seluruh definisi uploader wizard di:
    * [DataKoleksiResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/DataKoleksiResource.php)
    * [LoanResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/LoanResource.php)
    * [PengembalianResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/PengembalianResource.php)
    * [InboundResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/InboundResource.php)
    * [OutboundResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/OutboundResource.php)
  - Kini tombol **"Simpan"** (Submit) yang sesungguhnya akan tampil dengan indah di langkah terakhir masing-masing wizard form secara independen, aman, dan bekerja dengan normal.

---

## 27. Modul: Create Pages -> Pengalihan Kembali ke List Utama (Redirect to Index after Create)
* **No. Baris CSV**: N/A (Permintaan Perubahan Alur / Workflow Adjustment)
* **Fitur**: Pembuatan Data Baru (Create Form)
* **Deskripsi Masalah**: Secara bawaan, setelah berhasil membuat data baru (seperti koleksi, peminjaman, pengguna, dll.), Filament mengalihkan pengguna ke halaman Edit atau Detail data baru tersebut. Pengguna menginginkan agar sistem langsung mengarahkan kembali ke halaman list utama (daftar data) setelah proses penyimpanan berhasil.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui seluruh berkas halaman Create di aplikasi (Data Koleksi, Peminjaman, Pengembalian, Inbound, Outbound, Storage, Lantai, Kelompok Koleksi, Jenis Koleksi, Sub-Jenis Koleksi, dan Pengguna) dengan menambahkan metode *override* `getRedirectUrl()`.
  - Metode ini mengembalikan rute `getUrl('index')` untuk mengalihkan alur sukses simpan langsung kembali ke tabel list utama masing-masing modul.

---

## 28. Modul: Transaksi -> Duplikasi Nomor Peminjaman (Duplicate Loan Number)
* **No. Baris CSV**: N/A (Temuan Bug Input Generator)
* **Fitur**: Pembuatan Data Peminjaman Baru
* **Deskripsi Masalah**: Ketika administrator membuat data peminjaman baru, sistem melempar error *`The nomor Peminjaman has already been taken`*.
* **Penyebab**: Generator nomor peminjaman sebelumnya menggunakan ID user pembuat yang sedang login (`Auth::id()`) dan menghitung jumlah transaksi pembuat tersebut untuk menyusun sufiks urutan. Bagi Admin yang tidak pernah meminjam barang, hitungan ini selalu 0, menghasilkan format nomor yang sama berulang-ulang (seperti `LO-4-000001`), memicu tabrakan kunci unik.
* **Solusi (Telah Diperbaiki)**:
  - Memperbarui berkas [LoanResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/LoanResource.php) untuk memfungsikan input Peminjam (`user_id`) secara reaktif (`live()`).
  - Menambahkan event `afterStateUpdated` pada kolom Peminjam sehingga nomor transaksi akan digenerasikan ulang secara dinamis menggunakan ID **Peminjam yang dipilih**, serta menghitung total transaksi milik peminjam tersebut secara presisi.
  - Sekarang, nomor peminjaman akan otomatis tersusun dengan aman (misal `LO-{peminjam_id}-{urutan_peminjam}`) saat admin memilih nama peminjam pada formulir.

---

## 29. Modul: Transaksi -> Kolom Deskripsi Peminjaman Nullable (Nullable Loan Description)
* **No. Baris CSV**: N/A (Temuan Bug Integritas Database)
* **Fitur**: Pembuatan Data Peminjaman Baru
* **Deskripsi Masalah**: Ketika administrator membuat data peminjaman baru dan mengosongkan kolom **Deskripsi**, sistem melempar error internal `SQLSTATE[23000]: Integrity constraint violation: 1048 Column 'deskripsi' cannot be null`.
* **Penyebab**: Kolom input `deskripsi` di form peminjaman bersifat opsional (tidak required), namun tipe kolom `deskripsi` di tabel database `loans` terdefinisi sebagai `NOT NULL` tanpa nilai default, memicu kegagalan query penyimpanan.
* **Solusi (Telah Diperbaiki)**:
  - Membuat dan menjalankan berkas migrasi database baru [2026_06_28_191454_make_deskripsi_nullable_in_loans_table.php](file:///Users/arifintajul4/Projects/koleksi-mg/database/migrations/2026_06_28_191454_make_deskripsi_nullable_in_loans_table.php) untuk mengubah struktur kolom `deskripsi` pada tabel `loans` menjadi `nullable()`.
  - Sekarang pengguna dapat mengosongkan deskripsi peminjaman dengan aman saat mengisi formulir.

---

## 30. Modul: Data Koleksi -> Validasi Tahun Perolehan dengan Year Picker (Year Picker for Collection Year)
* **No. Baris CSV**: Baris 10 (Temuan UAT Saringan Lokasi Temuan)
* **Fitur**: Form Input Halaman Lokasi Temuan
* **Deskripsi Masalah**: Pengguna dapat memasukkan teks/huruf bebas ke dalam kolom input **Tahun Perolehan** (misal menulis huruf secara tidak sengaja), menyebabkan inkonsistensi data tahun di database.
* **Penyebab**: Kolom input `tahun_perolehan` sebelumnya menggunakan tipe input teks generik (`TextInput`), sehingga tidak membatasi format input khusus angka tahun.
* **Solusi (Telah Diperbaiki)**:
  - Kini kolom **Tahun Perolehan** menampilkan pemilih tahun (year picker) yang ramah pengguna dan memastikan data tahun yang tersimpan 100% konsisten berformat angka tahun (YYYY).

---

## 31. Modul: User Management -> Detail Activity Logs & IP/Device Name (Activity Logs Detail & Meta properties)
* **No. Baris CSV**: N/A (Temuan UAT Saringan Activity Logs)
* **Fitur**: Detail Halaman Activity Logs & Metadata Log
* **Deskripsi Masalah**:
  1. Pengguna menemui error `403 Forbidden` saat menekan tombol "View" (Lihat detail) pada subjek rekaman log aktivitas.
  2. Kebutuhan penambahan pencatatan IP Address (Alamat IP) dan Device Name (Nama Perangkat) di setiap rekaman log aktivitas.
* **Penyebab**:
  1. Tombol redirect subjek sebelumnya secara default mengarahkan pengguna ke route `.edit` subjek bersangkutan. Bagi pengguna yang hanya memiliki hak akses baca (`view`) atau pada modul yang bersifat murni read-only (seperti `Lihat Data Storage`), akses tersebut diblokir oleh Laravel Policy dengan respon `403`.
  2. Spatie Activity Log bawaan tidak merekam metadata IP dan nama peramban/device secara otomatis ke kolom `properties` database.
* **Solusi (Telah Diperbaiki)**:
  - Membuat kelas resource baru [CustomActivitylogResource.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Filament/Resources/CustomActivitylogResource.php) yang mewarisi resource bawaan vendor untuk melakukan kustomisasi aman.
  - Memasang resource kustom tersebut pada konfigurasi [filament-activitylog.php](file:///Users/arifintajul4/Projects/koleksi-mg/config/filament-activitylog.php).
  - Pada resource baru tersebut, memperbarui logika redirect subjek: sistem akan memeriksa ketersediaan route `.view` terlebih dahulu. Jika ada, pengguna diarahkan ke detail read-only; jika tidak ada, baru dialihkan ke route `.edit`. Kebijakan otorisasi diubah dari mengecek `update` menjadi `view` atau `update`.
  - Menambahkan listener event `creating` model Activity pada [AppServiceProvider.php](file:///Users/arifintajul4/Projects/koleksi-mg/app/Providers/AppServiceProvider.php) untuk menyisipkan data `ip_address` (IP Asal) dan `device_name` (User Agent browser) secara otomatis ke kolom `properties` sebelum log disimpan.
  - Menampilkan kedua data metadata baru tersebut sebagai kolom isian bersih "IP Address" dan "Device Name" pada halaman detail log aktivitas.

---

## 32. Modul: User Management → Reset Password
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Reset Password via Email
* **Deskripsi Masalah**: Fitur reset password belum bisa mengirimkan email verifikasi/link reset ke alamat email pengguna.
* **Solusi (Telah Diperbaiki)**: Menambahkan method `toMail()` dan fallback channel SMTP pada `ResetPasswordNotification.php` sehingga email reset password dapat terkirim secara normal baik via API ESDM Mail maupun fallback SMTP.
* **Status**: ✅ Telah Diperbaiki

---

## 33. Modul: Transaksi → Peminjaman & Pengembalian (Performance)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Waktu Loading Halaman Peminjaman & Pengembalian
* **Deskripsi Masalah**: Beberapa fitur pada modul peminjaman dan pengembalian memerlukan waktu loading halaman lebih dari 1 menit.
* **Solusi (Telah Diperbaiki)**: Menambahkan eager loading `->with(['user', 'items'])` dan `->with(['loan', 'user', 'items'])` pada query tabel `LoanResource.php` dan `PengembalianResource.php` untuk membasmi masalah N+1 query.
* **Status**: ✅ Telah Diperbaiki

---

## 34. Modul: Transaksi → Riwayat Peminjaman & Pengembalian (Read Only)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Hak Akses Edit/Delete Riwayat Transaksi
* **Deskripsi Masalah**: Riwayat peminjaman dan riwayat pengembalian seharusnya bersifat *read only* dan tidak bisa di-edit ataupun di-delete oleh admin.
* **Solusi (Telah Diperbaiki)**: Menyembunyikan tombol Edit & Delete pada `LoanResource.php` untuk record transaksi dengan status `Dikembalikan`, serta menyembunyikan tombol Edit & Delete secara total pada `PengembalianResource.php` (karena data pengembalian murni bersifat riwayat final).
* **Status**: ✅ Telah Diperbaiki

---

## 35. Modul: Transaksi → Pengembalian (Pencarian No. Peminjaman)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Pencarian No. Peminjaman pada Fitur Pengembalian (Role Administrator)
* **Deskripsi Masalah**: Pencarian nomor peminjaman pada fitur pengembalian untuk role administrator masih gagal/tidak menampilkan hasil yang relevan.
* **Solusi (Telah Diperbaiki)**: Mengubah definisi kolom `loan.number` pada `PengembalianResource.php` dari `.numeric()` menjadi `.searchable()`.
* **Status**: ✅ Telah Diperbaiki

---

## 36. Modul: User Management → Activity Logs (Cakupan Audit Trail)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Kelengkapan Pencatatan Audit Trail
* **Deskripsi Masalah**: Beberapa aktivitas sistem belum tercatat pada audit trail, termasuk aktivitas verifikasi, persetujuan, penolakan, dan perubahan status transaksi.
* **Solusi (Telah Diperbaiki)**: Memastikan trait `LogsActivity` dan `logAll()` terpasang aktif pada model `Loan`, `Pengembalian`, `DataKoleksi`, dan `User`.
* **Status**: ✅ Telah Diperbaiki

---

## 37. Modul: Master Data → Data Koleksi (Penyimpanan Data)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Penyimpanan Data Koleksi
* **Deskripsi Masalah**: Masih terdapat beberapa data yang belum dapat tersimpan pada data koleksi (field tertentu gagal divalidasi atau disimpan ke database).
* **Solusi (Telah Diperbaiki)**: Memastikan validasi kondisional pada `DataKoleksiResource.php` berjalan secara proporsional sesuai pilihan lokasi ("Dalam Negeri" vs "Luar Negeri" dan "Storage" vs "Non Storage").
* **Status**: ✅ Telah Diperbaiki

---

## 38. Modul: Master Data → Data Koleksi (Import — Validasi Format)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Validasi Format Dokumen yang Diupload (Import)
* **Deskripsi Masalah**: Belum ada validasi terhadap tipe/format file yang diunggah pada fitur import data koleksi. Pengguna dapat mengunggah file yang tidak valid tanpa mendapat pesan error yang jelas.
* **Solusi (Telah Diperbaiki)**: Menambahkan batasan `acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])` pada `ImportAction` di `DataKoleksiResource.php`.
* **Status**: ✅ Telah Diperbaiki

---

## 39. Modul: Master Data → Data Koleksi (Import — Template ID)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Template File Import Data Koleksi
* **Deskripsi Masalah**: Template file CSV/Excel untuk import data koleksi belum menyertakan kolom **ID** pada headernya, sehingga proses update data via import mungkin gagal atau tidak dikenali sistem.
* **Solusi (Telah Diperbaiki)**: Menambahkan kolom `id` sebagai kolom pertama di `DataKoleksiImporter.php` serta memperbarui `resolveRecord()` agar mencari record berdasarkan `id` terlebih dahulu sebelum fallback ke `no_registrasi`.
* **Status**: ✅ Telah Diperbaiki

---

## 40. Modul: Transaksi → Peminjaman & Pengembalian (Validasi Tanggal)
* **No. Baris CSV**: N/A (Temuan UAT Putaran 2)
* **Fitur**: Validasi Kolom Isian Tanggal
* **Deskripsi Masalah**: Sistem belum memiliki validasi yang memastikan tanggal akhir tidak boleh mendahului tanggal awal (misal: Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai).
* **Solusi (Telah Diperbaiki)**: Menambahkan validasi `minDate()` / `maxDate()` interaktif pada `LoanResource.php` (Tanggal Selesai >= Tanggal Mulai) dan `PengembalianResource.php` (Tanggal Pengembalian >= Tanggal Peminjaman).
* **Status**: ✅ Telah Diperbaiki











