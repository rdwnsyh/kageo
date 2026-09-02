# Progress Perbaikan UAT KaGeo — Administrator

> Terakhir diperbarui: 2026-08-31

## Ringkasan Status

| Kategori | Jumlah |
|---|---|
| ✅ Selesai / Telah Diperbaiki | 40 |
| ⬜ Belum Diperbaiki (Putaran 2) | 0 |
| **Total Temuan NOK** | **40** |

---

## ✅ Sudah Diperbaiki (Putaran 1 & Putaran 2)

| No | Modul | Temuan | Status |
|---|---|---|---|
| 1 | Dashboard | Chart pie tidak bisa di-uncheck ulang | ✅ |
| 2 | Master Data → Data Koleksi | Lokasi Temuan "Luar Negeri" — pilihan wilayah tidak muncul | ✅ |
| 3 | Master Data → Data Koleksi | Upload media gagal (gambar/audio/video/dokumen) | ✅ |
| 4 | Master Data → Data Koleksi | Import CSV gagal (kolektor nullable + queue sync) | ✅ |
| 5 | Master Data → Data Koleksi | Ekspor CSV tidak berjalan (queue) | ✅ |
| 6 | Master Data → Lihat Data Storage | Filter Non-Storage tidak berfungsi (bug variabel `lokasi_search`) | ✅ |
| 7 | Master Data → Lihat Data Storage | Error 500 saat pencarian (kolom `peta` tidak ada di DB) | ✅ |
| 8 | Jenis Koleksi → Kelompok Koleksi | Gagal upload gambar kelompok koleksi | ✅ |
| 9 | Transaksi → Peminjaman | Pencarian berdasarkan nama peminjam gagal | ✅ |
| 10 | Transaksi → Peminjaman | Gagal upload KTP/Surat (wizard terhambat) | ✅ |
| 11 | Transaksi → Pengembalian | NOK berantai karena gagal upload KTP/Surat | ✅ |
| 12 | Transaksi → Pengembalian | Gagal upload surat pengembalian | ✅ |
| 13 | User Management → Users | Upload foto profil gagal; validasi password; email verifikasi | ✅ |
| 14 | User Management → Users | Ekspor CSV user tidak berjalan | ✅ |
| 15 | User Management → Roles | Tombol Columns tidak ada di tabel Roles | ✅ |
| 16 | User Management → Roles | User dengan role View kena 403 Forbidden | ✅ |
| 17 | User Management → Roles | Tombol View detail role tidak ada | ✅ |
| 18 | User Management → Activity Logs | Log tidak menampilkan detail perubahan data | ✅ |
| 19 | User Management → Hak Akses | Peminjam/Pengunjung bisa akses admin panel | ✅ |
| 20 | Frontend → Navigasi | Link kategori menghasilkan 404 (`/kageo/` prefix salah) | ✅ |
| 21 | Frontend → Pencarian | Halaman `/search` error 500 (`UrlGenerationException`) | ✅ |
| 22 | Frontend → Koleksi | Tidak ada kolom pencarian di halaman `/koleksi` | ✅ |
| 23 | Frontend → Beranda | Search beranda mengarah ke `/search`, bukan `/koleksi` | ✅ |
| 24 | Frontend → Koleksi | Tidak ada tombol Reset Filter & Pencarian | ✅ |
| 25 | Frontend → Koleksi | Sidebar tidak sticky saat scroll | ✅ |
| 26 | Frontend → Koleksi | Padding atas halaman terlalu besar | ✅ |
| 27 | Storage Location | Validasi `numeric()` salah pada Nama Storage & Lantai | ✅ |
| 28 | User Management → Activity Logs | Error `null` saat buka detail log aktivitas | ✅ |
| 29 | Master Data → Data Koleksi | Kolom sorting tidak berfungsi di tabel koleksi | ✅ |
| 30 | Wizard Forms | Tombol Create/Save muncul di semua langkah wizard | ✅ |
| 31 | User Management → Activity Logs | Error 403 saat view subjek log; IP/Device belum tercatat | ✅ |
| 32 | User Management → Reset Password | Fitur reset password via email | ✅ |
| 33 | Transaksi → Peminjaman & Pengembalian | Loading halaman > 1 menit (N+1 query) | ✅ |
| 34 | Transaksi → Riwayat Transaksi | Riwayat peminjaman & pengembalian read-only | ✅ |
| 35 | Transaksi → Pengembalian | Pencarian no. peminjaman di role Administrator | ✅ |
| 36 | User Management → Activity Logs | Cakupan pencatatan audit trail | ✅ |
| 37 | Master Data → Data Koleksi | Penyimpanan data koleksi | ✅ |
| 38 | Master Data → Data Koleksi (Import) | Validasi format dokumen import | ✅ |
| 39 | Master Data → Data Koleksi (Import) | Template import menyertakan kolom ID | ✅ |
| 40 | Transaksi → Peminjaman & Pengembalian | Validasi tanggal (akhir tidak boleh mendahului awal) | ✅ |


---

## Catatan Tambahan

- Detail lengkap setiap temuan beserta rencana solusi ada di [uat_nok_list.md](file:///Users/arifintajul4/Projects/koleksi-mg/docs/uat_nok_list.md)
- Skenario pengujian manual tersedia di [uat_manual_test_guide.md](file:///Users/arifintajul4/Projects/koleksi-mg/docs/uat_manual_test_guide.md)
- Data CSV UAT asli: [Salinan dari Form UAT Kageo 3 - Administrator.csv](file:///Users/arifintajul4/Projects/koleksi-mg/docs/Salinan%20dari%20Form%20UAT%20Kageo%203%20-%20Administrator.csv)
