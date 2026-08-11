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
[Data Entry] → Kirim ke Kurator
     ↓
[Kurator] → Teruskan ke Verifikator (otomatis resolve berdasarkan kelompok+jenis koleksi)
          → Kembalikan ke Draft (jika ada kekurangan)
     ↓
[Verifikator] → Teruskan ke Registrar
             → Kembalikan ke Kurator (jika ada koreksi)
     ↓
[Registrar] → Approve → no_registrasi & no_inventaris ter-generate otomatis
           → Kembalikan ke Verifikator (TIDAK bisa ke Kurator)
     ↓
[SELESAI] → Admin BMN dapat mengisi NUP BMN
```

---

## Role & Penentuan Verifikator

### Mapping Verifikator berdasarkan Kelompok + Jenis Koleksi

| Kelompok Koleksi | Jenis Koleksi | Verifikator |
|---|---|---|
| Batuan & Mineral | Semua jenis | Verifikator Batuan & Mineral |
| Manfaat dan Bencana Geologi | Semua jenis | Verifikator Manfaat dan Bencana Geologi |
| Fosil | Vertebrata | Verifikator Vertebrata |
| Fosil | Invertebrata | Verifikator Invertebrata & Mikrofosil |
| Fosil | Mikrofosil | Verifikator Invertebrata & Mikrofosil |
| Fosil | Paleobotani | Verifikator Paleobotani |

> **Catatan:** Verifikator Invertebrata dan Mikrofosil adalah **satu role yang sama** (sesuai requirement poin 3).

---

## Daftar Role Baru

| Role | Kemampuan |
|---|---|
| `Petugas Data Entry` | Buat & edit data (status draft). Kirim ke Kurator. |
| `Kurator` | Lihat semua koleksi (bisa filter jenis). Teruskan ke Verifikator / Kembalikan ke draft. |
| `Verifikator Batuan & Mineral` | Verifikasi koleksi Batuan & Mineral saja. |
| `Verifikator Manfaat dan Bencana Geologi` | Verifikasi koleksi Manfaat & Bencana Geologi saja. |
| `Verifikator Vertebrata` | Verifikasi fosil vertebrata saja. |
| `Verifikator Invertebrata & Mikrofosil` | Verifikasi fosil invertebrata **dan** mikrofosil. |
| `Verifikator Paleobotani` | Verifikasi fosil paleobotani saja. |
| `Registrar` | Approve final → generate no. registrasi & inventaris. Bisa kembalikan ke Verifikator (tidak ke Kurator). |
| `Admin BMN` | Hanya akses menu "Penetapan NUP BMN" untuk mengisi NUP. |
| `super_admin` | Bypass semua tahapan, bisa langsung buat & hapus data. |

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

## Nomor Registrasi & Inventaris

- **Saat data entry:** `no_registrasi` dan `no_inventaris` **tidak diisi** (kosong/null)
- **Saat Registrar approve:** nomor di-generate otomatis oleh sistem
- Super Admin & Administrator tetap bisa set manual

---

## Struktur Database (Migration)

File: `2026_08_11_000000_add_workflow_to_data_koleksis_table.php`

Kolom baru pada tabel `data_koleksis`:

| Kolom | Tipe | Default | Keterangan |
|---|---|---|---|
| `workflow_status` | string(30) | `draft` | Status posisi data dalam alur |
| `verifikator_type` | string(60) | null | Role verifikator yang bertanggung jawab |
| `catatan_return` | text | null | Catatan saat data dikembalikan |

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

## File yang Diubah / Dibuat

### Dibuat Baru
- `database/migrations/2026_08_11_000000_add_workflow_to_data_koleksis_table.php`
- `app/Filament/Resources/PenetapanNupBmnResource.php`
- `app/Filament/Resources/PenetapanNupBmnResource/Pages/ListPenetapanNupBmn.php`
- `app/Filament/Resources/PenetapanNupBmnResource/Pages/EditPenetapanNupBmn.php`

### Dimodifikasi
- `app/Models/DataKoleksi.php` — konstanta WORKFLOW_*, VERIF_*, `resolveVerifikatorType()`, `workflowStatusLabels()`, `workflowStatusColor()`
- `app/Models/User.php` — helper methods `isKurator()`, `isVerifikator()`, `getVerifikatorType()`, `isRegistrar()`, `isAdminBmn()`
- `app/Filament/Resources/DataKoleksiResource.php` — query scope per role, badge status, workflow action buttons, filter baru
- `app/Filament/Resources/DataKoleksiResource/Pages/CreateDataKoleksi.php` — `workflow_status = draft` saat create, hapus auto-generate nomor
- `database/seeders/ShieldSeeder.php` — semua role baru + workflow permissions
- `database/seeders/UserSeeder.php` — akun testing semua role baru

---

## Akun Testing (UAT)

> Password semua akun: `password`

| Role | Email |
|---|---|
| Petugas Data Entry | `dataentry2@kageo.id` |
| Kurator | `kurator@kageo.id` |
| Verifikator Batuan & Mineral | `verif.batuan@kageo.id` |
| Verifikator Manfaat dan Bencana Geologi | `verif.manfaat@kageo.id` |
| Verifikator Vertebrata | `verif.vertebrata@kageo.id` |
| Verifikator Invertebrata & Mikrofosil | `verif.invert@kageo.id` |
| Verifikator Paleobotani | `verif.paleo@kageo.id` |
| Registrar | `registrar@kageo.id` |
| Admin BMN | `adminbmn@kageo.id` |

---

## Panduan Verifikasi Manual

1. Login sebagai **Data Entry** (`dataentry2@kageo.id`) → buat data koleksi baru → tidak ada field no_registrasi/inventaris → klik "Kirim ke Kurator"
2. Login sebagai **Kurator** (`kurator@kageo.id`) → lihat data masuk → bisa filter per jenis koleksi → klik "Teruskan ke Verifikator" (sistem otomatis tentukan verifikator berdasarkan jenis koleksi)
3. Login sebagai **Verifikator** yang sesuai → hanya melihat data jenis koleksinya → klik "Teruskan ke Registrar"
4. Login sebagai **Registrar** (`registrar@kageo.id`) → lihat data masuk → klik "Approve & Terbitkan Nomor" → no_registrasi & no_inventaris ter-generate otomatis
5. Login sebagai **Admin BMN** (`adminbmn@kageo.id`) → buka menu "Penetapan NUP BMN" → isi NUP → simpan
6. Login sebagai **Super Admin** → bisa lihat semua data tanpa filter, bisa buat/hapus langsung
