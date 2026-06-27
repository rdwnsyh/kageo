# Daftar Akun dan Panduan Pengujian Hak Akses (Roles & Permissions)

Berikut adalah daftar akun uji lokal yang telah didaftarkan di database, beserta panduan verifikasi menu sidebar untuk masing-masing peran.

* **Password untuk Semua Akun**: `password`

---

## 1. Tabel Akun Uji

| No | Nama | Email | Peran (Roles) | Jenis User |
|---|---|---|---|---|
| 1 | **Admin** | `admin@admin.com` | Administrator, Admin Koleksi, Data Entry | Internal (NIP: `1234567890`) |
| 2 | **Desrina Putri Mustikasari, M.MSI.** | `desrina.putri@esdm.go.id` | Administrator | Internal (NIP: `198701012015032001`) |
| 3 | **Administrator** | `admin@kageo.id` | Administrator | Eksternal |
| 4 | **Admin Koleksi** | `adminkoleksi@kageo.id` | Admin Koleksi | Internal (NIP: `9876543210`) |
| 5 | **Data Entry** | `dataentry@kageo.id` | Data Entry | Internal (NIP: `1122334455`) |
| 6 | **budi** | `budi1@mail` | Data Entry | Eksternal |
| 7 | **Peminjam** | `peminjam@kageo.id` | Peminjam | Eksternal |
| 8 | **Auditor** | `auditor@kageo.id` | Auditor | Internal (NIP: `5566778899`) |
| 9 | **Pengunjung** | `pengunjung@kageo.id` | Pengunjung | Eksternal |
| 10 | **Tri Haryanto, S.T.** | `tri.haryanto@esdm.go.id` | Pengunjung | Internal (NIP: `197505052003121001`) |

---

## 2. Panduan Uji Tampilan Sidebar Admin Panel (`/admin`)

### A. Peran: **Administrator** (`admin@admin.com` / `admin@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage*
  * **Jenis Koleksi Geologi**: *Kelompok Koleksi*, *Jenis Koleksi*, *Sub Jenis Koleksi*
  * **Transaksi**: *Data Peminjaman*, *Data Pengembalian*
  * **Storage Location**: *Data Storage*, *Data Lantai*
  * **User Management**: *Data Users*, *Roles*, *Activity Log*
  * *(Akses penuh ke semua fitur CRUD)*

### B. Peran: **Admin Koleksi** (`adminkoleksi@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage*
  * **Jenis Koleksi Geologi**: *Kelompok Koleksi*, *Jenis Koleksi*, *Sub Jenis Koleksi*
  * **Transaksi**: *Data Peminjaman*, *Data Pengembalian*
  * **Storage Location**: *Data Storage*, *Data Lantai*
  * *(Menu **User Management** disembunyikan seluruhnya)*

### C. Peran: **Data Entry** (`dataentry@kageo.id` / `budi1@mail`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **Master Data**: *Data Koleksi*, *Lihat Data Storage*
  * **Storage Location**: *Data Storage*, *Data Lantai* *(Read-only)*
  * *(Menu **Jenis Koleksi Geologi**, **Transaksi**, dan **User Management** disembunyikan)*
  * **Verifikasi Tambahan**: Di halaman *Data Koleksi*, pastikan tombol Hapus (Delete) tunggal dan Bulk Action Delete **tidak muncul**.

### D. Peran: **Auditor** (`auditor@kageo.id`)
* **Ekspektasi Tampilan Menu**:
  * **Dashboard**
  * **User Management**: *Activity Log* saja *(modul Data Users dan Roles disembunyikan)*
  * *(Semua grup menu lainnya disembunyikan)*

### E. Peran: **Peminjam** & **Pengunjung** (`peminjam@kageo.id` / `pengunjung@kageo.id`)
* **Ekspektasi Perilaku**:
  * Tidak diperbolehkan mengakses admin panel. Membuka `/admin` secara langsung akan menampilkan **Error Page 404**.
