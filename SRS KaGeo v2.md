| No. Dok | : F.SDLC.1.2 |
| --- | --- |
| No. Rev | : 5 |
| Tanggal Berlaku | : 16 September 2026 |
| Halaman | : 25 |

## SOFTWARE REQUIREMENT SPECIFICATION (SRS)

Rancangan Aplikasi T.A Tahun 2025

Aplikasi "KaGeo (Aplikasi Geologi Berbasis Web untuk Manajemen Data Koleksi di Museum Geologi)"

Ver.2.0

Klasifikasi Dokumen : Tingkatan

| Katalog Proses Bisnis | No. Kategori Proses |
| --- | --- |
| Lingkup Aplikasi | Klasifikasi Aplikasi |

|   | Entitas | Jabatan | Nama |
| --- | --- | --- | --- |
| ESDM | Inisiator Aplikasi | Kepala Museum | Raden Isnu Hajar Sulistyawan, |
|   |   | Geologi | S.T., M.T. |
|   |   | Ketua Tim | Unggul Prasetyo Wibowo, |
|   |   | Penyelidikan dan | M.T., M.Sc. |
|   |   | Konservasi Koleksi |   |
|   |   | PIC | Muhammad Rifqi Nabil, S.T. |
|   | PUSDATIN | Contact Person | Desrina Putri |


## RIWAYAT PERBAIKAN

| No | Tanggal Revisi | Perubahan | Keterangan |
| --- | --- | --- | --- |
| 1 | 20 Mei 2025 | Versi awal SRS | Dokumen pertama |
| 2 | 16 September 2026 | Penyesuaian seluruh SRS berdasarkan source code aktual | Penambahan fitur workflow multi-role, SSO Keycloak, Inbound/Outbound, Import/Export, Umur Geologi, Laporan Input Koleksi, dan penyesuaian daftar role |


## PERSETUJUAN DOKUMEN

Dokumen ini dibuat sebagai dasar pengembangan aplikasi. Jika ada perubahan dari kesepakatan waktu yang telah disetujui sebelumnya, maka lingkup perubahan dan tata waktu pekerjaan tersebut akan ditinjau kembali antara tim pengembang dengan pemilik aplikasi.

| No | Aktivitas | Tata Waktu | Status | Keluaran |
| --- | --- | --- | --- | --- |
|   |   | Mulai | Selesai |   |   |
| 1 | Inisiasi / Perencanaan Aplikasi | 03-02-2025 | 07-02-2025 |   | User Requirement |
| 2 | Analisis Kebutuhan dan Perancangan Aplikasi | 03-02-2025 | 07-02-2025 |   | Bisnis Proses dan MockUp KaGeo |
| 3 | Pengkodean Aplikasi | 10-02-2025 | 21-02-2025 |   | Aplikasi KaGeo |
| 4 | Pengujian Aplikasi | 10-02-2025 | 21-02-2025 |   | Pengujian BlackBox |
| 5 | Implementasi Aplikasi | 24-02-2025 | 28-02-2025 |   | Website KaGeo |
| 6 | Pemeliharaan | 24-02-2025 | 28-02-2025 |   | Dokumen Maintenance |

## Diverifikasi Oleh

| Project Manager (Unit) | Pemilik Proses Bisnis (Unit) |
| --- | --- |

## Mengetahui

|   | Persetujuan Rancangan Aplikasi |
| --- | --- |
| Sekretariat Ditjen/Badan sebagai LO IT | Pimpinan Tinggi Pratama Unit Pengusul |
| Unit Pengusul |   |


## DAFTAR ISI

- [DESKRIPSI APLIKASI](#deskripsi-aplikasi)
- [BATASAN](#batasan)
- [TUJUAN DAN RUANG LINGKUP PENGERJAAN APLIKASI](#tujuan-dan-ruang-lingkup-pengerjaan-aplikasi)
- [DEFINISI, AKRONIM, DAN SINGKATAN](#definisi-akronim-dan-singkatan)
- [DEMOGRAFI DAN CARA AKSES PENGGUNA](#demografi-dan-cara-akses-pengguna)
- [PERENCANAAN PROYEK](#perencanaan-proyek)
- [PERANCANGAN APLIKASI](#perancangan-aplikasi)

## DAFTAR TABEL

| Table 1. Fitur-Fitur Aplikasi Front-End | 7 |
| --- | --- |
| Table 2. Fitur-Fitur Aplikasi Back-End | 8 |
| Table 3. Definisi, Akronim, dan Singkatan | 13 |
| Table 4. Informasi Demografi Aplikasi | 14 |
| Table 5. Cara Akses | 16 |
| Table 6. Sumber Daya Manusia | 17 |
| Table 7. Jadwal Pelaksanaan | 18 |
| Table 8. Daftar Role dan Hak Akses | 15 |
| Table 9. Alur Workflow Data Koleksi | 19 |
| Table 10. Entitas Data Koleksi | 20 |
| Table 11. Entitas Data Peminjaman | 21 |


## DESKRIPSI APLIKASI

KaGeo adalah sebuah aplikasi berbasis web yang dirancang untuk memfasilitasi manajemen data koleksi geologi di Museum Geologi Bandung. Aplikasi ini bertujuan untuk menyediakan platform yang terintegrasi dan efisien yang dapat dipergunakan bagi pelayanan publik, sarana pembelajaran dan penelitian bagi masyarakat khususnya lembaga pendidikan dan penelitian terkait koleksi manfaat dan bencana geologi, batuan, fosil, dan artefak geologi lainnya yang dimiliki oleh Museum Geologi Bandung.

Dengan antarmuka yang user-friendly, KaGeo memungkinkan staf museum, peneliti, dan pihak terkait untuk melakukan input, update, pencarian, dan pelaporan data koleksi secara cepat dan akurat. Aplikasi ini dilengkapi dengan fitur-fitur seperti:

- **Pencarian koleksi** berdasarkan berbagai kriteria (kata kunci, kategori, filter wilayah)
- **Workflow multi-role bertingkat** untuk pengelolaan data koleksi (Data Entry → Kurator → Verifikator → Registrar)
- **Peminjaman dan pengembalian koleksi** dengan sistem pelacakan status
- **Inbound dan Outbound koleksi** untuk pencatatan keluar-masuk koleksi
- **Import dan Export data** dalam format CSV
- **Visualisasi data dan laporan** yang interaktif (statistik, chart, laporan input koleksi)
- **Integrasi SSO I AM ESDM** (Keycloak / OpenID Connect) untuk autentikasi pengguna internal
- **Manajemen umur geologi** dengan data kala dan batas umur terintegrasi
- **Wilayah terintegrasi** dengan webservice kewilayahan untuk data provinsi, kota/kabupaten

KaGeo tidak hanya berfungsi sebagai alat manajemen data internal, tetapi juga dapat menjadi sumber informasi yang dapat diakses oleh publik, sehingga meningkatkan transparansi dan edukasi mengenai koleksi geologi yang dimiliki oleh Museum Geologi Bandung.

## BATASAN

Aplikasi KaGeo dirancang dengan batasan fungsionalitas yang jelas untuk sebelas jenis pengguna (role). Berikut adalah penjelasan mengenai batasan aplikasi untuk masing-masing peran:

### 1. Pengunjung

Pengunjung adalah pengguna umum yang mengakses aplikasi untuk mencari informasi tentang koleksi geologi yang dimiliki oleh Museum Geologi Bandung. Batasan fungsionalitas untuk pengunjung meliputi:

- **Akses Front-End saja**: Hanya dapat melihat halaman Beranda, Kategori, Koleksi, Pencarian, dan Detail Koleksi.
- **Tidak dapat mengakses Keranjang, Checkout, dan My Loans**: Fitur transaksi peminjaman tidak tersedia.
- **Tidak dapat mengakses Admin Panel**: Tidak memiliki permission apapun di Back-End.

### 2. Peminjam

Peminjam adalah pengguna terdaftar (user eksternal) yang memiliki hak akses untuk keperluan peminjaman koleksi. Batasan fungsionalitas meliputi:

- **Registrasi dan Login**: Dapat mendaftar secara mandiri melalui halaman Register dan login menggunakan email + password.
- **Pencarian dan Lihat Koleksi**: Dapat menelusuri dan melihat detail koleksi yang sudah dipublikasikan.
- **Keranjang dan Checkout Peminjaman**: Dapat menambahkan koleksi ke keranjang, mengajukan permohonan peminjaman (wajib upload KTP dan surat dari institusi), dan melacak status peminjaman melalui halaman My Loans.
- **Tidak dapat mengakses Admin Panel**: Tidak memiliki akses ke fitur manajemen data Back-End.

### 3. Petugas Data Entry

Petugas Data Entry bertanggung jawab untuk menginput data koleksi ke dalam sistem. Batasan fungsionalitas meliputi:

- **Tambah Data Koleksi**: Dapat membuat data koleksi baru melalui form wizard 4 langkah.
- **Import CSV**: Dapat mengimpor data koleksi secara massal menggunakan file CSV.
- **Edit hanya data Draft**: Hanya dapat mengedit data yang masih berstatus `draft`. Setelah data diteruskan ke Kurator, data menjadi read-only.
- **Workflow**: Memiliki opsi "Simpan sebagai Draft" atau "Simpan & Teruskan ke Kurator".
- **Visibilitas Data**: Hanya dapat melihat data yang dia sendiri buat (`created_by`), sesuai scope kelompok/jenis koleksi yang ditugaskan.

### 4. Kurator

Kurator bertanggung jawab untuk melakukan pengecekan dan melengkapi data tambahan pada koleksi. Batasan fungsionalitas meliputi:

- **Review dan Edit Data Koleksi**: Dapat melihat dan mengedit data yang berstatus `kurator` atau `dikembalikan_ke_kurator`, sesuai scope kelompok/jenis koleksi.
- **Workflow**: Klik "Teruskan ke Verifikator" untuk mengirim data ke tahap berikutnya.
- **Tidak dapat Import CSV**: Fitur import hanya tersedia untuk Petugas Data Entry dan Administrator.

### 5. Verifikator

Verifikator bertanggung jawab untuk melakukan verifikasi data koleksi berdasarkan spesialisasinya. Terdapat 5 tipe verifikator:
- Verifikator Batuan & Mineral
- Verifikator Manfaat dan Bencana Geologi
- Verifikator Vertebrata
- Verifikator Invertebrata & Mikrofosil
- Verifikator Paleobotani

Batasan fungsionalitas meliputi:

- **Verifikasi Data Koleksi**: Dapat melihat dan mengedit data yang berstatus `verifikator` atau `dikembalikan_ke_verifikator`, sesuai scope kelompok/jenis koleksi dan tipe verifikator.
- **Workflow**: Klik "Teruskan ke Registrar" atau "Kembalikan ke Kurator" (dengan catatan alasan pengembalian).
- **Tidak dapat Import CSV**.

### 6. Registrar

Registrar bertanggung jawab untuk melakukan pemeriksaan final dan penetapan identitas koleksi. Batasan fungsionalitas meliputi:

- **Approve Final**: Klik "Approve & Terbitkan Nomor" untuk mengenerate nomor registrasi dan nomor inventaris secara otomatis.
- **Kembalikan ke Verifikator**: Dapat mengembalikan data ke Verifikator jika ada koreksi (TIDAK bisa langsung ke Kurator).
- **Visibilitas Data**: Dapat melihat data dengan status `registrar`, `selesai`, dan `dikembalikan_ke_verifikator`.

### 7. Admin BMN (Inventaris Barang Milik Negara)

Admin BMN bertanggung jawab untuk menetapkan Nomor Urut Pendaftaran (NUP) Barang Milik Negara. Batasan fungsionalitas meliputi:

- **Menu Penetapan NUP BMN**: Hanya mengakses menu khusus "Penetapan NUP BMN".
- **Input NUP BMN Inline**: Mengisi NUP BMN secara langsung di tabel untuk data yang sudah di-approve oleh Registrar (`workflow_status = selesai`).

### 8. Manajemen

Manajemen memiliki akses read-only untuk memantau progres. Batasan fungsionalitas meliputi:

- **Laporan Input Koleksi**: Akses ke halaman Laporan yang menampilkan progres input data per petugas dan per kelompok koleksi, dengan filter rentang tanggal, dilengkapi grafik dan statistik.
- **Lihat Data Koleksi**: Dapat melihat seluruh data koleksi tanpa filter scope (read-only, tanpa tombol Tambah/Edit/Hapus/Import).

### 9. Auditor

Auditor memiliki akses khusus untuk audit trail. Batasan fungsionalitas meliputi:

- **Activity Logs**: Hanya dapat mengakses halaman Activity Logs untuk melihat riwayat seluruh aktivitas pengguna dalam sistem.
- **Tidak dapat mengakses Front-End**: Halaman koleksi, kategori, pencarian, keranjang, dan transaksi diblokir untuk role ini.

### 10. Administrator / super_admin

Administrator memiliki hak akses penuh ke seluruh fitur dan data dalam aplikasi. Batasan fungsionalitas meliputi:

- **Bypass semua tahapan workflow**: Dapat membuat, mengedit, menghapus data di semua status.
- **Akses seluruh menu**: Termasuk Data Koleksi, Lihat Data Storage, Master Data, Transaksi, Penetapan NUP BMN, Laporan, User Management, Roles & Permissions, dan Activity Logs.
- **Import & Export CSV**: Dapat melakukan import dan export data koleksi dan user.
- **Manajemen Pengguna**: Dapat mengelola akun, role, permission, dan scope koleksi pengguna.

## TUJUAN DAN RUANG LINGKUP PENGERJAAN APLIKASI

### a. Tujuan Pengembangan Aplikasi

Aplikasi ini bertujuan untuk menyediakan platform yang terintegrasi dan efisien yang dapat dipergunakan bagi pelayanan publik, sarana pembelajaran dan penelitian bagi masyarakat khususnya lembaga pendidikan dan penelitian terkait koleksi manfaat dan bencana geologi, batuan, fosil, dan artefak geologi lainnya yang dimiliki oleh Museum Geologi Bandung.

### b. Fitur-fitur Aplikasi

#### Fitur Front-End

*Table 1. Fitur-Fitur Aplikasi Front-End*

| No | Fitur Aplikasi | Deskripsi Fitur |
| --- | --- | --- |
| 1 | Beranda (HomePage) | Halaman utama yang menampilkan overview koleksi museum dengan pencarian global, akses cepat ke kategori koleksi, dan navigasi ke seluruh fitur front-end. |
| 2 | Pencarian (SearchPage) | Fitur pencarian yang memungkinkan pengguna untuk mencari koleksi berdasarkan kata kunci. Hasil pencarian menampilkan koleksi yang relevan dengan informasi ringkas. |
| 3 | Kategori (CategoriesPage) | Fitur untuk menelusuri koleksi berdasarkan kelompok koleksi (Manfaat dan Bencana Geologi, Batuan, Fosil, dll). Menampilkan gambar kategori dan jumlah koleksi per kelompok. |
| 4 | Koleksi (KoleksiPage) | Menampilkan daftar lengkap koleksi Museum Geologi Bandung dengan filter berdasarkan kelompok koleksi, jenis koleksi, dan pencarian teks. Pengguna dapat menambahkan koleksi ke keranjang. |
| 5 | Detail Koleksi (KoleksiDetailPage) | Menampilkan informasi detail suatu koleksi termasuk gambar, deskripsi, lokasi temuan, umur geologi, kondisi, audio, video, dan dokumen terkait. |
| 6 | Keranjang (CartPage) | Fitur menyimpan sementara koleksi yang dipilih pengguna untuk diproses lebih lanjut ke peminjaman. Menampilkan daftar item dengan opsi hapus dan checkout. |
| 7 | Checkout (CheckoutPage) | Halaman pengajuan peminjaman yang mewajibkan pengguna untuk mengisi data peminjaman, upload KTP, dan surat dari institusi. Menampilkan daftar item yang akan dipinjam. |
| 8 | My Loans (MyLoanPage) | Halaman daftar peminjaman pengguna yang menampilkan status setiap peminjaman (Baru, Diproses, Disetujui, Ditolak, Dikembalikan). |
| 9 | Detail Peminjaman (LoanDetailPage) | Halaman detail suatu peminjaman termasuk informasi tanggal, status, item yang dipinjam, dan catatan. |
| 10 | Login (LoginPage) | Halaman login untuk pengguna eksternal menggunakan email + password, dengan opsi login SSO I AM ESDM untuk pengguna internal. |
| 11 | Registrasi (RegisterPage) | Halaman pendaftaran akun baru untuk pengguna eksternal dengan validasi email. |
| 12 | Lupa Password (ForgotPasswordPage) | Fitur untuk mereset password melalui email menggunakan API Noreply Mail ESDM. |
| 13 | Kadaluarsa Password (PasswordExpirationPage) | Halaman paksa ganti password jika password sudah melebihi masa berlaku (konfigurasi default 3 bulan). |
| 14 | Notifikasi Import Status | Modal yang menampilkan status proses import CSV secara real-time, termasuk jumlah baris berhasil, gagal, dan detail error. |

#### Fitur Back-End (Admin Panel — Filament)

*Table 2. Fitur-Fitur Aplikasi Back-End*

| No | Fitur Aplikasi | Deskripsi Fitur |
| --- | --- | --- |
| 1 | Dashboard | Halaman utama admin yang menampilkan statistik ringkasan: total koleksi per kelompok, chart koleksi per kondisi, chart koleksi per status, chart koleksi per ruang penyimpanan/storage, chart peminjaman & pengembalian bulanan, dan statistik peminjaman. Dashboard otomatis menyesuaikan data sesuai scope koleksi pengguna. |
| 2 | Data Koleksi | Fitur utama untuk mengelola data koleksi geologi melalui form wizard 4 langkah: (1) Data Identifikasi — kategori BMN, NUP, no. registrasi, no. inventaris, kelompok/jenis/sub-jenis koleksi; (2) Lokasi Temuan — lokasi ditemukan (Dalam Negeri/Luar Negeri/TD), provinsi, kota, alamat, koordinat, elevasi, skala peta, formasi, umur geologi; (3) Data Perolehan — cara perolehan, tahun, kolektor, kepemilikan awal, publikasi, URL, determinator, keterangan; (4) Gambar & Media — upload gambar, audio, video, dan dokumen. Dilengkapi fitur **Import CSV** (dengan template dan validasi), **Export CSV**, dan **workflow multi-role bertingkat**. |
| 3 | Lihat Data Storage | Tampilan read-only data koleksi yang dikelompokkan berdasarkan lokasi penyimpanan fisik (Storage, Lantai, Lajur, Lemari, Laci, Slot, Ruang Penyimpanan). Dilengkapi filter pencarian dan grouping otomatis. |
| 4 | Umur Geologi | Fitur untuk mengelola master data kala umur geologi (31 kala). Setiap entri memiliki urutan, nama kala, batas bawah (Jtl), dan batas atas (Jtl). Digunakan sebagai referensi untuk data koleksi (umur geologi bawah dan atas). |
| 5 | Kelompok Koleksi | Fitur master data untuk mengelola kelompok/kategori utama koleksi (misal: Batuan, Fosil, Manfaat dan Bencana Geologi). Setiap kelompok memiliki nama, kategori BMN, dan gambar. |
| 6 | Jenis Koleksi | Fitur master data untuk mengelola jenis koleksi berdasarkan kelompok koleksi (misal: Batuan Beku, Batuan Sedimen, dll). Terkait hierarkis dengan Kelompok Koleksi. |
| 7 | Sub Jenis Koleksi | Fitur master data untuk mengelola sub-kategori dari jenis koleksi (misal: Granit, Basalt, dll) berdasarkan kelompok dan jenis koleksi. Setiap sub jenis memiliki kode koleksi unik. |
| 8 | Storage (Data Storage) | Fitur master data untuk mengelola ruang penyimpanan fisik koleksi. Setiap storage memiliki nama/nomor. Terkait hierarkis dengan Lantai. |
| 9 | Lantai | Fitur master data untuk mengelola informasi lantai penyimpanan di dalam suatu storage. Setiap lantai terkait dengan satu storage. |
| 10 | Inbound (Koleksi Masuk) | Fitur untuk mencatat penerimaan koleksi ke museum. Mencatat nomor inbound, tanggal, asal koleksi (Pembelian, Pembuatan, Hibah, Barter, Penyelidikan Geologi, Ekskavasi, Peminjaman), surat, dan item koleksi yang diterima. |
| 11 | Outbound (Koleksi Keluar) | Fitur untuk mencatat pengeluaran koleksi dari museum. Mencatat nomor outbound, tanggal, tujuan (Dipinjam, Dipamerkan, Observasi), surat, dan item koleksi yang dikeluarkan. |
| 12 | Peminjaman (Loans) | Fitur untuk mengelola proses peminjaman koleksi. Admin dapat melihat, menyetujui, atau menolak permohonan peminjaman. Setiap peminjaman memiliki nomor otomatis (format: LO-{user_id}-{sequence}), status (Baru, Diproses, Disetujui, Ditolak, Dikembalikan), tanggal pinjam, tanggal mulai, tanggal berakhir, KTP, surat, dan daftar item yang dipinjam. |
| 13 | Pengembalian | Fitur untuk mencatat dan mengelola pengembalian koleksi yang dipinjam. Setiap pengembalian terkait dengan satu peminjaman dan mencatat tanggal pengembalian, kondisi setiap item (Baik, Rusak Ringan, Rusak Berat), dan surat pengembalian. |
| 14 | Penetapan NUP BMN | Fitur khusus untuk role Admin BMN untuk menetapkan Nomor Urut Pendaftaran Barang Milik Negara (NUP BMN) secara inline di tabel pada data koleksi yang sudah berstatus `selesai`. |
| 15 | Laporan Input Koleksi | Halaman laporan untuk role Manajemen dan Administrator. Menampilkan grafik dan statistik progres input data koleksi: ringkasan jumlah total, per kelompok koleksi, per petugas data entry, tren input harian, dan status registrasi. Dilengkapi filter rentang tanggal, kelompok koleksi, dan petugas. |
| 16 | User Management | Fitur untuk mengelola data pengguna aplikasi. Admin dapat menambah, mengedit, dan menghapus akun pengguna. Data user mencakup nama, email, NIP (untuk internal), password, tipe user (internal/eksternal), foto profil, role, dan scope koleksi (kelompok dan jenis koleksi yang ditugaskan). Dilengkapi fitur **Export CSV**. |
| 17 | Roles & Permissions | Fitur untuk mengelola peran dan hak akses pengguna (menggunakan Filament Shield + Spatie Permission). Admin dapat membuat role baru, mengatur permission per resource/halaman/widget, dan menetapkan role ke pengguna. |
| 18 | Activity Logs | Fitur audit trail yang mencatat seluruh aktivitas pengguna dalam aplikasi. Setiap log mencatat: pengguna, event (created, updated, deleted), model yang terdampak, perubahan data (old → new values), alamat IP, user agent, dan waktu. Menggunakan Spatie Activity Log. |
| 19 | Workflow Data Koleksi | Sistem alur kerja bertingkat untuk pengelolaan data koleksi: Draft → Kurator → Verifikator → Registrar → Selesai. Setiap tahapan memiliki tombol aksi khusus, validasi, dan riwayat workflow yang tercatat (WorkflowHistory). Termasuk mekanisme pengembalian (dikembalikan_ke_kurator, dikembalikan_ke_verifikator) dengan catatan alasan. |
| 20 | SSO I AM ESDM | Integrasi Single Sign-On menggunakan Keycloak / OpenID Connect untuk autentikasi pengguna internal (pegawai ESDM). Mendukung Authorization Code + PKCE (S256), front-channel dan back-channel logout, serta sinkronisasi data pegawai dari SIPEG. |

### c. Teknologi dan Infrastruktur

| Komponen | Teknologi |
| --- | --- |
| Bahasa Pemrograman | PHP ^8.4 |
| Framework Back-End | Laravel 12 |
| Admin Panel | Filament 3.2 |
| Front-End | Livewire 3 + Tailwind CSS |
| Database | PostgreSQL |
| Autentikasi SSO | Keycloak / OpenID Connect (jumbojett/openid-connect-php) |
| Role & Permission | Spatie Laravel Permission + Filament Shield |
| Activity Log | Spatie Laravel Activity Log + rmsramos/activitylog (UI) |
| Media Library | Spatie Laravel Media Library (Filament plugin) |
| Spreadsheet | PHPOffice/PhpSpreadsheet (Import/Export) |
| Caching | Redis (Predis) |
| Email | API Noreply Mail ESDM (bukan SMTP) |
| Webservice Kewilayahan | Integrasi API Wilayah ESDM |
| Webservice Kepegawaian | Integrasi API SIPEG ESDM |
| Deployment | Docker (docker-compose) |
| Build Tool (Asset) | Vite |

### d. Jangka Waktu Pengerjaan

Pengerjaan Aplikasi KaGeo dilakukan selama 30 hari kerja.

## DEFINISI, AKRONIM, DAN SINGKATAN

*Table 3. Definisi, Akronim, dan Singkatan*

| No | Akronim/Singkatan | Keterangan |
| --- | --- | --- |
| 1 | KaGeo | Katalog Geologi — Aplikasi manajemen data koleksi geologi |
| 2 | Front-End | Bagian dari website yang menampilkan tampilan pada pengguna (halaman publik) |
| 3 | Back-End | Bagian dari website yang hanya dapat diakses oleh pengguna internal / admin (Admin Panel) |
| 4 | SSO | Single Sign-On — Sistem autentikasi terpusat menggunakan I AM ESDM (Keycloak) |
| 5 | OIDC | OpenID Connect — Protokol autentikasi yang digunakan oleh Keycloak |
| 6 | BMN | Barang Milik Negara |
| 7 | NUP | Nomor Urut Pendaftaran |
| 8 | SIPEG | Sistem Informasi Kepegawaian ESDM |
| 9 | I AM ESDM | Identity Access Management ESDM (platform SSO berbasis Keycloak) |
| 10 | CSV | Comma-Separated Values — Format file untuk import/export data |
| 11 | CRUD | Create, Read, Update, Delete — Operasi dasar manajemen data |
| 12 | Jtl | Juta tahun lalu — Satuan umur geologi |
| 13 | Workflow | Alur kerja bertingkat untuk pengelolaan data koleksi |
| 14 | Scope Koleksi | Pembatasan akses data berdasarkan kelompok dan/atau jenis koleksi yang ditugaskan ke user |

## DEMOGRAFI DAN CARA AKSES PENGGUNA

*Table 4. Informasi Demografi Aplikasi*

| No | Subyek | Uraian | Catatan |
| --- | --- | --- | --- |
| 1 | Proses Bisnis | Pengelolaan Koleksi Geologi | |
| 2 | Inisiator Proses Bisnis | Museum Geologi | |
| 3 | Pemilik Proses Bisnis | Museum Geologi | |
| 4 | Jumlah Pengguna Aplikasi | Multi-user (internal & eksternal) | |
| 5 | Pengelompokan Pengguna Aplikasi (User Roles) | Lihat Table 8 di bawah | 11 role |
| 6 | Lingkup Aplikasi | **Internal**: super_admin, Administrator, Petugas Data Entry, Kurator, Verifikator, Registrar, Admin BMN, Manajemen, Auditor. **Eksternal**: Peminjam, Pengunjung | |
| 7 | Profil Kolaborasi | - Webservice I AM ESDM (Keycloak SSO) | |
|   |   | - Webservice SIPEG | |
|   |   | - Webservice Kewilayahan | |
| 8 | Kemampuan Teknologi | i. Aplikasi Transaksional: [YA — Peminjaman & Pengembalian] | |
|   |   | ii. Analisis / Laporan: [YA] | |
|   |   | iii. Portal: [YA] | |
|   |   | iv. Mobile: [TIDAK — Responsive Web] | |
|   |   | v. Dokumen Unggah: [YA] | |
|   |   | vi. Dokumen Unduh: [YA — Export CSV] | |
|   |   | vii. Multimedia: Audio [YA], Video [YA] | |

*Table 8. Daftar Role dan Hak Akses*

| No | Role | Tipe | Akses Admin Panel | Akses Front-End | Kemampuan Utama |
| --- | --- | --- | --- | --- | --- |
| 1 | super_admin | Internal | ✅ Penuh | ✅ | Bypass semua tahapan, akses seluruh menu dan fitur |
| 2 | Administrator | Internal | ✅ Penuh | ✅ | Sama dengan super_admin, mengelola seluruh operasional |
| 3 | Petugas Data Entry | Internal | ✅ (Menu Data Koleksi) | ❌ | Tambah data koleksi, Import CSV, edit draft, teruskan ke Kurator |
| 4 | Kurator | Internal | ✅ (Menu Data Koleksi) | ❌ | Review data koleksi, teruskan ke Verifikator sesuai scope |
| 5 | Verifikator | Internal | ✅ (Menu Data Koleksi) | ❌ | Verifikasi data koleksi, teruskan ke Registrar atau kembalikan ke Kurator sesuai scope |
| 6 | Registrar | Internal | ✅ (Menu Data Koleksi) | ❌ | Approve final, generate no. registrasi & inventaris, kembalikan ke Verifikator |
| 7 | Admin BMN | Internal | ✅ (Menu Penetapan NUP BMN) | ❌ | Menetapkan NUP BMN pada koleksi yang sudah selesai |
| 8 | Manajemen | Internal | ✅ (Menu Laporan & Data Koleksi read-only) | ❌ | Monitoring progres input, lihat laporan dan grafik |
| 9 | Auditor | Internal | ✅ (Menu Activity Logs) | ❌ | Akses audit trail / activity logs |
| 10 | Peminjam | Eksternal | ❌ | ✅ (Termasuk Keranjang, Checkout, My Loans) | Cari koleksi, ajukan peminjaman, lacak status pinjaman |
| 11 | Pengunjung | Eksternal | ❌ | ✅ (Hanya Beranda, Kategori, Koleksi, Pencarian, Detail) | Hanya melihat informasi koleksi yang dipublikasikan |

*Table 5. Cara Akses*

| No | Cara Akses | Deskripsi | Keterangan |
| --- | --- | --- | --- |
| 1 | Internal | YA | Aplikasi dapat diakses oleh pihak internal melalui SSO I AM ESDM (Keycloak) atau login Admin Panel |
| 2 | Eksternal | YA | Aplikasi dapat diakses oleh pihak eksternal melalui registrasi dan login email/password |

### Entitas Data

**Data Peminjam (Pengguna Eksternal)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | Nama | Nama lengkap peminjam |
| 2 | Email | Email yang diverifikasi |
| 3 | Password | Password terenkripsi (expiry 3 bulan) |
| 4 | KTP | Upload KTP saat checkout |
| 5 | Surat dari Institusi | Upload surat resmi saat checkout |

**Data Koleksi (Tabel `data_koleksis`)**

*Table 10. Entitas Data Koleksi*

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | kategori_bmn | Kode kategori Barang Milik Negara |
| 2 | nup_bmn | Nomor Urut Pendaftaran BMN (string) |
| 3 | no_registrasi | Nomor registrasi koleksi (auto-generate saat approve) |
| 4 | no_inventaris | Nomor inventaris koleksi (auto-generate saat approve) |
| 5 | no_awal | Nomor awal koleksi |
| 6 | satuan | Satuan koleksi |
| 7 | kelompok_koleksi_id | Relasi ke master kelompok koleksi |
| 8 | jenis_koleksi_id | Relasi ke master jenis koleksi |
| 9 | sub_jenis_koleksi_id | Relasi ke master sub jenis koleksi |
| 10 | kode_koleksi | Kode koleksi (3 karakter) |
| 11 | storage_id | Relasi ke master storage |
| 12 | lantai_id | Relasi ke master lantai |
| 13 | no_lajur | Nomor lajur penyimpanan |
| 14 | no_lemari | Nomor lemari penyimpanan |
| 15 | no_laci | Nomor laci penyimpanan |
| 16 | no_slot | Nomor slot penyimpanan |
| 17 | ruang_penyimpanan | Nama ruang penyimpanan |
| 18 | lokasi | Lokasi koleksi |
| 19 | kondisi | Kondisi koleksi (Baik / Rusak Ringan / Rusak Berat) |
| 20 | nama_koleksi | Nama koleksi |
| 21 | deskripsi_koleksi | Deskripsi detail koleksi |
| 22 | nama_formasi | Nama formasi geologi |
| 23 | umur_geologi | Ringkasan umur geologi (auto-generate dari batas bawah & atas) |
| 24 | umur_geologi_bawah_id | Relasi ke kala umur geologi batas bawah (tertua) |
| 25 | umur_geologi_atas_id | Relasi ke kala umur geologi batas atas (termuda) |
| 26 | ditemukan | Lokasi penemuan (Dalam Negeri / Luar Negeri / TD) |
| 27 | pulau | Nama pulau tempat ditemukan |
| 28 | propinsi | Provinsi (terintegrasi webservice wilayah) |
| 29 | kota | Kota/kabupaten |
| 30 | alamat | Alamat detail lokasi temuan |
| 31 | latitude | Koordinat lintang |
| 32 | longitude | Koordinat bujur |
| 33 | elevasi | Ketinggian (mdpl) |
| 34 | skala | Skala peta (1:10000 s/d 1:1000000) |
| 35 | lembar_peta_geologi | Lembar peta geologi (multiple/array) |
| 36 | cara_perolehan | Cara memperoleh koleksi (Pembelian/Pembuatan/Hibah/Barter/Penyelidikan Geologi/Ekskavasi) |
| 37 | tahun_perolehan | Tahun perolehan koleksi |
| 38 | kolektor | Nama kolektor |
| 39 | kepemilikan_awal | Kepemilikan awal koleksi |
| 40 | publikasi | Informasi publikasi terkait |
| 41 | url | URL referensi |
| 42 | determinator | Nama determinator koleksi |
| 43 | keterangan | Keterangan tambahan |
| 44 | gambar | Gambar koleksi (array, multiple upload) |
| 45 | audio | File audio terkait koleksi |
| 46 | video | File video terkait koleksi |
| 47 | document | File dokumen terkait koleksi |
| 48 | status_koleksi | Status koleksi (Disimpan / Dipinjam / Dikonservasi/Diperbaiki / Dihapus) |
| 49 | workflow_status | Status workflow (draft / kurator / verifikator / registrar / selesai / dikembalikan_ke_kurator / dikembalikan_ke_verifikator) |
| 50 | verifikator_type | Tipe verifikator yang ditugaskan |
| 51 | catatan_return | Catatan alasan pengembalian oleh verifikator/registrar |
| 52 | created_by | User yang membuat data |
| 53 | updated_by | User yang terakhir mengupdate data |

**Data Peminjaman (Tabel `loans`)**

*Table 11. Entitas Data Peminjaman*

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | user_id | Relasi ke user peminjam |
| 2 | number | Nomor peminjaman (auto: LO-{user_id}-{sequence}) |
| 3 | deskripsi | Deskripsi/tujuan peminjaman |
| 4 | loan_date | Tanggal peminjaman |
| 5 | start_date | Tanggal mulai peminjaman |
| 6 | end_date | Tanggal berakhir peminjaman |
| 7 | ktp | Upload KTP peminjam |
| 8 | surat | Upload surat dari institusi |
| 9 | status | Status peminjaman (Baru / Diproses / Disetujui / Ditolak / Dikembalikan) |
| 10 | notes | Catatan peminjaman |

**Data Pengembalian (Tabel `pengembalians`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | number | Nomor pengembalian |
| 2 | loan_id | Relasi ke data peminjaman |
| 3 | user_id | Relasi ke user |
| 4 | loan_date | Tanggal peminjaman |
| 5 | return_date | Tanggal pengembalian |
| 6 | surat | Upload surat pengembalian |
| 7 | notes | Catatan pengembalian |
| 8 | Item → kondisi | Kondisi item saat dikembalikan (Baik / Rusak Ringan / Rusak Berat) |

**Data Inbound (Tabel `inbounds`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | number | Nomor inbound |
| 2 | tanggal_inbound | Tanggal penerimaan koleksi |
| 3 | asal_koleksi | Asal koleksi (Pembelian/Pembuatan/Hibah/Barter/Penyelidikan Geologi/Ekskavasi/Peminjaman) |
| 4 | surat | Upload surat terkait |
| 5 | notes | Catatan inbound |

**Data Outbound (Tabel `outbounds`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | number | Nomor outbound |
| 2 | tanggal_outbound | Tanggal pengeluaran koleksi |
| 3 | tujuan | Tujuan pengeluaran (Dipinjam / Dipamerkan / Observasi) |
| 4 | surat | Upload surat terkait |
| 5 | notes | Catatan outbound |

**Data User (Tabel `users`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | name | Nama lengkap pengguna |
| 2 | email | Alamat email (verified) |
| 3 | password | Password terenkripsi (opsional untuk user internal/SSO) |
| 4 | nip | NIP pegawai (untuk user internal) |
| 5 | type | Tipe user (internal / eksternal) |
| 6 | person_id | ID person dari SIPEG (untuk user internal) |
| 7 | foto | Foto profil pengguna |
| 8 | role | Role yang ditetapkan (via Spatie Permission) |
| 9 | password_changed_at | Timestamp terakhir ganti password |
| 10 | force_password_change | Flag paksa ganti password |
| 11 | keycloak_id | ID Keycloak untuk SSO (user internal) |
| 12 | last_login_at | Waktu login terakhir |

**Data Umur Geologi (Tabel `umur_geologis`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | urutan | Nomor urut kala (untuk sorting) |
| 2 | kala | Nama kala umur geologi |
| 3 | batas_bawah | Batas bawah umur (Jtl, 4 desimal) |
| 4 | batas_atas | Batas atas umur (Jtl, 4 desimal) |

**Data Wilayah (Tabel `wilayahs`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | kode | Kode wilayah |
| 2 | nama | Nama wilayah |
| 3 | level | Level wilayah (provinsi / kota / kecamatan / desa) |
| 4 | parent_kode | Kode wilayah induk |

**Data Workflow History (Tabel `workflow_histories`)**

| No | Field | Keterangan |
| --- | --- | --- |
| 1 | data_koleksi_id | Relasi ke data koleksi |
| 2 | from_status | Status asal sebelum perubahan |
| 3 | to_status | Status tujuan setelah perubahan |
| 4 | user_id | Pelaku perubahan status |
| 5 | catatan | Catatan/alasan perubahan |

## PERENCANAAN PROYEK

### a. Kriteria Penerimaan

1. **Fungsionalitas Utama**: Semua fitur utama — pencarian, keranjang, manajemen data koleksi, workflow multi-role, transaksi peminjaman & pengembalian, inbound/outbound, import/export CSV, laporan, dan manajemen pengguna — berfungsi dengan baik sesuai spesifikasi.

2. **Keandalan (Reliability)**: Aplikasi dapat beroperasi secara konsisten. Seluruh temuan UAT (40 temuan) telah diperbaiki dan diverifikasi.

3. **Kinerja (Performance)**: Waktu respons cepat, masalah N+1 query sudah dioptimasi, proses import/export menggunakan queue system.

4. **Keamanan (Security)**:
   - Autentikasi SSO I AM ESDM (Keycloak/OIDC) untuk user internal
   - Password expiration policy (3 bulan) untuk user eksternal
   - Permission-based access control menggunakan Spatie Permission + Filament Shield
   - Middleware `FrontendAccessControl` dan `CheckKeycloakSession`
   - Error page 404 untuk unauthorized access di admin panel

5. **Kemudahan Penggunaan (Usability)**: Antarmuka pengguna intuitif dengan form wizard, filter dinamis per role, navigasi sidebar otomatis sesuai permission, dan redirect otomatis ke halaman yang sesuai per role.

6. **Kompatibilitas (Compatibility)**: Aplikasi kompatibel dengan berbagai perangkat dan browser modern (responsive web design menggunakan Tailwind CSS).

7. **Pemeliharaan (Maintainability)**: Kode terstruktur menggunakan arsitektur Laravel (MVC), Filament Resources, Policy Pattern, dan didokumentasikan.

8. **Audit Trail**: Activity Logs mencatat seluruh aktivitas CRUD, login, dan perubahan data dengan detail lengkap (IP, user agent, old/new values).

9. **Uji Pengguna (User Testing)**: Aplikasi telah diuji melalui UAT (User Acceptance Testing) dengan 40 temuan yang seluruhnya telah diperbaiki.

10. **Dokumentasi**: Dokumentasi teknis, manual book, dan panduan deployment disediakan.

### b. Sumber Daya Manusia (SDM)

*Table 6. Sumber Daya Manusia*

| No | Posisi | Jml | Kualifikasi | Tugas/Fungsi |
| --- | --- | --- | --- | --- |
| 1 | Admin | 1 | Kemampuan dalam mengelola sistem dan konten berbasis web. Memahami dasar-dasar manajemen database dan sistem operasi. Memiliki keterampilan dalam menggunakan alat administrasi sistem. | Mengelola dan memelihara sistem aplikasi, termasuk pembaruan dan backup data. Memastikan keamanan sistem dan data. Mengelola hak akses pengguna (user management, roles & permissions). |
| 2 | Full-Stack Developer | 1 | Menguasai PHP 8.4+, Laravel 12, Filament 3, Livewire 3, Tailwind CSS, PostgreSQL, Docker. Memahami integrasi SSO (Keycloak/OIDC), REST API, dan webservice. | Mengembangkan dan memelihara front-end (Livewire) dan back-end (Laravel + Filament). Mengelola database, integrasi SSO, API wilayah & SIPEG. Memastikan keamanan dan kinerja aplikasi. |

### c. Jadwal Pelaksanaan

*Table 7. Jadwal Pelaksanaan*

| Kegiatan | W1 | W2 | W3 | W4 |
| --- | --- | --- | --- | --- |
| Inisiasi / Perencanaan Aplikasi | ██ | | | |
| Analisis Kebutuhan dan Perancangan Aplikasi | ██ | | | |
| Pengkodean Aplikasi | | ██ | ██ | |
| Pengujian Aplikasi | | ██ | ██ | |
| Implementasi Aplikasi | | | | ██ |
| Pemeliharaan | | | | ██ |


## PERANCANGAN APLIKASI

### a. Alur Workflow Data Koleksi

*Table 9. Alur Workflow Data Koleksi*

```
[Petugas Data Entry] → Simpan "Draft" → Tetap di antrian Draft (bisa diedit)
                     → "Simpan & Teruskan ke Kurator" → Masuk antrian Kurator (read-only)
     ↓
[Kurator] → Edit & lengkapi data → "Teruskan ke Verifikator" → Masuk antrian Verifikator
     ↓
[Verifikator] → Verifikasi data → "Teruskan ke Registrar" → Masuk antrian Registrar
              → "Kembalikan ke Kurator" (dengan catatan alasan)
     ↓
[Registrar] → "Approve & Terbitkan Nomor" → no_registrasi & no_inventaris auto-generate
            → "Kembalikan ke Verifikator" (TIDAK bisa langsung ke Kurator)
     ↓
[SELESAI] → Admin BMN dapat mengisi NUP BMN

Status Workflow:
  • draft                       — Data baru, belum dikirim
  • kurator                     — Menunggu review kurator
  • verifikator                 — Menunggu verifikasi
  • registrar                   — Menunggu penetapan registrar
  • selesai                     — Nomor registrasi & inventaris sudah terbit
  • dikembalikan_ke_kurator     — Dikembalikan oleh verifikator
  • dikembalikan_ke_verifikator — Dikembalikan oleh registrar
```

### b. Arsitektur Sistem

```
┌─────────────────────────────────────┐
│         FRONT-END (Public)          │
│  Livewire 3 + Tailwind CSS         │
│  ┌──────────┐ ┌──────────┐         │
│  │ HomePage  │ │SearchPage│         │
│  │Categories │ │ Koleksi  │         │
│  │  Cart     │ │ Checkout │         │
│  │ My Loans  │ │  Login   │         │
│  │ Register  │ │  Detail  │         │
│  └──────────┘ └──────────┘         │
└──────────────┬──────────────────────┘
               │
      ┌────────▼────────┐
      │   Laravel 12     │
      │   (Routes,       │
      │   Controllers,   │
      │   Middleware,     │
      │   Services)      │
      └────────┬────────┘
               │
┌──────────────▼──────────────────────┐
│      BACK-END (Admin Panel)         │
│         Filament 3                  │
│  ┌──────────────────────────────┐   │
│  │ Resources:                   │   │
│  │  DataKoleksi, ViewStorage,   │   │
│  │  Loan, Pengembalian,         │   │
│  │  Inbound, Outbound,          │   │
│  │  PenetapanNupBmn,            │   │
│  │  KelompokKoleksi, Jenis,     │   │
│  │  SubJenis, Storage, Lantai,  │   │
│  │  UmurGeologi, User, Role,    │   │
│  │  ActivityLog                 │   │
│  ├──────────────────────────────┤   │
│  │ Pages: Dashboard, Laporan    │   │
│  ├──────────────────────────────┤   │
│  │ Widgets: Stats, Charts       │   │
│  ├──────────────────────────────┤   │
│  │ Import/Export: CSV           │   │
│  └──────────────────────────────┘   │
└──────────────┬──────────────────────┘
               │
      ┌────────▼────────┐
      │   PostgreSQL     │
      │   (Database)     │
      └────────┬────────┘
               │
   ┌───────────┼───────────┐
   ▼           ▼           ▼
┌──────┐ ┌─────────┐ ┌────────────┐
│Keycloak│ │ SIPEG   │ │ Wilayah API│
│(SSO)  │ │ (API)   │ │ (API)      │
└──────┘ └─────────┘ └────────────┘
```

### c. Entity Relationship Diagram (ERD) — Ringkasan Relasi Model

```
users ──┬─── roles (many-to-many via model_has_roles)
        ├─── user_collection_scopes (has-many)
        ├─── loans (has-many)
        ├─── pengembalians (has-many)
        ├─── workflow_histories (has-many)
        └─── activity_logs (polymorphic)

data_koleksis ──┬─── kelompok_koleksis (belongs-to)
                ├─── jenis_koleksis (belongs-to)
                ├─── sub_jenis_koleksis (belongs-to)
                ├─── storages (belongs-to)
                ├─── lantais (belongs-to)
                ├─── umur_geologis (belongs-to × 2: bawah & atas)
                ├─── loan_items (has-many via items)
                ├─── inbound_items (has-many via items)
                ├─── outbound_items (has-many via items)
                ├─── pengembalian_items (has-many via items)
                ├─── workflow_histories (has-many)
                └─── media (polymorphic via Spatie Media Library)

kelompok_koleksis ──┬─── jenis_koleksis (has-many)
                    ├─── sub_jenis_koleksis (has-many)
                    └─── data_koleksis (has-many)

jenis_koleksis ──┬─── sub_jenis_koleksis (has-many)
                 └─── data_koleksis (has-many)

storages ── lantais (has-many)

loans ──┬─── loan_items (has-many)
        └─── pengembalians (has-many)

pengembalians ── pengembalian_items (has-many)

inbounds ── inbound_items (has-many)

outbounds ── outbound_items (has-many)

wilayahs (self-referencing via parent_kode: provinsi → kota → kecamatan → desa)
```

### d. Model Database

Aplikasi menggunakan **48 migration files** yang mendefinisikan struktur database lengkap, meliputi:

| Tabel Utama | Keterangan |
| --- | --- |
| `users` | Data pengguna dengan SSO (keycloak_id), password expiration, tipe (internal/eksternal) |
| `data_koleksis` | Data koleksi geologi (50+ kolom) dengan workflow status dan media |
| `kelompok_koleksis` | Master kelompok/kategori koleksi |
| `jenis_koleksis` | Master jenis koleksi (terkait kelompok, soft-delete) |
| `sub_jenis_koleksis` | Master sub-jenis koleksi (terkait kelompok dan jenis, dengan kode) |
| `storages` | Master ruang penyimpanan fisik |
| `lantais` | Master lantai penyimpanan (terkait storage) |
| `umur_geologis` | Master kala umur geologi (31 kala dengan batas bawah/atas) |
| `loans` | Data peminjaman koleksi |
| `loan_items` | Item koleksi yang dipinjam (terkait loan dan data_koleksi) |
| `pengembalians` | Data pengembalian koleksi (terkait loan) |
| `pengembalian_items` | Item koleksi yang dikembalikan (dengan kondisi) |
| `inbounds` | Data penerimaan koleksi masuk |
| `inbound_items` | Item koleksi yang diterima |
| `outbounds` | Data pengeluaran koleksi keluar |
| `outbound_items` | Item koleksi yang dikeluarkan |
| `workflow_histories` | Riwayat perpindahan status workflow data koleksi |
| `user_collection_scopes` | Scope penugasan koleksi per user per role |
| `wilayahs` | Data wilayah Indonesia (provinsi, kota, kecamatan, desa) |
| `permissions` / `roles` | Tabel Spatie Permission untuk RBAC |
| `activity_log` | Tabel audit trail Spatie Activity Log |
| `media` | Tabel Spatie Media Library untuk file upload |
| `notifications` | Tabel notifikasi Laravel |
| `imports` / `exports` | Tabel pencatatan proses import/export CSV |


## LAMPIRAN

Matriks Metadata yang dapat diakses pada https://s.id/metadatakageo [URL 🔗](https://s.id/metadatakageo)
