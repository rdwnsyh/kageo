# Daftar Akun dan Panduan Pengujian Hak Akses (Roles & Permissions)

Berikut adalah daftar akun uji lokal yang telah didaftarkan di database (seeder `UserSeeder.php` / `TestingUserSeeder.php`), beserta panduan verifikasi menu sidebar, batasan hak akses, dan alur kerja (*multi-role workflow*) untuk masing-masing peran.

* **Password untuk Semua Akun**: `password`

---

## 1. Tabel Akun Uji

| No | Nama | Email | Peran (Roles) | Jenis User | Scope / Catatan |
|---|---|---|---|---|---|
| 1 | **Admin** | `admin@admin.com` | Administrator, Admin Koleksi, Data Entry | Internal (NIP: `1234567890`) | Akses Administrator penuh (Multi-role legacy) |
| 2 | **Desrina Putri Mustikasari, M.MSI.** | `desrina.putri@esdm.go.id` | Administrator | Internal (NIP: `198701012015032001`) | Full Admin Access |
| 3 | **Administrator** | `admin@kageo.id` | Administrator | Eksternal | Full Admin Access |
| 4 | **Admin Koleksi** | `adminkoleksi@kageo.id` | Admin Koleksi | Internal (NIP: `9876543210`) | Master Data Koleksi & Storage Location |
| 5 | **Data Entry** | `dataentry@kageo.id` | Data Entry | Internal (NIP: `1122334455`) | Legacy Data Entry |
| 6 | **budi** | `budi1@mail` | Data Entry | Eksternal | Legacy Data Entry |
| 7 | **Peminjam** | `peminjam@kageo.id` | Peminjam | Eksternal | Transaksi Peminjaman Frontend |
| 8 | **Auditor** | `auditor@kageo.id` | Auditor | Internal (NIP: `5566778899`) | Read-only Activity Log |
| 9 | **Pengunjung** | `pengunjung@kageo.id` | Pengunjung | Eksternal | Katalog Publik (Frontend) |
| 10 | **Tri Haryanto, S.T.** | `tri.haryanto@esdm.go.id` | Pengunjung | Internal (NIP: `197505052003121001`) | Katalog Publik (Frontend) |
| 11 | **Petugas Data Entry** | `dataentry2@kageo.id` | Petugas Data Entry | Internal (NIP: `2233445566`) | Workflow Stage 1: Input Draft & Import CSV |
| 12 | **Kurator Utama** | `kurator@kageo.id` | Kurator | Internal (NIP: `3344556677`) | Workflow Stage 2: Scope Semua Kelompok Koleksi |
| 13 | **Verif Batuan & Mineral** | `verif.batuan@kageo.id` | Verifikator | Internal (NIP: `4455667788`) | Workflow Stage 3: Scope Kelompok Batuan & Mineral |
| 14 | **Verif Manfaat & Bencana Geologi** | `verif.manfaat@kageo.id` | Verifikator | Internal (NIP: `4455667789`) | Workflow Stage 3: Scope Kelompok Manfaat & Bencana |
| 15 | **Verif Vertebrata** | `verif.vertebrata@kageo.id` | Verifikator | Internal (NIP: `4455667790`) | Workflow Stage 3: Scope Fosil Vertebrata |
| 16 | **Verif Invertebrata & Mikrofosil** | `verif.invert@kageo.id` | Verifikator | Internal (NIP: `4455667791`) | Workflow Stage 3: Scope Fosil Invertebrata & Mikrofosil |
| 17 | **Verif Paleobotani** | `verif.paleo@kageo.id` | Verifikator | Internal (NIP: `4455667792`) | Workflow Stage 3: Scope Fosil Paleobotani |
| 18 | **Registrar** | `registrar@kageo.id` | Registrar | Internal (NIP: `5566778800`) | Workflow Stage 4: Pengesahan & No. Registrasi/Inventaris |
| 19 | **Admin BMN** | `adminbmn@kageo.id` | Admin BMN | Internal (NIP: `6677889900`) | Penetapan NUP BMN (Inline Edit) |
| 20 | **Manajemen Testing** | `manajemen@kageo.id` | Manajemen | Internal (NIP: `9999999908`) | Monitoring: Laporan Input Koleksi (read-only) |

---

## 2. Panduan Uji Tampilan Sidebar Admin Panel (`/admin`) & Hak Akses

### A. Peran: **Administrator** / **Super Admin** (`admin@admin.com` / `admin@kageo.id` / `desrina.putri@esdm.go.id`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage*
  * **Jenis Koleksi Geologi**: *Kelompok Koleksi*, *Jenis Koleksi*, *Sub Jenis Koleksi*
  * **Transaksi**: *Data Peminjaman*, *Data Pengembalian*
  * **Storage Location**: *Data Storage*, *Data Lantai*
  * **Penetapan NUP BMN**: *Penetapan NUP BMN*
  * **Laporan**: *Laporan Input Koleksi*
  * **User Management**: *Data Users*, *Roles*, *Activity Log*
* **Fitur & Otorisasi**: Akses penuh (bypass) ke seluruh modul, tombol CRUD, Import CSV, dan aksi workflow di semua tahapan.

### B. Peran: **Admin Koleksi** (`adminkoleksi@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage*
  * **Jenis Koleksi Geologi**: *Kelompok Koleksi*, *Jenis Koleksi*, *Sub Jenis Koleksi*
  * **Transaksi**: *Data Peminjaman*, *Data Pengembalian*
  * **Storage Location**: *Data Storage*, *Data Lantai*
  * **Laporan**: *Laporan Input Koleksi*
* **Menu Tersembunyi**: **User Management** & **Penetapan NUP BMN** disembunyikan seluruhnya.

### C. Peran: **Petugas Data Entry** & **Data Entry** (`dataentry2@kageo.id` / `dataentry@kageo.id` / `budi1@mail`)
* **Ekspektasi Tampilan Menu**:
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage* *(Read-only)*
  * **Storage Location**: *Data Storage*, *Data Lantai* *(Read-only)*
* **Menu Tersembunyi**: **Dashboard**, **Jenis Koleksi Geologi**, **Transaksi**, **Penetapan NUP BMN**, dan **User Management**.
* **Alur Pengujian Workflow**:
  * Hanya dapat melihat data yang dibuat oleh diri sendiri (`created_by`).
  * Memiliki akses ke tombol **Import CSV**.
  * Saat tambah/edit data draft, terdapat pilihan simpan:
    * ⚪ **Draft**: Menyimpan data berstatus draft (dapat diedit kembali).
    * 🔵 **Simpan & Teruskan ke Kurator**: Teruskan data ke Kurator (status berubah ke `kurator` dan data menjadi *read-only* bagi Data Entry).
  * Tombol **Delete** tunggal & *Bulk Action Delete* disembunyikan.

### D. Peran: **Kurator** (`kurator@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Master Data**: *Data Koleksi*
* **Menu Tersembunyi**: Dashboard, Jenis Koleksi Geologi, Transaksi, Storage Location, Penetapan NUP BMN, User Management, serta tombol **Import CSV**.
* **Alur Pengujian Workflow**:
  * Menampilkan data berstatus `kurator` atau `dikembalikan_ke_kurator` sesuai scope kelompok koleksi (default: Semua Kelompok Koleksi).
  * Dapat melengkapi/mengedit data koleksi pada tahap kurasi.
  * Terdapat tombol aksi **Teruskan ke Verifikator** untuk mengirimkan data ke tahapan berikutnya.

### E. Peran: **Verifikator** (`verif.batuan@kageo.id`, `verif.manfaat@kageo.id`, `verif.vertebrata@kageo.id`, `verif.invert@kageo.id`, `verif.paleo@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Master Data**: *Data Koleksi*
* **Menu Tersembunyi**: Menu administratif lainnya & tombol **Import CSV**.
* **Alur Pengujian Workflow**:
  * Menampilkan data berstatus `verifikator` atau `dikembalikan_ke_verifikator` yang terbatas sesuai scope kelompok/jenis koleksi akun:
    * `verif.batuan@kageo.id`: Kelompok Batuan & Mineral
    * `verif.manfaat@kageo.id`: Kelompok Manfaat dan Bencana Geologi
    * `verif.vertebrata@kageo.id`: Jenis Fosil Vertebrata
    * `verif.invert@kageo.id`: Jenis Fosil Invertebrata & Fosil Mikrofosil
    * `verif.paleo@kageo.id`: Jenis Fosil Paleobotani
  * Tombol aksi yang tersedia:
    * 🟢 **Teruskan ke Registrar**: Melanjutkan data yang valid ke Registrar.
    * 🔴 **Kembalikan ke Kurator**: Mengembalikan data jika terdapat kekurangan/koreksi (disertai modal alasan pengembalian).

### F. Peran: **Registrar** (`registrar@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Master Data**: *Data Koleksi*
* **Menu Tersembunyi**: Menu administratif lainnya & tombol **Import CSV**.
* **Alur Pengujian Workflow**:
  * Menampilkan data antrian berstatus `registrar`.
  * Pada halaman detail/view, tersedia tombol aksi:
    * 🟢 **Approve & Terbitkan Nomor**: Menandai data `selesai` serta memicu pembuatan otomatis `no_registrasi` dan `no_inventaris`.
    * 🔴 **Kembalikan ke Verifikator**: Mengembalikan data ke Verifikator (dengan modal alasan pengembalian).

### G. Peran: **Admin BMN** (`adminbmn@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Penetapan NUP BMN**: *Penetapan NUP BMN*
* **Menu Tersembunyi**: Semua menu lain di luar Penetapan NUP BMN.
* **Alur Pengujian**:
  * Menampilkan daftar koleksi yang sudah berstatus `selesai` (setelah di-approve Registrar).
  * Pengisian **NUP BMN** dilakukan secara *inline edit* langsung pada tabel.

### H. Peran: **Manajemen** (`manajemen@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Master Data**: *Data Koleksi* *(read-only)*
  * **Laporan**: *Laporan Input Koleksi*
* **Menu Tersembunyi**: Dashboard, Jenis Koleksi Geologi, Transaksi, Storage Location, Penetapan NUP BMN, User Management, tombol **Import CSV**, serta tombol Tambah/Edit/Hapus pada Data Koleksi.
* **Perilaku Pengalihan**: Saat login ke `/admin`, sistem otomatis mengalihkan pengguna ke `/admin/laporan-koleksi`.
* **Alur Pengujian**:
  * Halaman laporan menampilkan kartu ringkasan, grafik tren input, grafik progres per petugas, grafik progres per kelompok koleksi, serta tabel rincian per petugas dan per kelompok koleksi.
  * Ubah **Tanggal Mulai**/**Tanggal Akhir** atau klik pintasan **Hari Ini / Minggu Ini / Bulan Ini / Bulan Lalu / Tahun Ini** → seluruh angka, grafik, dan tabel ikut menyesuaikan.
  * Filter **Kelompok Koleksi** dan **Petugas** mempersempit laporan; filter tersimpan di session saat halaman dibuka kembali.

### I. Peran: **Auditor** (`auditor@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **User Management**: *Activity Log* saja
* **Perilaku Pengalihan**: Saat login ke `/admin`, sistem otomatis mengalihkan pengguna ke `/admin/activitylogs`. Semua modul selain Activity Log disembunyikan.

### J. Peran: **Peminjam** & **Pengunjung** (`peminjam@kageo.id` / `pengunjung@kageo.id` / `tri.haryanto@esdm.go.id`)
* **Ekspektasi Perilaku**:
  * **Admin Panel**: Akses langsung ke `/admin` mengembalikan **Error Page 404 (Not Found)**.
  * **Frontend (`/koleksi`)**:
    * **Peminjam**: Dapat melihat katalog, menambahkan koleksi ke keranjang, dan melakukan *checkout* peminjaman.
    * **Pengunjung**: Dapat mencari dan melihat detail koleksi publik; tombol keranjang/checkout disembunyikan dan akses checkout mengembalikan 404.

