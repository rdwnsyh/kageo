const puppeteer = require("puppeteer-core");
const fs = require("fs");
const path = require("path");

const CHROME_PATH = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
const IMAGES_DIR = path.join(__dirname, "../docs/panduan/images");
const OUTPUT_PDF = path.join(__dirname, "../docs/Panduan-Pengguna-KaGeo.pdf");

function getBase64(filename) {
    const filePath = path.join(IMAGES_DIR, filename);
    if (!fs.existsSync(filePath)) {
        console.warn(`File not found: ${filePath}`);
        return "";
    }
    const data = fs.readFileSync(filePath);
    return `data:image/png;base64,${data.toString("base64")}`;
}

const images = {
    frontendHome: getBase64("01_frontend_home.png"),
    frontendKoleksi: getBase64("02_frontend_koleksi.png"),
    frontendDetail: getBase64("03_frontend_koleksi_detail.png"),
    frontendTombolPinjam: getBase64("03b_frontend_tombol_pinjam.png"),
    frontendCart: getBase64("04_frontend_cart.png"),
    frontendCheckout: getBase64("04b_frontend_checkout.png"),
    frontendLogin: getBase64("05_frontend_login.png"),
    adminLogin: getBase64("06_admin_login.png"),
    adminDashboard: getBase64("07_admin_dashboard.png"),
    adminDataKoleksi: getBase64("08_admin_data_koleksi.png"),
    adminKelompok: getBase64("09_admin_kelompok_koleksi.png"),
    adminJenis: getBase64("10_admin_jenis_koleksi.png"),
    adminStorageDenah: getBase64("11_admin_storage_denah.png"),
    adminDataStorage: getBase64("12_admin_data_storage.png"),
    adminDataLantai: getBase64("13_admin_data_lantai.png"),
    adminPeminjaman: getBase64("14_admin_peminjaman.png"),
    adminPengembalian: getBase64("15_admin_pengembalian.png"),
    adminUsers: getBase64("16_admin_users.png"),
    adminRoles: getBase64("17_admin_roles.png"),
    dataentryAntrian: getBase64("18_dataentry_antrian.png"),
    dataentryWizard1: getBase64("19_dataentry_wizard_step1.png"),
    dataentryWizard2: getBase64("20_dataentry_wizard_step2.png"),
    kuratorAntrian: getBase64("21_kurator_antrian.png"),
    kuratorDetail: getBase64("22_kurator_detail.png"),
    verifikatorAntrian: getBase64("23_verifikator_antrian.png"),
    verifikatorDetail: getBase64("24_verifikator_detail.png"),
    registrarAntrian: getBase64("25_registrar_antrian.png"),
    registrarDetail: getBase64("26_registrar_detail.png"),
    adminbmnPenetapan: getBase64("27_adminbmn_penetapan.png"),
    manajemenLaporanAtas: getBase64("28_manajemen_laporan_atas.png"),
    manajemenLaporanGrafik: getBase64("29_manajemen_laporan_grafik.png"),
    auditorActivityLog: getBase64("30_auditor_activity_log.png"),
};

const htmlContent = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Panduan Pengguna KaGeo - Museum Geologi</title>
<style>
    @page {
        size: A4 portrait;
        margin: 20mm 15mm 20mm 15mm;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        color: #1f2937;
        font-size: 10pt;
        line-height: 1.55;
        background: #ffffff;
    }
    
    .cover-page {
        page-break-after: always;
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 40px 20px 20px 20px;
        text-align: center;
    }
    .cover-header {
        border-bottom: 3px double #1e3a8a;
        padding-bottom: 25px;
    }
    .cover-instansi {
        font-size: 13pt;
        font-weight: 700;
        color: #1e3a8a;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }
    .cover-subinstansi {
        font-size: 11pt;
        font-weight: 600;
        color: #4b5563;
        margin-top: 4px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .cover-unit {
        font-size: 10pt;
        color: #6b7280;
        margin-top: 2px;
    }
    .cover-body {
        margin: auto 0;
        padding: 40px 0;
    }
    .badge-app {
        display: inline-block;
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 11pt;
        font-weight: 700;
        padding: 6px 18px;
        border-radius: 9999px;
        letter-spacing: 1px;
        margin-bottom: 25px;
        border: 1px solid #bfdbfe;
    }
    .cover-title {
        font-size: 26pt;
        font-weight: 800;
        color: #111827;
        line-height: 1.25;
        margin-bottom: 15px;
    }
    .cover-subtitle {
        font-size: 13pt;
        font-weight: 500;
        color: #4b5563;
        max-width: 650px;
        margin: 0 auto;
        line-height: 1.5;
    }
    .cover-meta-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        max-width: 500px;
        margin: 35px auto 0 auto;
        text-align: left;
    }
    .cover-meta-row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 9.5pt;
        border-bottom: 1px dashed #e2e8f0;
    }
    .cover-meta-row:last-child {
        border-bottom: none;
    }
    .cover-meta-label {
        font-weight: 600;
        color: #64748b;
    }
    .cover-meta-value {
        font-weight: 700;
        color: #1e293b;
    }
    .cover-footer {
        border-top: 1px solid #e5e7eb;
        padding-top: 15px;
        font-size: 9pt;
        color: #9ca3af;
    }

    .page-break {
        page-break-before: always;
    }

    h1 {
        font-size: 18pt;
        font-weight: 800;
        color: #1e3a8a;
        margin-top: 25px;
        margin-bottom: 12px;
        padding-bottom: 6px;
        border-bottom: 2px solid #3b82f6;
    }
    h2 {
        font-size: 14pt;
        font-weight: 700;
        color: #1e293b;
        margin-top: 20px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    h3 {
        font-size: 11pt;
        font-weight: 700;
        color: #334155;
        margin-top: 14px;
        margin-bottom: 6px;
    }
    p {
        margin-bottom: 10px;
        text-align: justify;
    }
    ul, ol {
        margin-left: 22px;
        margin-bottom: 12px;
    }
    li {
        margin-bottom: 4px;
    }

    .toc {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 18px;
        margin-bottom: 12px;
        page-break-inside: avoid;
    }
    .toc-title {
        font-size: 11.5pt;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 8px;
        border-bottom: 1px solid #cbd5e1;
        padding-bottom: 4px;
    }
    .toc-list {
        list-style: none;
        margin-left: 0;
    }
    .toc-item {
        display: flex;
        justify-content: space-between;
        padding: 2.5px 0;
        font-size: 8.5pt;
        border-bottom: 1px dotted #e2e8f0;
    }
    .toc-subitem {
        padding-left: 14px;
        font-size: 8pt;
        color: #475569;
    }

    .screenshot-card {
        margin: 14px 0 16px 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        page-break-inside: avoid;
    }
    .screenshot-header {
        background: #f1f5f9;
        padding: 6px 12px;
        font-size: 8.5pt;
        font-weight: 700;
        color: #334155;
        border-bottom: 1px solid #e2e8f0;
        letter-spacing: 0.5px;
    }
    .screenshot-img {
        width: 100%;
        display: block;
        max-height: 420px;
        object-fit: contain;
        object-position: top;
        background: #ffffff;
    }
    .screenshot-caption {
        padding: 8px 12px;
        font-size: 8.5pt;
        color: #64748b;
        background: #fafafa;
        border-top: 1px solid #f1f5f9;
        font-style: italic;
    }

    .alert {
        padding: 9px 12px;
        border-radius: 6px;
        margin: 10px 0;
        font-size: 9pt;
        page-break-inside: avoid;
    }
    .alert-info {
        background: #eff6ff;
        border-left: 4px solid #3b82f6;
        color: #1e40af;
    }
    .alert-success {
        background: #f0fdf4;
        border-left: 4px solid #10b981;
        color: #065f46;
    }
    .alert-warning {
        background: #fffbeb;
        border-left: 4px solid #f59e0b;
        color: #92400e;
    }

    .badge {
        display: inline-block;
        padding: 2px 8px;
        font-size: 8pt;
        font-weight: 700;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .badge-primary { background: #dbeafe; color: #1e40af; }
    .badge-success { background: #dcfce7; color: #166534; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .badge-danger  { background: #fee2e2; color: #991b1b; }
    .badge-secondary { background: #f1f5f9; color: #475569; }

    table.data-table {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0;
        font-size: 7.5pt;
        line-height: 1.25;
        page-break-inside: avoid;
    }
    table.data-table th {
        background: #1e3a8a;
        color: #ffffff;
        font-weight: 700;
        text-align: center;
        padding: 5px 6px;
        border: 1px solid #1e3a8a;
        font-size: 7.5pt;
    }
    table.data-table th:first-child {
        text-align: left;
    }
    table.data-table td {
        padding: 4px 6px;
        border: 1px solid #e2e8f0;
        vertical-align: middle;
        text-align: center;
    }
    table.data-table td:first-child {
        text-align: left;
        font-size: 7.5pt;
    }
    table.data-table tr:nth-child(even) td {
        background: #f8fafc;
    }



    .role-header-badge {
        display: inline-flex;
        align-items: center;
        background: #1e3a8a;
        color: white;
        padding: 3px 10px;
        border-radius: 6px;
        font-size: 9pt;
        font-weight: 700;
        margin-left: 8px;
    }
</style>
</head>
<body>

<!-- HALAMAN COVER -->
<div class="cover-page">
    <div class="cover-header">
        <div class="cover-instansi">Kementerian Energi dan Sumber Daya Mineral</div>
        <div class="cover-subinstansi">Badan Geologi — Museum Geologi Bandung</div>
        <div class="cover-unit">Sistem Informasi Manajemen Koleksi Geologi (KaGeo)</div>
    </div>

    <div class="cover-body">
        <div class="badge-app">DOKUMEN RESMI PANDUAN PENGGUNA</div>
        <div class="cover-title">PANDUAN OPERASIONAL APLIKASI KAGEO</div>
        <div class="cover-subtitle">
            Buku Petunjuk Lengkap Penggunaan Berdasarkan Modul Sistem & Alur Kerja Multi-Role (Petugas Data Entry, Kurator, Verifikator, Registrar, Admin BMN, Manajemen, Auditor, dan Publik)
        </div>

        <div class="cover-meta-box">
            <div class="cover-meta-row">
                <span class="cover-meta-label">Versi Aplikasi</span>
                <span class="cover-meta-value">KaGeo v1.0.0</span>
            </div>
            <div class="cover-meta-row">
                <span class="cover-meta-label">Kerangka Kerja</span>
                <span class="cover-meta-value">Laravel 12 + Filament 3</span>
            </div>
            <div class="cover-meta-row">
                <span class="cover-meta-label">Basis Data</span>
                <span class="cover-meta-value">PostgreSQL 15 Enterprise</span>
            </div>
            <div class="cover-meta-row">
                <span class="cover-meta-label">Integrasi SSO</span>
                <span class="cover-meta-value">I AM ESDM (Keycloak / OIDC)</span>
            </div>
            <div class="cover-meta-row">
                <span class="cover-meta-label">Terbitan</span>
                <span class="cover-meta-value">November 2026</span>
            </div>
        </div>
    </div>

    <div class="cover-footer">
        © 2026 Museum Geologi Bandung, Badan Geologi, Kementerian ESDM Republik Indonesia. Hak Cipta Dilindungi.
    </div>
</div>

<!-- DAFTAR ISI & GAMBARAN UMUM -->
<div class="page-break"></div>
<h1>1. Gambaran Umum & Arsitektur Alur Kerja</h1>

<p>
    <strong>Aplikasi KaGeo (Koleksi Museum Geologi)</strong> adalah sistem informasi terpadu yang dirancang untuk mendigitalkan, mengelola, mengarsipkan, serta mempublikasikan seluruh koleksi geologi nasional yang berada di bawah naungan Museum Geologi Bandung. Koleksi ini mencakup batuan, mineral, fosil vertebrata, fosil invertebrata, mikrofosil, paleobotani, meteorit, hingga artefak geologi bersejarah lainnya.
</p>
<p>
    Sistem KaGeo dibangun dengan menerapkan prinsip <em>Separation of Concerns</em> (pemisahan kewenangan), ketertelusuran data (<em>audit trail</em>), serta pengesahan bertingkat berbasis <em>Multi-Role Workflow</em> dan integrasi Barang Milik Negara (BMN NUP).
</p>

<div class="toc">
    <div class="toc-title">DAFTAR ISI DOKUMEN PANDUAN</div>
    <ul class="toc-list">
        <li class="toc-item"><span><strong>1. Gambaran Umum & Autentikasi Pengguna</strong></span><span>Hal. 2</span></li>
        <li class="toc-item toc-subitem"><span>• 1.1 Autentikasi Pengguna & Akses Portal Sistem (SSO ESDM & OTP)</span><span></span></li>
        <li class="toc-item"><span><strong>2. Panduan Pengoperasian Per Peran (Role-Based Guide)</strong></span><span>Hal. 4</span></li>
        <li class="toc-item toc-subitem"><span>• 2.1 Peran Administrator / Super Admin</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.2 Peran Petugas Data Entry (Form Wizard & Import CSV)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.3 Peran Kurator (Pemeriksaan & Kurasi Ilmiah)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.4 Peran Verifikator (Verifikasi Sesuai Scope Spesialisasi)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.5 Peran Registrar (Penerbitan No. Registrasi & Inventaris)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.6 Peran Admin BMN (Penetapan NUP BMN Inline)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.7 Peran Manajemen (Monitoring & Laporan Eksekutif)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.8 Peran Auditor (Pemeriksaan Rekam Jejak / Activity Log)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 2.9 Peran Peminjam & Pengunjung (Alur Lengkap Pinjam Spesimen)</span><span></span></li>
        <li class="toc-item"><span><strong>3. Panduan Pengoperasian Per Modul Sistem</strong></span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 3.1 Modul Klasifikasi Koleksi Geologi (Kelompok, Jenis, Sub Jenis)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 3.2 Modul Penyimpanan (Storage Location) & Visual Layout Denah</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 3.3 Modul Transaksi Peminjaman & Pengembalian (Admin Approval)</span><span></span></li>
        <li class="toc-item toc-subitem"><span>• 3.4 Modul Manajemen Pengguna & Hak Akses (Shield & Scope)</span><span></span></li>
        <li class="toc-item"><span><strong>4. Matriks Hak Akses & Fitur Menu Antar Peran</strong></span><span></span></li>
        <li class="toc-item"><span><strong>5. Tanya Jawab (FAQ) & Penyelesaian Masalah (Troubleshooting)</strong></span><span></span></li>
    </ul>
</div>

<div class="page-break"></div>

<h2>1.1 Autentikasi Pengguna & Akses Portal Sistem</h2>
<p>
    Sistem Informasi KaGeo menerapkan protokol keamanan berlapis untuk menjamin integritas data koleksi cagar budaya geologi nasional. Seluruh aparatur Kementerian ESDM dan pengelola museum diwajibkan melakukan autentikasi resmi sebelum dapat mengakses modul kerja sesuai peran masing-masing.
</p>

<div class="alert alert-info">
    <strong>Catatan Keamanan & Autentikasi:</strong> Sistem KaGeo mendukung integrasi <em>Single Sign-On</em> (SSO) I AM ESDM melalui protokol OIDC/Keycloak bagi aparatur sipil Kementerian ESDM, serta autentikasi lokal terproteksi OTP 6-Digit via email dinas.
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 1: HALAMAN LOGIN PANEL ADMINISTRASI KAGEO</div>
    <img src="${images.adminLogin}" class="screenshot-img" alt="Halaman Login Admin">
    <div class="screenshot-caption">
        Tampilan antarmuka login terintegrasi KaGeo. Pengguna internal dapat masuk menggunakan kredensial email/password atau tombol Single Sign-On I AM ESDM.
    </div>
</div>

<!-- BAGIAN 2: PANDUAN PER PERAN -->
<div class="page-break"></div>
<h1>2. Panduan Pengoperasian Per Peran (Role-Based Guide)</h1>

<h2>2.1 Peran: Administrator / Super Admin <span class="role-header-badge">Akses Penuh</span></h2>
<p>
    <strong>Administrator</strong> memegang tanggung jawab tertinggi dalam operasional sistem KaGeo. Administrator bertindak sebagai pengawas sistem, pengelola hak akses pengguna, penanggung jawab master data geologi, serta pemantau kelancaran transaksi peminjaman.
</p>
<h3>Fitur Utama Administrator:</h3>
<ol>
    <li><strong>Akses Seluruh Menu Sistem</strong>: Memiliki visibilitas tanpa batas ke modul Master Data, Klasifikasi Geologi, Transaksi, Storage, BMN, Laporan, dan User Management.</li>
    <li><strong>Bypass Alur Kerja (Workflow)</strong>: Dapat melakukan penambahan, perubahan, dan penghapusan data pada semua tahapan status alur kerja (Draft, Kurator, Verifikator, Registrar, hingga Selesai).</li>
    <li><strong>Manajemen Pengguna & Scope</strong>: Mengatur akun pengguna, pemberian peran (roles), serta penentuan batasan kelompok/jenis koleksi bagi Kurator dan Verifikator.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 2: DASHBOARD UTAMA ADMINISTRATOR</div>
    <img src="${images.adminDashboard}" class="screenshot-img" alt="Dashboard Administrator">
    <div class="screenshot-caption">
        Dashboard utama menampilkan metrik statistik total koleksi, grafik peminjaman vs pengembalian bulanan, distribusi koleksi per ruang penyimpanan, dan status kondisi koleksi.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 3: MANAJEMEN MASTER DATA KOLEKSI (ADMINISTRATOR)</div>
    <img src="${images.adminDataKoleksi}" class="screenshot-img" alt="Data Koleksi Administrator">
    <div class="screenshot-caption">
        Tabel master data koleksi dengan tombol "Tambah Data Koleksi", "Import CSV", filter multi-parameter, tab status registrasi, dan menu tindakan langsung pada setiap baris data.
    </div>
</div>

<div class="page-break"></div>
<h2>2.2 Peran: Petugas Data Entry <span class="role-header-badge">Tahap 1: Registrasi Data</span></h2>
<p>
    <strong>Petugas Data Entry</strong> bertanggung jawab melakukan inventarisasi awal benda koleksi geologi ke dalam basis data sistem, baik melalui pengisian formulir terpandu (<em>Form Wizard</em> 4 langkah) maupun unggah berkas massal (<em>Import CSV</em>).
</p>
<h3>Karakteristik & Batasan Hak Akses:</h3>
<ul>
    <li><strong>Visibilitas Data Terisolasi</strong>: Petugas Data Entry hanya dapat melihat dan mengelola data yang dibuat oleh akunnya sendiri (<em>created_by = user.id</em>).</li>
    <li><strong>Kontrol Status Draft</strong>: Data yang baru dibuat dapat disimpan sebagai <em>Draft</em> pribadi. Selama berstatus Draft, data dapat disunting sewaktu-waktu.</li>
    <li><strong>Penerusan ke Kurator</strong>: Begitu formulir selesai dan tombol <strong>"Simpan & Teruskan ke Kurator"</strong> diklik, status data berubah menjadi <code>kurator</code> dan data berubah menjadi <em>read-only</em> bagi Petugas Data Entry.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 4: TABEL ANTRIAN PETUGAS DATA ENTRY</div>
    <img src="${images.dataentryAntrian}" class="screenshot-img" alt="Antrian Data Entry">
    <div class="screenshot-caption">
        Antarmuka Data Entry dilengkapi tab navigasi: "Draft" (data yang sedang dikerjakan), "Terkirim / Dalam Proses" (data yang telah diserahkan ke Kurator), dan "Semua".
    </div>
</div>

<h3>Langkah Penginputan Koleksi Baru (Wizard Form):</h3>
<ol>
    <li>Buka menu <strong>Master Data → Data Koleksi</strong>, lalu klik tombol biru <strong>"Tambah Data Koleksi"</strong>.</li>
    <li><strong>Langkah 1 (Identitas Koleksi)</strong>: Pilih Kelompok Koleksi, Jenis, dan Sub Jenis. Masukkan Nama Koleksi, Nama Formasi, Satuan Batuan, Umur Geologi, dan deskripsi fisik.</li>
    <li><strong>Langkah 2 (Lokasi Penemuan)</strong>: Masukkan koordinat (Latitude/Longitude), Provinsi, Kabupaten/Kota, Kecamatan, dan nama lokasi lapangan.</li>
    <li><strong>Langkah 3 (Penyimpanan)</strong>: Pilih Lantai Gedung, Ruang Penyimpanan, Kode Rak/Laci, dan status kondisi fisik koleksi.</li>
    <li><strong>Langkah 4 (Foto & Dokumen)</strong>: Unggah foto spesimen resolusi tinggi dan dokumen pendukung (laporan lapangan/hasil lab).</li>
    <li>Klik <strong>"Draft"</strong> untuk menyimpan sementara, atau klik <strong>"Simpan & Teruskan ke Kurator"</strong> untuk menyerahkan spesimen ke meja Kurator.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 5: FORM WIZARD PEREKAMAN KOLEKSI (LANGKAH 1)</div>
    <img src="${images.dataentryWizard1}" class="screenshot-img" alt="Wizard Step 1">
    <div class="screenshot-caption">
        Formulir langkah 1 mengunci atribut klasifikasi geologi dasar, nama spesimen, kode lapangan, dan determinasi awal.
    </div>
</div>

<div class="page-break"></div>
<h2>2.3 Peran: Kurator <span class="role-header-badge">Tahap 2: Kurasi Ilmiah</span></h2>
<p>
    <strong>Kurator</strong> memegang peranan penting dalam validasi keilmuan, penelaahan taksonomi/litologi, serta pengayaan informasi geologi spesimen yang telah didaftarkan oleh Petugas Data Entry.
</p>
<h3>Kewenangan & Alur Kerja Kurator:</h3>
<ul>
    <li>Melihat daftar spesimen yang berstatus <code>kurator</code> dan <code>dikembalikan_ke_kurator</code> sesuai cakupan kelompok koleksi penugasannya.</li>
    <li>Melakukan pemeriksaan fisik spesimen, mencocokkan ciri diagnostik mineral/batuan/fosil, serta mengoreksi penamaan stratigrafi.</li>
    <li>Menambahkan catatan kuratorial dan keterangan hasil uji laboratorium jika tersedia.</li>
    <li>Setelah data dinyatakan lengkap dan akurat, Kurator mengklik tombol <strong>"Teruskan ke Verifikator"</strong>.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 6: ANTRIAN KURASI KOLEKSI</div>
    <img src="${images.kuratorAntrian}" class="screenshot-img" alt="Antrian Kurasi">
    <div class="screenshot-caption">
        Antrian Kurator menampilkan tab "Menunggu Kurator", "Terkirim ke Verifikator", dan "Dikembalikan ke Kurator" (jika Verifikator meminta perbaikan).
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 7: HALAMAN KURASI & TOMBOL TINDAKAN WORKFLOW</div>
    <img src="${images.kuratorDetail}" class="screenshot-img" alt="Detail Kurasi">
    <div class="screenshot-caption">
        Pada bagian atas formulir kurasi tersedia tombol aksi alur kerja untuk mengirim data secara langsung ke tahap verifikasi.
    </div>
</div>

<div class="page-break"></div>
<h2>2.4 Peran: Verifikator <span class="role-header-badge">Tahap 3: Verifikasi Spesialisasi</span></h2>
<p>
    <strong>Verifikator</strong> bertindak sebagai penilai kesesuaian data koleksi berdasarkan kepakaran spesifik geologi (misalnya spesialis Batuan & Mineral, spesialis Vertebrata, atau spesialis Paleobotani).
</p>
<h3>Aturan Scope Spesialisasi & Tindakan Verifikasi:</h3>
<ul>
    <li><strong>Penyaringan Scope Otomatis</strong>: Verifikator hanya dapat melihat data spesimen yang kelompok atau jenis koleksinya sesuai dengan surat tugas yang dikonfigurasikan Administrator. Contoh: Verifikator Batuan tidak akan melihat data fosil vertebrata.</li>
    <li><strong>Pilihan Keputusan Verifikasi</strong>:
        <ol>
            <li><strong>Teruskan ke Registrar (Hijau)</strong>: Dipilih apabila seluruh parameter geologi, koordinat lokasi, dan foto telah memenuhi standar museum. Data berpindah ke status <code>registrar</code>.</li>
            <li><strong>Kembalikan ke Kurator (Merah)</strong>: Dipilih jika terdapat ketidaksesuaian determinasi atau dokumen yang kurang lengkap. Sistem akan memunculkan jendela modal untuk menuliskan <em>Alasan Pengembalian</em> secara wajib.</li>
        </ol>
    </li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 8: ANTRIAN VERIFIKASI BATUAN & MINERAL</div>
    <img src="${images.verifikatorAntrian}" class="screenshot-img" alt="Antrian Verifikator">
    <div class="screenshot-caption">
        Antrian verifikator tersaring otomatis hanya menampilkan kelompok Batuan & Mineral sesuai scope akun.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 9: TINDAKAN VERIFIKASI DATA KOLEKSI</div>
    <img src="${images.verifikatorDetail}" class="screenshot-img" alt="Detail Verifikasi">
    <div class="screenshot-caption">
        Tampilan verifikasi data dengan tombol aksi keputusan. Setiap keputusan pengembalian akan tercatat pada riwayat alur kerja (workflow history).
    </div>
</div>

<div class="page-break"></div>
<h2>2.5 Peran: Registrar <span class="role-header-badge">Tahap 4: Pengesahan & Penerbitan Nomor</span></h2>
<p>
    <strong>Registrar</strong> adalah pejabat berwenang yang melakukan pemeriksaan administratif legalitas dan secara resmi menerbitkan <strong>Nomor Registrasi</strong> dan <strong>Nomor Inventaris</strong> nasional bagi koleksi Museum Geologi.
</p>
<h3>Alur Pengesahan Resmi:</h3>
<ul>
    <li>Membuka antrian spesimen berstatus <code>registrar</code>.</li>
    <li>Menelaah kelengkapan dari hulu ke hilir (catatan data entry, kurator, dan verifikator).</li>
    <li><strong>Approve & Terbitkan Nomor</strong>: Mengklik tombol persetujuan hijau. Sistem secara otomatis menjalankan algoritma pembuatan nomor registrasi baku dan nomor inventaris berdasarkan format klasifikasi resmi museum. Status data berubah menjadi <code>selesai</code>.</li>
    <li><strong>Kembalikan ke Verifikator</strong>: Apabila terdapat keraguan administratif, Registrar dapat mengembalikan data ke Verifikator untuk peninjauan ulang (tidak dapat langsung melompati ke Kurator).</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 10: ANTRIAN PENETAPAN REGISTRAR</div>
    <img src="${images.registrarAntrian}" class="screenshot-img" alt="Antrian Registrar">
    <div class="screenshot-caption">
        Daftar koleksi yang siap disahkan oleh Registrar. Tab menampilkan status "Menunggu Registrar" dan "Selesai".
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 11: HALAMAN DETAIL PENGESAHAN REGISTRAR</div>
    <img src="${images.registrarDetail}" class="screenshot-img" alt="Pengesahan Registrar">
    <div class="screenshot-caption">
        Tombol pengesahan resmi di bilah atas. Setelah disahkan, spesimen secara otomatis dipublikasikan ke katalog publik portal KaGeo.
    </div>
</div>

<div class="page-break"></div>
<h2>2.6 Peran: Admin BMN <span class="role-header-badge">Penetapan NUP BMN</span></h2>
<p>
    <strong>Admin BMN (Barang Milik Negara)</strong> bertugas menghubungkan nomor identitas koleksi geologi museum dengan Sistem Informasi Manajemen Aset Negara melalui perekaman Nomor Urut Pendaftaran (NUP) BMN.
</p>
<h3>Tata Cara Pengisian NUP BMN:</h3>
<ul>
    <li>Admin BMN mengakses menu khusus: <strong>Penetapan NUP BMN</strong> (seluruh menu lain disembunyikan demi efisiensi).</li>
    <li>Tabel menampilkan hanya koleksi yang telah berstatus <code>selesai</code> (telah disahkan oleh Registrar).</li>
    <li>Tersedia dua tab utama: <strong>"Belum Ditetapkan NUP"</strong> dan <strong>"Sudah Ditetapkan NUP"</strong>.</li>
    <li><strong>Pengisian Langsung (Inline Editing)</strong>: Petugas tidak perlu membuka form edit terpisah. Cukup klik pada kolom input NUP BMN di tabel, ketikkan nomor NUP, lalu tekan tombol <em>Enter</em> atau pindah baris untuk menyimpan secara otomatis.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 12: MODUL PENETAPAN NUP BMN (INLINE EDITING)</div>
    <img src="${images.adminbmnPenetapan}" class="screenshot-img" alt="Penetapan NUP BMN">
    <div class="screenshot-caption">
        Modul Penetapan NUP BMN memungkinkan pengisian NUP secara cepat dan instan langsung pada kolom tabel tanpa perlu membuka halaman baru.
    </div>
</div>

<div class="page-break"></div>
<h2>2.7 Peran: Manajemen <span class="role-header-badge">Monitoring & Analisis Eksekutif</span></h2>
<p>
    <strong>Manajemen</strong> (Kepala Museum, Koordinator, Subkoordinator) memiliki hak akses pemantauan (<em>read-only</em>) untuk mengevaluasi kinerja operasional registrasi koleksi dan pergerakan spesimen geologi secara komprehensif.
</p>
<h3>Fitur Khusus Peran Manajemen:</h3>
<ul>
    <li><strong>Pengalihan Otomatis</strong>: Saat pengguna dengan peran Manajemen masuk ke panel admin, sistem secara otomatis mengarahkannya langsung ke halaman <strong>Laporan Input Koleksi</strong> (<code>/admin/laporan-koleksi</code>).</li>
    <li><strong>Filter Periode Waktu Fleksibel</strong>: Dilengkapi pintasan cepat tanggal: <em>Hari Ini, Minggu Ini, Bulan Ini, Bulan Lalu,</em> dan <em>Tahun Ini</em>, serta pemilihan rentang tanggal manual.</li>
    <li><strong>Visualisasi Grafik Interaktif</strong>:
        <ul>
            <li>Kartu statistik: Total Koleksi Terdaftar, Koleksi Menunggu Verifikasi, dan Koleksi Selesai.</li>
            <li>Grafik Tren Registrasi Harian/Bulanan.</li>
            <li>Grafik Progres Capaian per Petugas Data Entry.</li>
            <li>Grafik Distribusi per Kelompok Koleksi.</li>
        </ul>
    </li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 13: LAPORAN INPUT KOLEKSI — STATISTIK & TREN (MANAJEMEN)</div>
    <img src="${images.manajemenLaporanAtas}" class="screenshot-img" alt="Laporan Manajemen Atas">
    <div class="screenshot-caption">
        Bilah filter periode laporan, ringkasan kartu status registrasi, dan grafik tren pendaftaran koleksi.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 14: LAPORAN PROGRES PETUGAS & KELOMPOK KOLEKSI</div>
    <img src="${images.manajemenLaporanGrafik}" class="screenshot-img" alt="Laporan Manajemen Bawah">
    <div class="screenshot-caption">
        Grafik komparasi kontribusi per petugas, distribusi kelompok koleksi, serta tabel rincian data yang siap diekspor ke format dokumen resmi.
    </div>
</div>

<div class="page-break"></div>
<h2>2.8 Peran: Auditor <span class="role-header-badge">Pengawasan & Audit Trail</span></h2>
<p>
    <strong>Auditor</strong> (Inspektorat Jenderal / Tim Kepatuhan Internal) bertugas memeriksa integritas data, kepatuhan prosedur operasional, dan mencegah manipulasi data melalui modul <strong>Activity Log</strong>.
</p>
<h3>Mekanisme Pengawasan Auditor:</h3>
<ul>
    <li>Saat login, Auditor secara otomatis diarahkan ke menu <strong>Activity Log</strong>. Semua menu operasional data di luar log disembunyikan.</li>
    <li>Setiap aksi penting di sistem (pembuatan data, pengubahan nilai kolom, penghapusan, perubahan status workflow, login/logout) dicatat otomatis oleh sistem dengan atribut:
        <ol>
            <li><strong>Nama Kejadian (Event)</strong>: <code>created</code>, <code>updated</code>, <code>deleted</code>.</li>
            <li><strong>Subjek & Model</strong>: Data Koleksi, Storage, User, dll.</li>
            <li><strong>Pelaksana (Causer)</strong>: Nama dan email pengguna pelaksana aksi.</li>
            <li><strong>Waktu Kejadian (Timestamp)</strong>: Waktu presisi tercatat server.</li>
            <li><strong>Nilai Perubahan (Old vs New Values)</strong>: Rekaman nilai sebelum dan sesudah perubahan dilakukan.</li>
        </ol>
    </li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 15: MODUL ACTIVITY LOG (AUDIT TRAIL)</div>
    <img src="${images.auditorActivityLog}" class="screenshot-img" alt="Activity Log Auditor">
    <div class="screenshot-caption">
        Rekaman audit trail terperinci yang mencatat seluruh riwayat modifikasi data koleksi dan penanggung jawabnya secara permanen.
    </div>
</div>

<div class="page-break"></div>
<h2>2.9 Peran: Peminjam & Pengunjung Publik <span class="role-header-badge">Katalog Publik & Frontend</span></h2>
<p>
    Sistem KaGeo menyediakan portal publik yang dapat diakses oleh peneliti, mahasiswa, akademisi, dan masyarakat umum untuk mengeksplorasi khazanah kekayaan geologi Indonesia serta melakukan pengajuan peminjaman koleksi secara digital.
</p>
<h3>Hak Akses Pengunjung vs. Peminjam Terdaftar:</h3>
<ul>
    <li><strong>Pengunjung Umum (Guest / Tanpa Login)</strong>: Dapat menjelajahi seluruh katalog koleksi yang telah disahkan Registrar (berstatus <code>selesai</code>), memanfaatkan fitur pencarian komprehensif, dan membaca deskripsi ilmiah serta litologi spesimen.</li>
    <li><strong>Peminjam Terdaftar (Peneliti / Instansi Terverifikasi)</strong>: Pengguna terautentikasi dengan peran <code>Peminjam</code> dapat memilih spesimen berstatus <em>Tersimpan</em>, memasukkannya ke dalam <strong>Keranjang Koleksi</strong>, dan mengajukan permohonan peminjaman daring dengan mengunggah identitas diri serta surat dinas resmi.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 16: BERANDA UTAMA PORTAL PUBLIK KAGEO</div>
    <img src="${images.frontendHome}" class="screenshot-img" alt="Beranda Publik">
    <div class="screenshot-caption">
        Halaman muka portal publik KaGeo menampilkan ringkasan koleksi unggulan, statistik digitalisasi geologi, dan modul pencarian cepat.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 1: Eksplorasi & Penyaringan Spesimen pada Katalog Publik (/koleksi)</h3>
<p>
    Calon peminjam dapat mengakses katalog spesimen melalui menu navigasi <strong>Koleksi</strong>. Pada halaman ini, sistem menyediakan fitur penyaringan dinamis:
</p>
<ul>
    <li><strong>Pencarian Kata Kunci</strong>: Memudahkan penemuan spesimen berdasarkan nama ilmiah, nomor inventaris, atau lokasi temuan geografi.</li>
    <li><strong>Filter Kelompok Koleksi</strong>: Memilih kategori spesifik antara Batuan, Fosil, Mineral, atau Bencana & Manfaat Geologi.</li>
    <li><strong>Status Ketersediaan Koleksi</strong>: Mengidentifikasi spesimen yang berkondisi <em>Tersimpan</em> dan siap dipinjamkan untuk kepentingan analisis ilmiah.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 17: KATALOG EKSPLORASI KOLEKSI GEOLOGI</div>
    <img src="${images.frontendKoleksi}" class="screenshot-img" alt="Katalog Publik">
    <div class="screenshot-caption">
        Katalog interaktif publik yang menampilkan kartu spesimen geologi lengkap dengan foto spesimen resolusi tinggi dan filter klasifikasi.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 2: Menelaah Rincian Ilmiah & Spesifikasi Spesimen (/koleksi/{uuid})</h3>
<p>
    Dengan memilih kartu koleksi, peminjam akan diarahkan ke halaman rincian spesimen. Di halaman ini disajikan data geologi terstruktur:
</p>
<ol>
    <li><strong>Informasi Klasifikasi & Taksonomi</strong>: Kelompok koleksi, jenis koleksi, nama formasi batuan/fosil, serta umur geologi (kala/zaman penemuan).</li>
    <li><strong>Identitas Resmi Museum</strong>: Nomor Registrasi unik dan Nomor Inventaris resmi yang diterbitkan oleh Registrar Museum Geologi.</li>
    <li><strong>Deskripsi Fisik & Litologi</strong>: Karakteristik visual, warna, tekstur, struktur kristal/mineral, dan koordinat temuan geografis.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 18: HALAMAN RINCIAN KOLEKSI & SPESIFIKASI ILMIAH</div>
    <img src="${images.frontendDetail}" class="screenshot-img" alt="Detail Koleksi Publik">
    <div class="screenshot-caption">
        Rincian lengkap koleksi menampilkan foto spesimen geologi, metadata klasifikasi litologi/taksonomi, dan deskripsi ilmiah komprehensif.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 3: Menambahkan Spesimen ke Keranjang Peminjaman</h3>
<p>
    Bagi pengguna yang telah masuk (<em>logged in</em>) sebagai akun <strong>Peminjam</strong>, sistem menampilkan tombol interaktif <strong>"Pinjam Koleksi"</strong> pada panel spesimen:
</p>
<ul>
    <li><strong>Otorisasi Pengguna</strong>: Tombol pinjam hanya aktif bagi pengguna dengan peran <code>Peminjam</code>. Pengunjung non-login akan diminta masuk terlebih dahulu ke akun terverifikasi.</li>
    <li><strong>Penyimpanan ke Sesi Keranjang</strong>: Mengklik tombol <strong>"Pinjam Koleksi"</strong> akan langsung mendaftarkan spesimen ke keranjang peminjaman pengguna secara <em>real-time</em> (komponen Livewire).</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 19: TOMBOL PENGAJUAN PINJAM PADA DETAIL SPESIMEN</div>
    <img src="${images.frontendTombolPinjam}" class="screenshot-img" alt="Tombol Pinjam Koleksi">
    <div class="screenshot-caption">
        Tombol aksi "Pinjam Koleksi" yang aktif pada akun peminjam terverifikasi untuk menambahkan spesimen terpilih ke keranjang peminjaman.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 4: Memeriksa Keranjang Peminjaman Koleksi (/cart)</h3>
<p>
    Setelah spesimen dimasukkan ke dalam keranjang, peminjam dapat mengakses menu keranjang di bilah navigasi atas (URL: <code>/kageo/cart</code>) untuk meninjau daftar koleksi yang akan dipinjam:
</p>
<ul>
    <li><strong>Daftar Spesimen Dipilih</strong>: Menampilkan foto spesimen, nama ilmiah, nomor inventaris, dan kelompok koleksi terkait.</li>
    <li><strong>Pengaturan Kuantitas</strong>: Menyesuaikan jumlah sampel yang diajukan sesuai kebutuhan riset laboratorium.</li>
    <li><strong>Tombol Hapus Item</strong>: Menghapus spesimen dari keranjang jika terjadi kekeliruan pemilihan.</li>
    <li><strong>Tombol "Lanjutkan ke Pengajuan"</strong>: Tombol navigasi menuju halaman formulir administrasi checkout dan pengunggahan berkas legalitas.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 20: DAFTAR KERANJANG PEMINJAMAN KOLEKSI</div>
    <img src="${images.frontendCart}" class="screenshot-img" alt="Keranjang Koleksi">
    <div class="screenshot-caption">
        Tampilan keranjang koleksi peminjam yang merangkum daftar spesimen terpilih sebelum melangkah ke proses checkout administrasi.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 5: Formulir Checkout & Pengunggahan Berkas Permohonan (/checkout)</h3>
<p>
    Halaman formulir checkout (URL: <code>/kageo/checkout</code>) wajib diisi peminjam untuk memenuhi ketentuan pertanggungjawaban Barang Milik Negara (BMN):
</p>
<ol>
    <li><strong>Nomor Peminjaman Otomatis</strong>: Sistem menerbitkan kode referensi permohonan berformat standar <code>LOAN/YYYYMM/XXXX</code>.</li>
    <li><strong>Rentang Waktu Peminjaman</strong>: Mengisi tanggal mulai peminjaman dan estimasi tanggal pengembalian melalui pemilih kalender interaktif.</li>
    <li><strong>Lokasi Peminjaman / Penggunaan</strong>: Menjelaskan alamat spesifik laboratorium, ruang penelitian, atau galeri pameran tempat spesimen akan digunakan.</li>
    <li><strong>Unggah Kartu Identitas (KTP / Paspor)</strong>: Berkas foto identitas resmi penanggung jawab permohonan (format JPG/PNG).</li>
    <li><strong>Unggah Surat Permohonan Resmi (PDF)</strong>: Surat dinas resmi bertandatangan pimpinan instansi / dekan universitas berkop resmi yang menerangkan maksud dan tujuan peminjaman.</li>
    <li><strong>Tombol "Ajukan Peminjaman"</strong>: Mengirimkan berkas permohonan ke sistem. Transaksi langsung berstatus <code>menunggu_persetujuan</code> pada antrian admin.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 21: FORMULIR CHECKOUT PENGAJUAN PEMINJAMAN DARING</div>
    <img src="${images.frontendCheckout}" class="screenshot-img" alt="Checkout Peminjaman">
    <div class="screenshot-caption">
        Formulir checkout peminjaman koleksi daring dengan input tanggal, lokasi pemakaian, dan pengunggahan berkas KTP serta surat pengantar dinas.
    </div>
</div>

<div class="page-break"></div>

<h3>Langkah 6: Verifikasi Dokumen, Serah Terima Fisik (BAST), & Pengembalian</h3>
<p>
    Setelah pengajuan daring dikirimkan, proses berlanjut ke tahap verifikasi fisik dan hukum oleh pihak Museum Geologi:
</p>
<ol>
    <li><strong>Verifikasi Dokumen oleh Admin</strong>: Tim pengelola memeriksa keabsahan surat dinas, identitas, dan ketersediaan fisik spesimen di rak penyimpanan. Jika lolos, status permohonan disetujui.</li>
    <li><strong>Penyerahan Fisik & BAST</strong>: Peminjam mendatangi Museum Geologi untuk memeriksa kondisi awal spesimen bersama Kurator dan menandatangani Berita Acara Serah Terima (BAST). Status spesimen di database berubah menjadi <code>Dipinjam</code>.</li>
    <li><strong>Pengembalian & Uji Kondisi Fisik</strong>: Selesai masa penelitian, spesimen diserahkan kembali ke museum. Petugas memeriksa kondisi spesimen (kategori: Baik / Rusak Ringan / Hilang / Berkurang) dan mencatat transaksi pengembalian. Spesimen kembali berstatus <code>Tersimpan</code>.</li>
</ol>

<div class="alert alert-warning">
    <strong>Kewajiban Peminjam:</strong> Seluruh benda koleksi geologi merupakan aset cagar budaya dan BMN yang dilindungi undang-undang. Kerusakan, perubahan bentuk tanpa izin kuratorial (analisis destruktif), atau keterlambatan pengembalian akan dikenakan sanksi administratif dan ganti rugi sesuai ketentuan Museum Geologi Bandung.
</div>

<!-- BAGIAN 3: PANDUAN PER MODUL -->
<div class="page-break"></div>
<h1>3. Panduan Pengoperasian Per Modul Sistem</h1>

<p>
    Bagian ini menyajikan panduan teknis operasional untuk masing-masing modul fungsional yang ada di dalam aplikasi KaGeo.
</p>

<h2>3.1 Modul Klasifikasi Koleksi Geologi</h2>
<p>
    Modul Klasifikasi Geologi digunakan untuk mengelola taksonomi dan hierarki benda koleksi Museum Geologi, yang terbagi dalam tiga tingkatan:
</p>
<ol>
    <li><strong>Kelompok Koleksi</strong>: Entitas induk utama, terdiri atas Batuan & Mineral, Fosil Vertebrata, Fosil Invertebrata, Mikrofosil, Paleobotani, serta Manfaat & Bencana Geologi.</li>
    <li><strong>Jenis Koleksi</strong>: Turunan spesifik dari kelompok koleksi (misal: Batuan Beku, Batuan Sedimen, Batuan Metamorf, Moluska, Foraminifera).</li>
    <li><strong>Sub Jenis Koleksi</strong>: Variasi atau klasifikasi detail di bawah jenis koleksi.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 22: MODUL MASTER KELOMPOK KOLEKSI</div>
    <img src="${images.adminKelompok}" class="screenshot-img" alt="Kelompok Koleksi">
    <div class="screenshot-caption">
        Daftar kelompok koleksi geologi lengkap dengan kode referensi dan jumlah jenis koleksi terkait.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 23: MODUL MASTER JENIS KOLEKSI</div>
    <img src="${images.adminJenis}" class="screenshot-img" alt="Jenis Koleksi">
    <div class="screenshot-caption">
        Daftar jenis koleksi geologi yang terhubung secara relasional ke kelompok koleksi induk.
    </div>
</div>

<div class="page-break"></div>
<h2>3.2 Modul Penyimpanan (Storage Location) & Visual Layout Denah</h2>
<p>
    Modul Penyimpanan mengelola tata letak fisik spesimen di gedung penyimpanan Museum Geologi guna memastikan kemudahan temu-kembali (<em>retrieval</em>) fisik koleksi.
</p>
<h3>Komponen Modul Penyimpanan:</h3>
<ul>
    <li><strong>Data Lantai</strong>: Mengarsipkan informasi lantai gedung penyimpanan (misal: Lantai 1 Basement, Lantai 2 Sayap Timur).</li>
    <li><strong>Data Storage</strong>: Mendefinisikan kode rak, lemari, laci, dan kapasitas penyimpanan.</li>
    <li><strong>Visual Layout Storage (Denah Rak)</strong>: Menampilkan peta denah visual posisi rak dalam ruangan, memudahkan kurator dan petugas konservasi menemukan lokasi fisik spesimen secara presisi.</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 24: VISUAL LAYOUT DENAH RAK PENYIMPANAN</div>
    <img src="${images.adminStorageDenah}" class="screenshot-img" alt="Visual Storage Layout">
    <div class="screenshot-caption">
        Visualisasi denah interaktif rak penyimpanan koleksi per lantai gedung.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 25: MANAJEMEN DATA STORAGE & RAK</div>
    <img src="${images.adminDataStorage}" class="screenshot-img" alt="Data Storage">
    <div class="screenshot-caption">
        Tabel master storage berisi kode ruangan, nomor rak/laci, kapasitas maksimal, dan jumlah spesimen tersimpan saat ini.
    </div>
</div>

<div class="page-break"></div>
<h2>3.3 Modul Transaksi Peminjaman & Pengembalian</h2>
<p>
    Modul Transaksi mengelola siklus peredaran benda koleksi geologi yang dipinjam oleh pihak eksternal maupun internal untuk keperluan penelitian, analisis laboratorium, pameran temporer, atau konservasi.
</p>
<h3>Prosedur Pengelolaan Transaksi:</h3>
<ol>
    <li><strong>Verifikasi Permohonan Peminjaman</strong>: Admin memeriksa pengajuan peminjaman di menu <em>Data Peminjaman</em>, meneliti surat permohonan, tujuan peminjaman, serta estimasi tanggal pengembalian.</li>
    <li><strong>Persetujuan & Pengeluaran Koleksi</strong>: Mengubah status menjadi <code>Disetujui</code>. Spesimen fisik diserahkan dengan bukti berita acara serah terima.</li>
    <li><strong>Pencatatan Pengembalian</strong>: Saat spesimen kembali, petugas membuka menu <em>Data Pengembalian</em>, memeriksa kondisi fisik koleksi (Baik / Rusak Ringan / Hilang / Berkurang), dan mencatat berita acara pengembalian.</li>
</ol>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 26: MODUL TRANSAKSI PEMINJAMAN KOLEKSI</div>
    <img src="${images.adminPeminjaman}" class="screenshot-img" alt="Data Peminjaman">
    <div class="screenshot-caption">
        Daftar transaksi peminjaman mencakup kode transaksi, nama instansi peminjam, tanggal pinjam, batas kembali, dan status verifikasi.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 27: MODUL TRANSAKSI PENGEMBALIAN KOLEKSI</div>
    <img src="${images.adminPengembalian}" class="screenshot-img" alt="Data Pengembalian">
    <div class="screenshot-caption">
        Tabel pengembalian koleksi yang mencatat tanggal kembali aktual, kondisi spesimen, dan kelengkapan administrasi pengembalian.
    </div>
</div>

<div class="page-break"></div>
<h2>3.4 Modul Manajemen Pengguna & Hak Akses (Shield)</h2>
<p>
    Keamanan dan integritas data KaGeo dikelola secara ketat melalui modul Manajemen Pengguna dan Role-Based Access Control (RBAC) berbasis paket Filament Shield.
</p>
<h3>Konfigurasi Scope Spesialisasi Koleksi:</h3>
<p>
    Administrator menetapkan <strong>Scope Koleksi</strong> pada profil Kurator dan Verifikator. Scope ini menentukan data apa saja yang diizinkan tampil di antrian petugas tersebut:
</p>
<ul>
    <li><strong>Scope Kelompok Saja</strong>: Menugaskan pengguna untuk menangani seluruh jenis dalam kelompok tersebut (misal: Kelompok Batuan & Mineral).</li>
    <li><strong>Scope Jenis Spesifik</strong>: Mengkhususkan pengguna pada satu atau beberapa jenis koleksi tertentu (misal: hanya Vertebrata atau hanya Paleobotani).</li>
</ul>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 28: MODUL MANAJEMEN PENGGUNA (DATA USERS)</div>
    <img src="${images.adminUsers}" class="screenshot-img" alt="Manajemen User">
    <div class="screenshot-caption">
        Daftar pengguna terdaftar lengkap dengan badge peran, NIP, asal instansi, status verifikasi, dan scope penugasan geologi.
    </div>
</div>

<div class="screenshot-card">
    <div class="screenshot-header">GAMBAR 29: PENGATURAN ROLES & PERMISSIONS (SHIELD)</div>
    <img src="${images.adminRoles}" class="screenshot-img" alt="Roles Shield">
    <div class="screenshot-caption">
        Matriks izin akses (permissions) per peran untuk setiap tombol aksi dan modul di aplikasi KaGeo.
    </div>
</div>
    </div>
</div>

<div class="page-break"></div>
<h1>4. Matriks Hak Akses & Fitur Menu Antar Peran</h1>

<div style="page-break-inside: avoid;">
<table class="data-table">
    <thead>
        <tr>
            <th>Modul / Fitur Aplikasi</th>
            <th>Admin</th>
            <th>Data Entry</th>
            <th>Kurator</th>
            <th>Verifikator</th>
            <th>Registrar</th>
            <th>Admin BMN</th>
            <th>Manajemen</th>
            <th>Auditor</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Dashboard Statistik</strong></td>
            <td>✅ Full</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Input Koleksi Baru (Wizard)</strong></td>
            <td>✅</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Import Data CSV</strong></td>
            <td>✅</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Simpan Draft Pribadi</strong></td>
            <td>✅</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Teruskan ke Kurator</strong></td>
            <td>✅</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Teruskan ke Verifikator</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Teruskan ke Registrar</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Kembalikan ke Kurator</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Approve & Terbitkan Nomor</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Kembalikan ke Verifikator</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Penetapan NUP BMN</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅ Inline</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Laporan Input Koleksi</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅ Full</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Storage Location & Denah</strong></td>
            <td>✅ Full</td>
            <td>Read</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Transaksi Peminjaman</strong></td>
            <td>✅ Full</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>User Management & Scope</strong></td>
            <td>✅ Full</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
        </tr>
        <tr>
            <td><strong>Activity Log (Audit Trail)</strong></td>
            <td>✅</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>❌</td>
            <td>✅ Full</td>
        </tr>
    </tbody>
</table>

<div class="alert alert-success">
    <strong>Kesimpulan Keamanan:</strong> Seluruh pembatasan hak akses dieksekusi secara ketat baik di level navigasi menu sidebar (antarmuka), otorisasi kebijakan Model (<em>Model Policies</em>), otorisasi Livewire Component, maupun query database (<em>Eloquent Scope</em>), sehingga menjamin data tidak dapat ditembus oleh pengguna yang tidak berhak.
</div>
</div>

<div class="page-break"></div>
<h1>5. Tanya Jawab (FAQ) & Penyelesaian Masalah (Troubleshooting)</h1>

<h3>1. Mengapa setelah login sebagai Petugas Data Entry, data koleksi yang lain tidak muncul?</h3>
<p>
    Hal tersebut merupakan rancangan standar keamanan sistem. Petugas Data Entry hanya diizinkan melihat spesimen yang diinput oleh dirinya sendiri (<em>created_by</em>). Data yang telah dikirim ke Kurator akan berpindah ke tab <em>"Terkirim / Dalam Proses"</em> dan berubah menjadi <em>read-only</em>.
</p>

<h3>2. Mengapa Verifikator tidak melihat beberapa koleksi yang ada di antrian?</h3>
<p>
    Akun Verifikator disaring secara otomatis berdasarkan <strong>Scope Spesialisasi Geologi</strong> yang ditentukan oleh Administrator (tabel <code>user_collection_scopes</code>). Pastikan spesimen yang dimaksud sesuai dengan kelompok atau jenis koleksi yang ditugaskan kepada Verifikator tersebut.
</p>

<h3>3. Bagaimana cara memperbaiki data koleksi yang keliru setelah disahkan Registrar?</h3>
<p>
    Data yang telah diterbitkan Nomor Registrasi dan Nomor Inventaris berstatus <code>selesai</code> terkunci demi kepatuhan registrasi museum. Hanya pengguna dengan peran <strong>Administrator</strong> atau <strong>Super Admin</strong> yang dapat mengedit atau menyesuaikan data tersebut bila terdapat kebutuhan kuratorial khusus.
</p>

<h3>4. Apakah Nomor Registrasi dan Nomor Inventaris dapat dibuat manual?</h3>
<p>
    Tidak. Nomor Registrasi dan Nomor Inventaris di-generate secara otomatis oleh algoritma sistem saat Registrar menekan tombol <strong>"Approve & Terbitkan Nomor"</strong> untuk mencegah duplikasi nomor registrasi ganda atau kesalahan pengetikan format kode.
</p>

<h3>5. Apa yang harus dilakukan bila kode OTP 6-Digit tidak masuk ke email?</h3>
<p>
    Pastikan email yang didaftarkan aktif di domain resmi Kementerian ESDM. Periksa folder <em>Spam / Junk</em>. Jika masih terkendala, hubungi Administrator sistem atau Administrator Jaringan ESDM untuk memverifikasi jalur relay SMTP dan izin IP gateway.
</p>

<div style="margin-top: 50px; text-align: center; border-top: 1px solid #cbd5e1; padding-top: 20px;">
    <p style="font-weight: 700; color: #1e3a8a; font-size: 11pt;">TIM PENGEMBANG SISTEM INFORMASI MANAJEMEN KOLEKSI MUSEUM GEOLOGI (KAGEO)</p>
    <p style="color: #64748b; font-size: 9pt;">Museum Geologi Bandung — Badan Geologi — Kementerian Energi dan Sumber Daya Mineral</p>
    <p style="color: #94a3b8; font-size: 8.5pt; margin-top: 5px;">Dokumen Panduan Teknis & Pengguna Versi 1.0.0 — Diterbitkan pada November 2026</p>
</div>

</body>
</html>
`;

(async () => {
    console.log("Generating PDF from HTML template...");
    const browser = await puppeteer.launch({
        executablePath: CHROME_PATH,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--headless=new"
        ]
    });

    const page = await browser.newPage();
    await page.setContent(htmlContent, { waitUntil: "networkidle0" });

    await page.pdf({
        path: OUTPUT_PDF,
        format: "A4",
        printBackground: true,
        margin: {
            top: "15mm",
            bottom: "15mm",
            left: "12mm",
            right: "12mm"
        },
        displayHeaderFooter: true,
        headerTemplate: `<div style="font-size: 7.5pt; color: #94a3b8; width: 100%; text-align: right; padding-right: 15mm; font-family: sans-serif;">KaGeo v1.0.0 — Panduan Pengguna Sistem Koleksi Museum Geologi</div>`,
        footerTemplate: `<div style="font-size: 7.5pt; color: #94a3b8; width: 100%; display: flex; justify-content: space-between; padding: 0 15mm; font-family: sans-serif;">
            <span>Kementerian ESDM — Badan Geologi</span>
            <span>Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></span>
        </div>`
    });

    await browser.close();
    console.log(`PDF successfully generated at: ${OUTPUT_PDF}`);
})();

