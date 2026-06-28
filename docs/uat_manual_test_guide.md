# Panduan Pengujian Manual UAT KaGeo

Panduan ini dibuat untuk membantu Anda melakukan pengujian manual atas perbaikan-perbaikan **NOK** yang telah selesai diimplementasikan.

---

## Akun Pengujian yang Tersedia
Gunakan akun-akun berikut untuk melakukan pengujian berdasarkan peran masing-masing:
1. **Peran: Administrator**
   - Email: `admin@kageo.id`
   - Password: `password` (atau sesuai konfigurasi yang ada)
2. **Peran: Admin Koleksi**
   - Email: `adminkoleksi@kageo.id`
   - Password: `password`
3. **Peran: Data Entry**
   - Email: `dataentry@kageo.id`
   - Password: `password`
4. **Peran: Peminjam**
   - Email: `peminjam@kageo.id`
   - Password: `password`
5. **Peran: Auditor**
   - Email: `auditor@kageo.id`
   - Password: `password`

---

## Data Uji yang Tersedia di Database
Anda dapat menggunakan data-data berikut untuk melihat atau melakukan uji pencarian/filter:

1. **Master Data Koleksi (Temuan Luar Negeri)**:
   - **MGB00000091**: *Fosil Trilobite Luar Negeri* (Eropa / Jerman / Berlin)
   - **MGB00000092**: *Garnet Schist* (Amerika Utara / California / Los Angeles)
   - **MGB00000093**: *Batu Obsidian Hutan Hitam* (Eropa / Baden-Wuerttemberg / Freiburg)

2. **Data Transaksi Dummy**:
   - **Peminjaman (Loans)**: Terdapat 10 data dummy dengan format nomor `LO-[User ID]-[Sequence]` yang didistribusikan secara rata ke semua status (*Baru*, *Diproses*, *Disetujui*, *Ditolak*, *Dikembalikan*).
   - **Pengembalian (Returns)**: Terdapat 2 data pengembalian dummy dengan format nomor `RT-[User ID]-[Sequence]` (berpasangan dengan peminjaman berstatus *Dikembalikan*).

---

## Skenario Pengujian

### 1. Pengujian Lokasi Temuan "Luar Negeri"
* **Langkah**:
  1. Masuk sebagai **Administrator** atau **Data Entry**.
  2. Buka menu **Master Data -> Data Koleksi**.
  3. Pilih tombol **New Data Koleksi**.
  4. Lanjutkan ke langkah **Lokasi Temuan**.
  5. Pada kolom **Ditemukan**, pilih opsi **Luar Negeri**.
* **Hasil yang Diharapkan**:
  - Pilihan dropdown dinamis Indonesia (Pulau, Provinsi, Kota/Kabupaten) disembunyikan.
  - Tiga input teks baru otomatis muncul: **Negara/Benua**, **Provinsi / Negara Bagian**, dan **Kota**.
  - Masukkan data uji (misal: *Asia*, *Selangor*, *Kuala Lumpur*) lalu simpan data. Data tersimpan dengan sukses.

### 2. Pengujian Batasan Validasi File & Helper Text
* **Langkah**:
  1. Buka formulir pembuatan/pengubahan data pada menu:
     - **Master Data -> Data Koleksi** (Langkah: Gambar/Audio/Video).
     - **Jenis Koleksi Geologi -> Kelompok Koleksi** (Field: Gambar).
     - **Transaksi -> Peminjaman** (Field: KTP dan Surat).
     - **User Management -> Users** (Field: Upload Foto Profil).
* **Hasil yang Diharapkan**:
  - Terdapat petunjuk berupa **helper text** di bawah kolom unggahan berkas yang menampilkan tipe format berkas yang diperbolehkan dan batasan ukuran maksimal (misal: *Maksimal: 2MB*).
  - Jika Anda mengunggah berkas yang melebihi ukuran maksimal atau formatnya tidak sesuai, sistem akan menampilkan validasi penolakan.

### 3. Pengujian Pencarian & Filter Master Data
* **Langkah**:
  1. Masuk ke halaman **Master Data -> Lihat Data Storage**.
  2. Masukkan kata kunci pencarian di kolom pencarian tabel.
  3. Uji filter dengan kriteria "Non Storage".
* **Hasil yang Diharapkan**:
  - Fitur pencarian kata kunci berjalan lancar tanpa memicu error 500.
  - Indikator filter di atas tabel menampilkan tulisan *"Lokasi mengandung: [Kata Kunci]"* dengan benar saat filter Non-Storage aktif.

### 4. Pengujian Pencarian Transaksi Peminjaman
* **Langkah**:
  1. Buka menu **Transaksi -> Peminjaman**.
  2. Pada bilah pencarian tabel, masukkan nama peminjam yang sudah terdaftar (misal: *Peminjam* atau *Tri*).
* **Hasil yang Diharapkan**:
  - Tabel memfilter dan hanya memunculkan data peminjaman yang dilakukan oleh nama pengguna tersebut.

### 5. Pengujian Kekuatan Password & Email Verifikasi
* **Langkah**:
  1. Masuk ke menu **User Management -> Users**.
  2. Tambahkan User Baru dengan tipe **Eksternal**.
  3. Masukkan password yang lemah atau kurang dari 16 karakter (misal: *123456*). Coba simpan.
  4. Perbaiki password menjadi 16 karakter atau lebih dengan kombinasi huruf besar, kecil, angka, dan simbol (misal: *KaGeo#2026!SystemSecure*). Simpan.
  5. Ubah (Edit) data user eksternal tersebut, lalu masukkan password baru yang kurang dari 12 karakter. Coba simpan.
* **Hasil yang Diharapkan**:
  - Pembuatan user baru akan ditolak jika password kurang dari 16 karakter atau tidak memenuhi kompleksitas.
  - Pembaruan (Edit) user akan ditolak jika password diisi kurang dari 12 karakter atau tidak memenuhi kompleksitas.
  - Setelah user eksternal berhasil dibuat, notifikasi email verifikasi secara otomatis terkirim.

### 6. Pengujian Halaman Peran (Roles)
* **Langkah**:
  1. Buka menu **User Management -> Roles**.
* **Hasil yang Diharapkan**:
  - Tombol **Columns** di kanan atas tabel muncul dan berfungsi untuk memilih visibilitas kolom.
  - Terdapat ikon tombol **View** (mata) di baris setiap peran untuk melihat detail hak akses peran tersebut.

### 7. Pengujian Hak Akses Halaman (403 Forbidden)
* **Langkah**:
  1. Berikan hak akses terbatas kepada salah satu peran (misal peran baru).
  2. Masuk ke panel menggunakan akun dengan peran tersebut.
* **Hasil yang Diharapkan**:
  - Halaman yang diizinkan dapat dibuka dengan lancar tanpa terhalang error 403 Forbidden.

### 8. Pengujian Tombol Kembali & Petunjuk Satuan (Masukan Tambahan)
* **Langkah**:
  1. Buka halaman **Master Data -> Data Koleksi** lalu klik **New Data Koleksi**.
  2. Perhatikan kolom **NUP BMN** dan **Umur Geologi** di formulir langkah pertama, serta **Latitude**, **Longitude**, dan **Elevasi** di langkah lokasi temuan.
  3. Klik tombol **Kembali** (berwarna abu-abu) di kanan atas halaman pembuatan.
  4. Buka salah satu detail transaksi di **Transaksi -> Peminjaman** (klik ikon tombol **View** / mata).
  5. Perhatikan tombol di halaman detail peminjaman tersebut.
* **Hasil yang Diharapkan**:
  - Kolom **NUP BMN** menampilkan helper text *"Nomor Urut Pendaftaran BMN (Hanya angka)."*.
  - Kolom **Umur Geologi** menampilkan helper text *"Contoh satuan: Juta Tahun Lalu (Jtl) / M.a."*.
  - Kolom **Latitude** dan **Longitude** menampilkan contoh format desimal, dan **Elevasi** menampilkan suffix `mdpl` serta helper text satuan meter.
  - Tombol **Kembali** di kanan atas halaman pembuatan/pengubahan/detail berfungsi dengan baik dan mengarahkan pengguna kembali ke halaman utama tabel index masing-masing modul.

### 9. Pengujian Frontend -> Tautan Kategori & Pencarian Koleksi (Telah Diperbaiki)
* **Langkah**:
  1. Buka halaman utama frontend dan navigasikan ke menu **Kategori** (`/categories`).
  2. Klik salah satu kelompok koleksi (kategori) yang tampil di layar (misal: *Batuan & Mineral*).
  3. Buka menu **Koleksi** atau langsung buka halaman pencarian (`/search`).
  4. Masukkan kata kunci pencarian (misal: *batu* atau *fosil*) pada kolom pencarian.
  5. Setelah hasil pencarian muncul, klik gambar koleksi tersebut untuk membuka halaman detail.
* **Hasil yang Diharapkan**:
  - Mengeklik kategori pada langkah 2 akan berhasil mengarahkan ke halaman `/koleksi?selected_kelompok_koleksi[0]=...` (tanpa error 404) dan menampilkan daftar koleksi yang terfilter.
  - Halaman pencarian dapat memproses kata kunci dan menampilkan hasil tanpa memicu error `UrlGenerationException` (Internal Server Error).
  - Ketika gambar hasil pencarian diklik, halaman detail koleksi terbit dengan sukses menampilkan detail barang geologi terkait.

### 10. Pengujian Pencarian Halaman Koleksi (Peningkatan Fitur)
* **Langkah**:
  1. Navigasikan ke halaman **Koleksi** (`/koleksi`).
  2. Perhatikan kolom input baru **Cari Koleksi** pada bagian sidebar sebelah kiri di atas daftar kelompok koleksi.
  3. Masukkan kata kunci pencarian (misal: *andesit* atau *trilobite*).
* **Hasil yang Diharapkan**:
  - Halaman secara reaktif (real-time tanpa reload) memfilter daftar koleksi di sebelah kanan sesuai dengan kata kunci nama, nomor registrasi, nomor inventaris, atau deskripsi yang diinputkan.
  - Halaman pagination otomatis disesuaikan (reset ke halaman 1) saat pencarian baru dilakukan.

### 11. Pengujian Pencarian Halaman Beranda (Home Page)
* **Langkah**:
  1. Navigasikan ke halaman utama / beranda (`/`).
  2. Pada input pencarian di bagian tengah hero section, masukkan kata kunci pencarian (misal: *Obsidian* atau *Garnet*).
  3. Tekan tombol cari (ikon kaca pembesar) atau tekan Enter.
* **Hasil yang Diharapkan**:
  - Halaman otomatis dialihkan (redirect) ke halaman utama Koleksi dengan URL `http://127.0.0.1:8000/koleksi?search=[Kata Kunci]`.
  - Halaman `/koleksi` memuat hasil pencarian yang sesuai dengan kata kunci tersebut secara tepat di dalam daftar koleksi.

### 12. Pengujian Tombol Reset Filter & Pencarian (Peningkatan Fitur)
* **Langkah**:
  1. Navigasikan ke halaman **Koleksi** (`/koleksi`).
  2. Centang beberapa kategori kelompok koleksi dan masukkan kata kunci pada kolom pencarian.
  3. Perhatikan tombol baru **"Reset Filter & Pencarian"** di bawah daftar kategori.
  4. Klik tombol tersebut.
* **Hasil yang Diharapkan**:
  - Kolom input pencarian otomatis dibersihkan.
  - Semua centang kategori dikosongkan.
  - Daftar koleksi kembali menampilkan seluruh data secara default dan halaman paginasi kembali ke halaman 1.

### 13. Pengujian Sidebar Sticky (Peningkatan Fitur)
* **Langkah**:
  1. Navigasikan ke halaman **Koleksi** (`/koleksi`).
  2. Lakukan scroll halaman ke bawah untuk melihat daftar koleksi yang panjang.
* **Hasil yang Diharapkan**:
  - Panel sidebar pencarian dan kelompok koleksi di sebelah kiri tetap menempel (sticky) di posisi atas layar saat Anda melakukan scroll ke bawah, sehingga memudahkan akses filter kapan saja.

### 14. Pengujian Spasi (Padding) Atas Halaman Koleksi (Peningkatan UI)
* **Langkah**:
  1. Navigasikan ke halaman **Koleksi** (`/koleksi`).
  2. Perhatikan jarak/spasi kosong antara batas bawah header navigasi dengan batas atas panel pencarian/daftar koleksi.
* **Hasil yang Diharapkan**:
  - Jarak spasi kosong atas tampil lebih rapat (compact), proporsional, dan rapi, tanpa ada kekosongan putih yang terlalu lebar.

### 15. Pengujian Validasi Nama Data Storage & Data Lantai
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator** (`admin@admin.com` / `password`).
  2. Buka menu **Storage Location -> Data Storage** lalu klik **New Data Storage**.
  3. Coba isi kolom **Nama** dengan nilai teks (seperti "Lemari A"), nilai negatif (seperti "-2"), atau angka desimal (seperti "12"), lalu klik **Create**.
  4. Lakukan langkah serupa pada menu **Storage Location -> Data Lantai**.
* **Hasil yang Diharapkan**:
  - Pengguna dapat mengetikkan teks, angka desimal, atau angka negatif tanpa mengalami penolakan format angka.
  - Penyimpanan data berhasil tersimpan secara normal tanpa memicu error validasi *"The nama field must not have more than 10 digits"*.

### 16. Pengujian Pengurutan Kolom (Table Sorting) Data Koleksi
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator** atau peran internal lainnya.
  2. Buka menu **Master Data -> Data Koleksi** atau **Master Data -> Lihat Data Storage**.
  3. Arahkan kursor ke header kolom tabel (seperti **Nama Koleksi**, **Kelompok Koleksi**, **Jenis Koleksi**, **Kategori BMN**, **Pulau**, atau **Kolektor**).
  4. Klik pada nama header kolom tersebut untuk mengurutkan (sort) data secara *Ascending* (A-Z) atau *Descending* (Z-A).
* **Hasil yang Diharapkan**:
  - Terdapat indikator panah kecil sorting di sebelah nama header kolom.
  - Baris data pada tabel secara reaktif terurut dengan benar sesuai pilihan pengurutan kolom bersangkutan.

### 17. Pengujian Alur Validasi Tombol Simpan pada Halaman Wizard
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator** (`admin@admin.com` / `password`).
  2. Buka menu **Master Data -> Data Koleksi** lalu klik **New Data Koleksi**.
  3. Perhatikan bagian bawah halaman (footer halaman) pada **Langkah 1 (Informasi BMN & Koleksi)**.
  4. Lakukan hal yang sama pada menu **Transaksi -> Data Peminjaman -> New Data Peminjaman**.
* **Hasil yang Diharapkan**:
  - Tombol **Create** (Simpan) bawaan halaman di bagian paling bawah halaman **tidak lagi muncul** di langkah awal (Langkah 1, 2, dst.).
  - Pengguna hanya melihat tombol **Next** (Selanjutnya) dan dipaksa untuk mengisi seluruh field required sebelum bisa menavigasi ke langkah berikutnya.
  - Tombol **Create** (Simpan) yang sesungguhnya baru akan muncul secara otomatis di dalam wizard pada **langkah terakhir** setelah semua langkah divalidasi dengan sukses.

### 18. Pengujian Validasi pada Halaman View Record (Detail Wizard)
* **Langkah**:
  1. Buka menu **Master Data -> Lihat Data Storage**.
  2. Klik tombol **View (mata)** pada salah satu baris data koleksi yang ada.
  3. Pada halaman detail yang terbuka, klik tombol **Next** di bagian bawah wizard untuk berpindah langkah (Langkah 1 -> Langkah 2 -> Langkah 3 -> Langkah 4).
* **Hasil yang Diharapkan**:
  - Pengguna dapat berpindah langkah ke halaman berikutnya dengan lancar tanpa terhambat oleh pesan error *"field is required"*.

### 19. Pengujian Tampilan Kolom Lokasi pada Tabel
* **Langkah**:
  1. Buka menu **Master Data -> Data Koleksi** atau **Master Data -> Lihat Data Storage**.
  2. Perhatikan kolom-kolom yang tampil pada baris data tabel.
* **Hasil yang Diharapkan**:
  - Kolom **Lokasi Non Storage** kini tampil di sebelah kanan kolom **Ruang Penyimpanan**.
  - Kolom **Lokasi Non Storage** menampilkan nama lokasi penyimpanan khusus non-storage dengan benar (misal: "Ruang Pameran") serta dapat diurutkan (sorting) maupun dicari (searchable) dari kolom pencarian atas.

### 20. Pengujian Tampilan Gambar / Ikon Kelompok Koleksi
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator**.
  2. Buka menu **Kelompok Koleksi Geologi -> Kelompok Koleksi** (`/admin/kelompok-koleksis`).
  3. Perhatikan kolom **Gambar** pada baris data tabel.
* **Hasil yang Diharapkan**:
  - Kolom Gambar menampilkan gambar/ikon lingkaran kecil secara visual dengan sukses tanpa adanya error ikon rusak (404 Not Found).

### 21. Pengujian Cakupan Pencarian Kelompok Koleksi
* **Langkah**:
  1. Buka menu **Kelompok Koleksi Geologi -> Kelompok Koleksi**.
  2. Ketikkan kata kunci pencarian berupa nilai **Kategori BMN** (seperti `1.02.01.01.002` dsb.) pada kolom pencarian.
* **Hasil yang Diharapkan**:
  - Baris tabel secara reaktif memfilter dan hanya memunculkan data Kelompok Koleksi yang memiliki Kategori BMN atau Nama yang cocok dengan kata kunci tersebut.

### 22. Pengujian Pengalihan Halaman Setelah Sukses Tambah Data
* **Langkah**:
  1. Masuk ke admin panel sebagai peran internal (misal **Administrator**).
  2. Buka menu pembuatan data apa saja (misal **Master Data -> Data Koleksi -> New Data Koleksi** atau **Storage Location -> Data Storage -> New Data Storage**).
  3. Isi formulir dengan benar lalu klik tombol **Create** (Simpan) hingga muncul notifikasi sukses berwarna hijau.
* **Hasil yang Diharapkan**:
  - Halaman secara otomatis langsung dialihkan kembali ke halaman **List Utama (Daftar Tabel)** modul bersangkutan, bukan masuk ke halaman edit atau detail data baru.

### 23. Pengujian Pembuatan Nomor Urut Peminjaman Reaktif
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator** (`admin@admin.com` / `password`).
  2. Buka menu **Transaksi -> Peminjaman** lalu klik **New Peminjaman**.
  3. Perhatikan kolom **Nomor Peminjaman** (awalnya terisi default menggunakan ID Anda).
  4. Pilih salah satu nama peminjam pada dropdown **Peminjam**.
* **Hasil yang Diharapkan**:
  - Kolom **Nomor Peminjaman** secara instan dan dinamis berubah formatnya menyesuaikan ID Peminjam yang dipilih (misal: jika memilih peminjam dengan ID 10, nomor peminjaman akan otomatis berubah menjadi `LO-10-000021` atau urutan berikutnya untuk user tersebut).
  - Proses penyimpanan data peminjaman dapat diselesaikan dengan sukses tanpa memicu error duplikasi nomor peminjaman.

### 24. Pengujian Input Tahun Perolehan dengan Year Picker
* **Langkah**:
  1. Buka menu **Master Data -> Data Koleksi -> New Data Koleksi**.
  2. Beralihlah ke langkah **Lokasi Temuan** pada wizard form.
  3. Cari kolom input **Tahun Perolehan** dan klik area input tersebut.
* **Hasil yang Diharapkan**:
  - Kolom **Tahun Perolehan** memunculkan antarmuka pemilih tanggal/tahun (*datepicker dropdown*) secara interaktif, bukan lagi berupa isian ketik teks bebas.
  - Pengguna hanya dapat memilih tahun yang valid, dan format data yang tersimpan setelah dikirim/disimpan akan konsisten berupa 4 digit angka tahun (seperti `2026`).

### 25. Pengujian Detail Log Aktivitas & Pencatatan Metadata IP/Device
* **Langkah**:
  1. Masuk ke admin panel sebagai **Administrator**.
  2. Lakukan suatu aktivitas transaksi (misalnya membuat, mengedit, atau melihat data koleksi).
  3. Buka menu **User Management -> Activity Logs** (`/admin/activitylogs`).
  4. Klik tombol **View (ikon mata)** pada baris riwayat aktivitas terbaru yang baru saja Anda lakukan.
  5. Perhatikan isian **IP Address** dan **Device Name** pada form detail, serta perhatikan tombol **"View"** (ikon mata biru) pada bagian subjek di bawah form.
  6. Klik tombol **"View"** (ikon mata biru) tersebut.
* **Hasil yang Diharapkan**:
  - Kolom **IP Address** menampilkan alamat IP pengakses dengan benar (misal: `127.0.0.1` saat pengujian lokal) dan **Device Name** menampilkan user agent/nama peramban yang digunakan.
  - Saat tombol **"View"** pada subjek ditekan, halaman berhasil diarahkan ke detail/edit data subjek tersebut secara lancar tanpa memicu error `403 Forbidden`.















