# Feature: Multi-Role Workflow & BMN NUP Management

Menambahkan sistem role bertingkat (Petugas Data Entry → Kurator → Verifikator → Registrar → Super Admin) sesuai diagram alur kerja, serta menambahkan role Admin BMN dengan menu khusus "Penetapan NUP BMN".

---

## Latar Belakang

Berdasarkan diagram alur kerja (SOP):

| No | Kegiatan | Pelaksana |
|---|---|---|
| 1 | Entry data koleksi ke aplikasi | Petugas Data Entry |
| 2 | Pengecekan dan melengkapi data tambahan | Kurator |
| 3 | Verifikasi data, input data tambahan, kategorisasi | Verifikator |
| 4 | Pemeriksaan dan penetapan data | Registrar |
| 5 | Penerbitan nomor registrasi & inventaris | Registrar |
| 6 | Monitoring | Kurator / Registrar |

---

## Alur Workflow

```
[Data Entry] → Simpan "Draft" → Tetap di antrian Draft Data Entry (bisa diedit)
             → Klik "Simpan & Teruskan ke Kurator" → Masuk ke antrian Kurator (read-only)
     ↓
[Kurator] → Klik "Teruskan ke Verifikator"* → Masuk ke antrian Verifikator
     ↓
[Verifikator] → Klik "Teruskan ke Registrar"* → Masuk ke antrian Registrar
              → Kembalikan ke Kurator (jika ada koreksi)
     ↓
[Registrar] → Approve → no_registrasi & no_inventaris ter-generate otomatis
           → Kembalikan ke Verifikator (TIDAK bisa ke Kurator)
     ↓
[SELESAI] → Admin BMN dapat mengisi NUP BMN
```

> **\* Catatan tombol aksi:** Tombol aksi workflow (**"Teruskan ke Verifikator"**, **"Teruskan ke Registrar"**, **"Kembalikan ke ..."**) tersedia baik di **header halaman Edit** maupun di **tabel antrian data**. Menyimpan form edit biasa (*"Simpan"*) menyimpan perubahan data tanpa langsung mengubah status workflow sampai tombol penerusan diklik.

---

## Daftar Role

| Role | Kemampuan |
|---|---|
| `Petugas Data Entry` | Tambah data baru & **Import CSV**. Hanya bisa **edit data berstatus `draft`** — data yang sudah dikirim ke Kurator bersifat read-only. Saat buat data ada tombol **Draft** dan **Simpan & Teruskan ke Kurator**. Saat edit draft ada tombol **Update Draft** dan **Update & Teruskan ke Kurator**. |
| `Kurator` | Lihat & kurasi koleksi. Klik **"Teruskan ke Verifikator"** untuk mengirim ke Verifikator. *(Tidak ada fitur Import CSV)* |
| `Verifikator` | Lihat & verifikasi koleksi sesuai scope. Klik **"Teruskan ke Registrar"** atau **"Kembalikan ke Kurator"**. *(Tidak ada fitur Import CSV)* |
| `Registrar` | Approve final → generate no. registrasi & inventaris. Bisa kembalikan ke Verifikator. *(Tidak ada fitur Import CSV)* |
| `Admin BMN` | Akses menu **"Penetapan NUP BMN"**. Mengisi NUP BMN secara **inline langsung di tabel** pada data yang sudah di-approve oleh Registrar. |
| `Manajemen` | **Read-only**. Akses menu **"Laporan Input Koleksi"** untuk memantau progres input data: per petugas dan per kelompok koleksi, difilter per rentang tanggal, lengkap dengan grafik. Bisa melihat (tidak mengedit) seluruh Data Koleksi. |
| `super_admin` / `Administrator` | Bypass semua tahapan, bisa buat, edit, hapus, **Import CSV**, dan akses seluruh menu (termasuk Penetapan NUP BMN). |

---

## Visibilitas Data per Role

| Role | Data yang Terlihat |
|---|---|
| `Petugas Data Entry` | **Hanya data yang dia sendiri buat** (`created_by = user.id`), semua status, **read-only** (tidak bisa edit/hapus) |
| `Kurator` | Semua data `workflow_status = kurator` atau `dikembalikan_ke_kurator`, sesuai scope kelompok/jenis koleksinya |
| `Verifikator` | Semua data `workflow_status = verifikator` atau `dikembalikan_ke_verifikator`, sesuai scope kelompok/jenis koleksinya |
| `Registrar` | Semua data dengan `workflow_status = registrar` |
| `Admin BMN` | Hanya menu Penetapan NUP BMN — data dengan `workflow_status = selesai` |
| `Manajemen` | Semua data tanpa filter, **read-only** (tanpa tombol Tambah/Edit/Hapus/Import) |
| `super_admin` / `Administrator` | Semua data tanpa filter |

> **Catatan Alur Form Wizard & Tombol Aksi (`CreateDataKoleksi` / `EditDataKoleksi`):**
> - **Langkah 1 s/d 3 (Step 1-3)**: Pengguna berfokus pada pengisian data per bagian dengan bantuan navigasi **Selanjutnya** (*Next*) dan **Sebelumnya** (*Previous*). Tombol-tombol eksekusi form disimpan dan tidak muncul di bawah halaman untuk mencegah ketidaksengajaan klik.
> - **Langkah Terakhir (Step 4 - Gambar/Media)**: Pada langkah 4 (langkah terakhir), tombol navigasi **Selanjutnya** secara otomatis digantikan oleh 3 tombol aksi:
>   - 🔵 **Simpan & Teruskan ke Kurator** *(atau Update & Teruskan ke Kurator saat edit)*: Menyimpan data dan langsung meneruskan ke antrian Kurator (`workflow_status = kurator`). Data bersifat read-only bagi Data Entry setelah dikirim.
>   - ⚪ **Batal**: Membatalkan pengisian dan kembali ke halaman utama.
>   - ⚪ **Draft** *(atau Update Draft saat edit)*: Menyimpan data sebagai draft pribadi (`workflow_status = draft`). Data berstatus draft tetap dapat diedit kembali oleh Data Entry.

> **Catatan Tombol pada Halaman View (`ViewDataKoleksi`):**
> - **Registrar**: Pada halaman View antrian Registrar (`workflow_status = 'registrar'`), tersedia tombol aksi **"Approve & Terbitkan Nomor"** (warna hijau/success) dan **"Kembalikan ke Verifikator"** (warna merah/danger dengan modal input alasan pengembalian).
> - **Keterlihatan Edit & Delete**: Jika data **sudah terkirim/diteruskan ke role lain** (misalnya data Kurator sudah masuk ke Verifikator, atau data Verifikator sudah masuk ke Registrar), tombol **Edit** dan **Delete** pada halaman View **sepenuhnya disembunyikan**, sehingga role sebelumnya hanya melihat data secara read-only.

---

## Penyesuaian Filter Tabel per Role

Opsi filter pada tabel `DataKoleksiResource` telah disesuaikan secara **dinamis** berbasis role dan scope penugasan user:

1. **Filter Status Workflow**:
   - **Kurator**: Hanya menampilkan opsi `Menunggu Kurator` & `Dikembalikan ke Kurator`.
   - **Verifikator**: Hanya menampilkan opsi `Menunggu Verifikator` & `Dikembalikan ke Verifikator`.
   - **Registrar**: Hanya menampilkan opsi `Menunggu Registrar`.
   - **Super Admin / Administrator**: Menampilkan seluruh opsi status workflow.
   - **Manajemen**: Menampilkan seluruh opsi status workflow (read-only).

2. **Filter Kelompok & Jenis Koleksi**:
   - Opsi pilihan Kelompok dan Jenis Koleksi pada filter disaring otomatis hanya menampilkan kelompok/jenis yang berada dalam **scope penugasan** user Kurator/Verifikator tersebut.

4. **Tab Navigasi di Atas Tabel (`getTabs()`)**:
   - **Petugas Data Entry Tabs**:
     - ⚪ **Draft** *(Default Active)* — badge jumlah data berstatus `draft` (hanya status ini yang dapat diedit)
     - 🔵 **Terkirim / Dalam Proses** — badge jumlah data yang telah diteruskan ke Kurator / tahapan selanjutnya (read-only)
     - **Semua** — seluruh data koleksi ciptaan user Data Entry
   - **Kurator Tabs**:
     - 🟡 **Menunggu Kurator** *(Default Active)* — badge jumlah data berstatus `kurator`
     - 🔵 **Terkirim ke Verifikator** — badge jumlah data yang sudah diteruskan ke tahapan verifikasi/selanjutnya
     - 🔴 **Dikembalikan ke Kurator** — badge jumlah data yang dikembalikan oleh Verifikator untuk direvisi
   - **Verifikator Tabs**:
     - 🔵 **Menunggu Verifikasi** *(Default Active)* — badge jumlah data berstatus `verifikator` & `dikembalikan_ke_verifikator`
     - 🟢 **Terkirim ke Registrar** — badge jumlah data yang sudah diteruskan ke Registrar/Selesai
     - 🔴 **Dikembalikan ke Kurator** — badge jumlah data yang dikembalikan oleh Verifikator ke Kurator untuk direvisi
   - **Registrar Tabs**:
     - 🔵 **Menunggu Registrar** *(Default Active)* — badge jumlah data berstatus `registrar`
     - 🟢 **Selesai** — badge jumlah data berstatus `selesai` (sudah di-approve)
     - 🔴 **Dikembalikan ke Verifikator** — badge jumlah data yang dikembalikan oleh Registrar ke Verifikator
   - **Admin BMN Tabs (Menu Penetapan NUP BMN)**:
     - 🟡 **Belum Ditetapkan NUP** *(Default Active)* — badge jumlah data berstatus `selesai` yang NUP BMN-nya belum diisi
     - 🟢 **Sudah Ditetapkan NUP** — badge jumlah data berstatus `selesai` yang NUP BMN-nya sudah terisi
     - **Semua** — seluruh data koleksi yang telah di-approve Registrar

---

## Scope Per-User untuk Kurator & Verifikator


### Konsep

Admin menetapkan **scope koleksi** saat assign role ke user. Scope ini menentukan data koleksi apa saja yang bisa dilihat dan dikerjakan oleh Kurator/Verifikator tersebut.

> Tidak ada lagi role terpisah per jenis (mis. "Verifikator Batuan & Mineral"). Yang ada hanya role `Kurator` dan `Verifikator`, dengan scope diset per-user oleh Admin.

### Aturan Scope

| Kondisi yang di-set Admin | Data yang tampil ke user |
|---|---|
| Hanya set **Kelompok Koleksi** (tanpa jenis) | Semua jenis koleksi dalam kelompok tersebut |
| Hanya set **Jenis Koleksi** (tanpa kelompok) | Khusus jenis koleksi tersebut saja |
| Set **Kelompok + Jenis Koleksi** | Jenis koleksi tersebut dalam kelompok tersebut |
| Set **multiple** kelompok/jenis | Gabungan dari semua yang dipilih |

### Contoh Konfigurasi

| User | Role | Kelompok Koleksi | Jenis Koleksi | Data yang tampil |
|---|---|---|---|---|
| Budi | Kurator | Batuan & Mineral | *(kosong)* | Semua jenis dalam Batuan & Mineral |
| Sari | Verifikator | Fosil | Vertebrata | Hanya Fosil → Vertebrata |
| Andi | Verifikator | Fosil | Invertebrata, Mikrofosil | Fosil Invertebrata + Fosil Mikrofosil |
| Tono | Kurator | *(kosong)* | Paleobotani | Semua koleksi bertipe Paleobotani |

### Proses Assign Role oleh Admin

Ketika Admin membuat/edit user dengan role `Kurator` atau `Verifikator`:

1. Admin memilih **role** → sistem menampilkan form tambahan
2. Admin **wajib** memilih minimal satu dari:
   - **Kelompok Koleksi** (bisa multiple pilihan)
   - **Jenis Koleksi** (bisa multiple pilihan)
3. Data scope disimpan di tabel `user_collection_scopes`
4. Sistem menggunakan scope ini untuk memfilter data yang tampil ke user tersebut
5. Pada **tabel Data User**, terdapat kolom **Scope Kelompok Koleksi** dan **Scope Jenis Koleksi** (badge) sehingga Admin dapat langsung melihat scope masing-masing Kurator/Verifikator.

---

## Struktur Database Tambahan

### Tabel `user_collection_scopes` *(BARU)*

Menyimpan scope koleksi per user (untuk Kurator & Verifikator).

| Kolom | Tipe | Nullable | Keterangan |
|---|---|---|---|
| `id` | bigint PK | - | Primary key |
| `user_id` | bigint FK | - | Referensi ke `users.id` |
| `kelompok_koleksi_id` | bigint FK | ✅ | Referensi ke `kelompok_koleksis.id` |
| `jenis_koleksi_id` | bigint FK | ✅ | Referensi ke `jenis_koleksis.id` |
| `timestamps` | - | - | `created_at`, `updated_at` |

**Aturan:** Minimal salah satu dari `kelompok_koleksi_id` atau `jenis_koleksi_id` harus diisi (tidak boleh keduanya null).

### Logika Filter Data

```
Saat user Kurator/Verifikator membuka Data Koleksi:

1. Ambil semua scope user dari user_collection_scopes
2. Untuk setiap scope:
   - Jika hanya kelompok_koleksi_id → tampilkan semua data.kelompok_koleksi_id = scope.kelompok_koleksi_id
   - Jika hanya jenis_koleksi_id → tampilkan semua data.jenis_koleksi_id = scope.jenis_koleksi_id
   - Jika keduanya → tampilkan data yang match keduanya
3. Gabungkan semua (OR) antar scope
```

### Tabel `data_koleksis` — Kolom Workflow *(BARU dari migration sebelumnya)*

| Kolom | Tipe | Default | Keterangan |
|---|---|---|---|
| `workflow_status` | string(30) | `draft` | Status posisi data dalam alur |
| `verifikator_type` | string(60) | null | *Akan diganti dengan user_id verifikator yang di-assign* |
| `catatan_return` | text | null | Catatan saat data dikembalikan |

> **Catatan:** Kolom `verifikator_type` (string nama role) akan diubah menjadi logika berbasis `user_collection_scopes` — sistem mencari user Verifikator yang scope-nya cocok dengan kelompok+jenis koleksi data tersebut.

### Nilai `workflow_status`

| Nilai | Label UI | Warna Badge |
|---|---|---|
| `draft` | Draft | Abu-abu |
| `kurator` | Menunggu Kurator | Kuning |
| `verifikator` | Menunggu Verifikator | Biru |
| `registrar` | Menunggu Registrar | Biru tua |
| `selesai` | Selesai | Hijau |
| `dikembalikan_ke_kurator` | Dikembalikan ke Kurator | Merah |
| `dikembalikan_ke_verifikator` | Dikembalikan ke Verifikator | Merah |

---

## Timeline Progres Koleksi

Setiap baris data pada **daftar koleksi** (dan pada menu **Penetapan NUP BMN**) memiliki tombol aksi **🕐 Timeline**. Tombol ini **dapat diakses semua role** dan hanya menampilkan data (read-only, tidak mengubah apa pun).

Isi modal Timeline:

**Ringkasan (selalu tampil di atas)** — nama koleksi, no. registrasi/inventaris, badge status saat ini, **tanggal dibuat**, **tanggal pembaruan terakhir**, dan bar progres alur kerja (0–100%).

Di bawahnya ada **2 tab**:

### Tab 1 — Timeline

Kerangka baku 5 tahap: `Entry Data → Kurasi → Verifikasi → Penetapan & Registrasi → Selesai`, masing-masing dengan penanda:

| Penanda | Arti |
|---|---|
| 🟢 Selesai | Tahapan sudah dilewati |
| 🔵 Sedang berjalan | Posisi data saat ini |
| 🟠 Pernah dilalui | Tahapan di depan yang sudah pernah dilewati, lalu data dikembalikan |
| ⚪ Belum dikerjakan | Tahapan yang belum tersentuh |

Setiap tahapan **selalu menampilkan tanggal** dalam format Indonesia (mis. `11 Agustus 2026, 20:58`):

- **Masuk antrian** — kapan data masuk ke tahapan tersebut
- **Diproses** — kapan tahapan itu diselesaikan, beserta **siapa** yang memprosesnya (nama + role); tahapan terakhir memakai label **Tanggal selesai**
- Bila belum ada datanya, tanggal ditulis apa adanya: `belum ada tanggal`, `masih dalam proses`, atau `tidak tercatat` (untuk data lama yang jejaknya tidak ada di `activity_log`)
- Catatan/alasan pengembalian ditampilkan sebagai kotak merah pada tahapan terkait

### Tab 2 — Riwayat

Daftar kronologis (terbaru di atas) seluruh perpindahan status, dengan **badge jumlah kejadian** pada judul tab. Tiap baris berisi judul kejadian, **tanggal & jam**, pelaku, serta catatan/alasan pengembalian. Jika pelaku tidak tercatat (mis. data hasil seeder/impor), bagian "oleh ..." disembunyikan dan hanya tanggal yang tampil.

### Tabel `workflow_histories` *(BARU)*

| Kolom | Tipe | Nullable | Keterangan |
|---|---|---|---|
| `id` | bigint PK | - | Primary key |
| `data_koleksi_id` | bigint FK | - | Referensi ke `data_koleksis.id` (*cascade on delete*) |
| `from_status` | string(30) | ✅ | Status asal (null = data baru dibuat) |
| `to_status` | string(30) | - | Status tujuan |
| `user_id` | bigint FK | ✅ | Pelaku perpindahan (null → ditampilkan sebagai "Sistem") |
| `catatan` | text | ✅ | Catatan/alasan, terisi otomatis dari `catatan_return` saat pengembalian |
| `timestamps` | - | - | `created_at` dipakai sebagai waktu kejadian |

**Pencatatan otomatis.** Riwayat ditulis lewat model event `created` / `updated` pada `DataKoleksi` (`booted()` → `recordWorkflowTransition()`), sehingga **semua** jalur perubahan status ikut tercatat — tombol di tabel, header halaman Edit/View, wizard Create, maupun Import CSV — tanpa perlu menambah kode di tiap tombol.

**Data lama.** Migration melakukan *backfill* riwayat dari tabel `activity_log` (spatie/laravel-activitylog), sehingga koleksi yang sudah ada sebelum fitur ini tetap punya timeline. Jika sebuah data tidak punya jejak di `activity_log`, dibuatkan entri awal dari kolom `created_by` / `created_at`.

---

## Manajemen Scope di User Resource (Admin)

### Form User — Tambahan untuk Kurator & Verifikator

Ketika Admin membuat/mengedit user dan memilih role `Kurator` atau `Verifikator`, muncul section baru:

```
[ Scope Koleksi ] ← wajib diisi minimal satu

  Kelompok Koleksi:  [ Batuan & Mineral ] [ Fosil ] [ Manfaat & Bencana ] (multi-select)
  Jenis Koleksi:     [ Vertebrata ] [ Invertebrata ] [ Paleobotani ] ... (multi-select)

  ⚠️ Pilih Kelompok Koleksi untuk mencakup semua jenisnya,
     atau pilih Jenis Koleksi untuk scope yang lebih spesifik.
```

### Validasi

- Role `Kurator` atau `Verifikator`: **wajib** isi minimal satu scope
- Role lain (Data Entry, Registrar, Admin BMN, dll): form scope **tidak ditampilkan**
- Tidak boleh scope kosong jika role adalah Kurator/Verifikator

---

## Aturan Pengembalian Data

| Dari | Ke | Boleh? |
|---|---|---|
| Registrar | Verifikator | ✅ |
| Registrar | Kurator | ❌ |
| Verifikator | Kurator | ✅ |
| Verifikator | Data Entry | ❌ |
| Kurator | Draft (Data Entry bisa edit lagi) | ✅ |
| Kurator | Data Entry langsung | ❌ (kembalikan ke draft) |

---

## Catatan Antar Tahapan

Setiap aksi perpindahan status bisa disertai **catatan**. Catatan disimpan di
`workflow_histories.catatan` (bukan kolom baru pada `data_koleksis`) dan otomatis
tampil untuk petugas tahap berikutnya saat membuka View atau Edit data.

| Aksi | Pelaku | Catatan |
|---|---|---|
| Simpan & Teruskan ke Kurator (wizard) | Data Entry | opsional |
| Teruskan ke Verifikator | Kurator | opsional |
| Teruskan ke Registrar | Verifikator | opsional |
| Approve & Terbitkan Nomor | Registrar | opsional |
| Kembalikan ke Kurator | Verifikator | **wajib** |
| Kembalikan ke Verifikator | Registrar | **wajib** |

Catatan pengembalian tetap ikut disimpan di kolom `data_koleksis.catatan_return`
supaya kompatibel dengan data lama; catatan penerusan biasa hanya tersimpan di riwayat.

**Tampilan untuk role tujuan** — panel di bagian atas form (View & Edit) menampilkan
catatan perpindahan status terakhir beserta nama pelaku dan waktunya:

- status pengembalian → judul panel `⚠️ Alasan Pengembalian / Catatan Revisi`
- status penerusan biasa → judul panel `📝 Catatan dari Pengirim`
- tidak ada catatan → panel disembunyikan

Semua catatan juga muncul di modal **Timeline** (tab Riwayat).

Implementasi: `DataKoleksi::moveWorkflowTo($status, $catatan, $atribut)` menjadi satu
pintu untuk semua aksi workflow, dan `DataKoleksi::currentWorkflowNote()` dipakai form
untuk menampilkan catatan tahap berjalan. Pada wizard create/edit draft, catatan diambil
dari field `catatan_workflow` (tidak di-dehydrate, jadi tidak perlu kolom DB).

---

## Nomor Registrasi & Inventaris

- **Tahap Data Entry, Kurator, & Verifikator**: Input `no_registrasi` dan `no_inventaris` **sepenuhnya disembunyikan** dari form create maupun form edit (`visible` false).
- **Saat Registrar approve**: Sistem men-generate `no_registrasi` dan `no_inventaris` secara otomatis dan menyimpannya ke database.
- **Tahap Registrar & Selesai**: Field `no_registrasi` dan `no_inventaris` **baru ditampilkan pada form** (readonly).

---

## Menu Penetapan NUP BMN (Admin BMN)

Resource baru: `PenetapanNupBmnResource`

- **Navigation Group:** BMN
- **Hanya tampil untuk:** Admin BMN & Super Admin
- **Data yang ditampilkan:** Koleksi dengan `workflow_status = selesai` dan `no_registrasi` terisi

### Kolom Tabel

| Kolom | Keterangan |
|---|---|
| `kategori_bmn` | Nomor kategori BMN (readonly) |
| `nup_bmn` | NUP — **satu-satunya field yang bisa diisi Admin BMN** |
| `no_registrasi` | Nomor registrasi (readonly) |
| `no_inventaris` | Nomor inventaris (readonly) |
| `nama_koleksi` | Nama koleksi (readonly) |

---

## Menu Laporan Input Koleksi (Manajemen)

Role **`Manajemen`** dibuat untuk kebutuhan pemantauan (monitoring) pimpinan: melihat
laporan input data koleksi tanpa bisa mengubah data apa pun.

**Lokasi menu:** grup **Laporan** → **Laporan Input Koleksi** (`/admin/laporan-koleksi`).
Setelah login, role `Manajemen` langsung diarahkan ke halaman ini (tidak punya akses Dashboard).

### Filter Laporan

| Filter | Keterangan |
|---|---|
| **Tanggal Mulai** & **Tanggal Akhir** | Rentang **tanggal input data** (`data_koleksis.created_at`). Default: awal bulan berjalan s/d hari ini. |
| **Kelompok Koleksi** | Opsional — batasi laporan ke satu kelompok koleksi. Default: semua kelompok. |
| **Petugas** | Opsional — batasi laporan ke satu petugas. Default: semua petugas. |

Tersedia pintasan periode: **Hari Ini**, **Minggu Ini**, **Bulan Ini**, **Bulan Lalu**, **Tahun Ini**.
Pilihan filter tersimpan di session sehingga tetap berlaku saat halaman dibuka kembali.

### Isi Halaman

1. **Kartu "Status Seluruh Data Koleksi"** (kumulatif, tanpa batas tanggal — tetap
   mengikuti filter kelompok koleksi & petugas):
   - **Total Semua Data Koleksi** — seluruh isi `data_koleksis`; deskripsinya menyebut
     berapa di antaranya diinput pada periode terpilih.
   - **Sudah Teregistrasi** — `no_registrasi` sudah terisi (diterbitkan Registrar).
   - **Sudah Ada NUP BMN** — data teregistrasi dengan `nup_bmn` terisi.
   - **Belum Ada NUP BMN** — data teregistrasi dengan `nup_bmn` kosong (antrian Admin BMN).
2. **Kartu "Ringkasan Periode Terpilih"** — Total Data Diinput, Selesai (nomor terbit),
   Masih Diproses, Draft, Dikembalikan, Petugas Menginput, Aksi Workflow, dan
   Rata-rata Input per Hari.
3. **Grafik Tren Input Data Koleksi** (garis) — jumlah data baru per hari; otomatis
   berganti menjadi per bulan bila rentang tanggal lebih dari 92 hari.
4. **Grafik Progres Input per Petugas** (batang bertumpuk horizontal) — maksimal 12
   petugas dengan input terbanyak, dipecah per tahapan workflow.
5. **Grafik Progres per Kelompok Koleksi** (batang bertumpuk) — posisi data tiap
   kelompok koleksi pada alur workflow.
6. **Tabel Rincian Progres per Petugas** — nama, peran, jumlah data yang diinput
   beserta pecahannya per tahapan, jumlah **aksi workflow** (perpindahan status yang
   dia lakukan — mengukur kinerja Kurator/Verifikator/Registrar yang tidak menginput
   data), dan waktu aktivitas terakhir.
7. **Tabel Rincian Progres per Kelompok Koleksi** — total & pecahan per tahapan,
   plus bar **ketuntasan** (persentase data berstatus `selesai`).

### Pengelompokan Tahapan pada Laporan

Status pengembalian dihitung pada tahapan tempat datanya berada sekarang:

| Tahapan di laporan | `workflow_status` yang dihitung |
|---|---|
| Draft | `draft` |
| Kurator | `kurator`, `dikembalikan_ke_kurator` |
| Verifikator | `verifikator`, `dikembalikan_ke_verifikator` |
| Registrar | `registrar` |
| Selesai | `selesai` |

> **Catatan NUP BMN:** basis perhitungan NUP di laporan adalah **data teregistrasi**
> (`no_registrasi` terisi), bukan hanya yang berstatus `selesai` seperti menu Penetapan
> NUP BMN — supaya data lama yang sudah bernomor registrasi tetap terhitung.

> **Sumber data:** jumlah input diambil dari `data_koleksis` (`created_by` + `created_at`),
> sedangkan jumlah aksi workflow diambil dari `workflow_histories` (`user_id`, entri
> pembuatan data dengan `from_status = null` tidak dihitung sebagai aksi).

### Permission

Role `Manajemen` memiliki permission:
`page_LaporanKoleksi`, `view_data::koleksi`, `view_any_data::koleksi`.
Permission `page_LaporanKoleksi` juga diberikan ke `super_admin`, `Administrator`,
`Admin Koleksi`, dan `Auditor` (bagian dari `$fullAdminPerms`).

---

## File yang Diubah / Dibuat

### Dibuat Baru
- `database/migrations/2026_08_11_000000_add_workflow_to_data_koleksis_table.php`
- `database/migrations/****_create_user_collection_scopes_table.php` *(baru)*
- `app/Models/UserCollectionScope.php` *(baru)*
- `app/Filament/Resources/PenetapanNupBmnResource.php`
- `app/Filament/Resources/PenetapanNupBmnResource/Pages/ListPenetapanNupBmn.php`
- `app/Filament/Resources/PenetapanNupBmnResource/Pages/EditPenetapanNupBmn.php`
- `database/migrations/2026_08_18_000000_create_workflow_histories_table.php` *(timeline + backfill dari activity_log)*
- `app/Models/WorkflowHistory.php` *(riwayat perpindahan status)*
- `app/Filament/Actions/WorkflowTimelineAction.php` *(tombol Timeline untuk tabel & header halaman)*
- `resources/views/filament/data-koleksi/workflow-timeline.blade.php` *(tampilan modal timeline)*
- `app/Filament/Pages/LaporanKoleksi.php` *(halaman Laporan Input Koleksi — role Manajemen)*
- `resources/views/filament/pages/laporan-koleksi.blade.php` *(tampilan halaman laporan)*
- `app/Filament/Concerns/InteractsWithLaporanFilters.php` *(logika filter & tahapan laporan)*
- `app/Filament/Widgets/Laporan/LaporanStatusRegistrasiStats.php` *(kartu total data, registrasi & NUP BMN)*
- `app/Filament/Widgets/Laporan/LaporanRingkasanStats.php` *(kartu ringkasan periode)*
- `app/Filament/Widgets/Laporan/LaporanTrenInputChart.php` *(grafik tren input)*
- `app/Filament/Widgets/Laporan/LaporanPerPetugasChart.php` *(grafik progres per petugas)*
- `app/Filament/Widgets/Laporan/LaporanPerKelompokChart.php` *(grafik progres per kelompok koleksi)*
- `tests/Feature/LaporanKoleksiTest.php` *(smoke test halaman & widget laporan)*

### Dimodifikasi
- `app/Models/DataKoleksi.php` — konstanta WORKFLOW_*, logika filter berdasarkan scope user, pencatatan & penyusunan timeline workflow
- `app/Models/User.php` — helper methods + relasi ke `user_collection_scopes`
- `app/Filament/Resources/UserResource.php` — tambah form scope koleksi saat role Kurator/Verifikator
- `app/Filament/Resources/DataKoleksiResource.php` — query scope per role+scope, badge status, workflow actions, filter, tombol Timeline
- `app/Filament/Resources/DataKoleksiResource/Pages/CreateDataKoleksi.php` — `workflow_status = draft`, hapus auto-generate nomor
- `database/seeders/ShieldSeeder.php` — role Kurator & Verifikator (bukan 5 role terpisah)
- `database/seeders/UserSeeder.php` — akun testing + scope koleksi
- `app/Filament/Resources/PenetapanNupBmnResource.php` — tombol Timeline pada tabel Admin BMN
- `app/Filament/Resources/DataKoleksiResource/Pages/ViewDataKoleksi.php` & `EditDataKoleksi.php` — tombol Timeline di header, catatan opsional pada aksi workflow
- `app/Filament/Resources/DataKoleksiResource.php` — panel catatan dari pengirim, field `catatan_workflow` di wizard, aksi workflow memakai `moveWorkflowTo()`
- `app/Filament/Resources/DataKoleksiResource/Pages/CreateDataKoleksi.php` — catatan wizard ikut ke riwayat workflow
- `app/Models/User.php` — helper `isManajemen()`
- `app/Filament/Pages/Dashboard.php` — role Manajemen diarahkan ke halaman Laporan Input Koleksi
- `app/Filament/Resources/DataKoleksiResource.php` — Manajemen melihat seluruh data (read-only) & seluruh opsi filter status
- `app/Providers/Filament/AdminPanelProvider.php` — grup navigasi **Laporan** + registrasi widget laporan
- `database/seeders/ShieldSeeder.php` — role `Manajemen` + permission `page_LaporanKoleksi`
- `database/seeders/TestingUserSeeder.php` — akun `manajemen@kageo.id`

---

## Akun Testing (UAT)

> Password semua akun: `password`

| Nama User | Email | Role | Scope Kelompok Koleksi | Scope Jenis Koleksi |
|---|---|---|---|---|
| Petugas Data Entry | `dataentry2@kageo.id` | `Petugas Data Entry` | - | - |
| Kurator Utama | `kurator@kageo.id` | `Kurator` | **Batuan**, **Mineral**, **Fosil**, **Manfaat dan Bencana Geologi** | *(Semua jenis koleksi)* |
| Verif Batuan & Mineral | `verif.batuan@kageo.id` | `Verifikator` | **Batuan**, **Mineral** | *(Semua jenis koleksi)* |
| Verif Manfaat & Bencana Geologi | `verif.manfaat@kageo.id` | `Verifikator` | **Manfaat dan Bencana Geologi** | *(Semua jenis koleksi)* |
| Verif Vertebrata | `verif.vertebrata@kageo.id` | `Verifikator` | **Fosil** | **Fosil Vertebrata** |
| Verif Invertebrata & Mikrofosil | `verif.invert@kageo.id` | `Verifikator` | **Fosil** | **Fosil Invertebrata**, **Fosil Mikrofosil** *(1 orang sama)* |
| Verif Paleobotani | `verif.paleo@kageo.id` | `Verifikator` | **Fosil** | **Fosil Paleobotani** |
| Registrar | `registrar@kageo.id` | `Registrar` | - | - |
| Manajemen Testing | `manajemen@kageo.id` | `Manajemen` | - | *(Laporan Input Koleksi, read-only)* |
---

## Seeder Testing Mandiri

Untuk mempermudah pengujian UAT, tersedia dua seeder mandiri yang dapat dijalankan secara terpisah kapan saja:

### 1. Seeder Akun User Testing
Perintah ini membuat / memastikan akun user testing per-role (Password: `password`):
```bash
php artisan db:seed --class=TestingUserSeeder
```

### 2. Seeder Data Testing per Role Workflow
Perintah ini mengisi data koleksi dummy ke dalam setiap antrian status workflow (Draft, Kurator, Verifikator, Registrar, Admin BMN Belum NUP, Admin BMN Sudah NUP, Dikembalikan ke Kurator, Dikembalikan ke Verifikator):
```bash
php artisan db:seed --class=WorkflowDataTestingSeeder
```

---

## Panduan Verifikasi Manual

1. Login sebagai **Admin** → buka menu User → set role `Verifikator` ke user → pilih kelompok/jenis koleksi → simpan
2. Login sebagai **Data Entry** → buat data koleksi baru → tidak ada field no_registrasi/inventaris → klik "Kirim ke Kurator"
3. Login sebagai **Kurator** → hanya lihat data sesuai scope yang di-set → klik "Teruskan ke Verifikator" (sistem resolve Verifikator berdasarkan scope match)
4. Login sebagai **Verifikator** → hanya lihat data yang cocok dengan scope-nya → klik "Teruskan ke Registrar"
5. Login sebagai **Registrar** → lihat data masuk → klik "Approve & Terbitkan Nomor" → no_registrasi & no_inventaris ter-generate otomatis
6. Login sebagai **Admin BMN** → buka menu "Penetapan NUP BMN" → isi NUP → simpan
7. Login sebagai **Super Admin** → bisa lihat semua data tanpa filter, bisa buat/hapus langsung
8. Login sebagai **role mana pun** → pada daftar koleksi klik tombol **Timeline** di baris data → modal menampilkan tahapan, pelaku, waktu, dan catatan pengembalian
9. Login sebagai **Verifikator** → pada daftar koleksi, baris data yang berstatus `verifikator`/`dikembalikan_ke_verifikator` punya tombol **Teruskan ke Registrar** (catatan opsional) dan **Kembalikan ke Kurator** (catatan wajib)
10. Login sebagai **Manajemen** (`manajemen@kageo.id`) → otomatis diarahkan ke **Laporan Input Koleksi** → ubah rentang tanggal / pintasan periode → angka kartu, grafik, dan kedua tabel ikut berubah; menu Tambah/Edit/Hapus pada Data Koleksi tidak tersedia
11. Isi catatan saat meneruskan data → login sebagai role tujuan → buka View/Edit data tersebut → panel catatan tampil di bagian atas form
