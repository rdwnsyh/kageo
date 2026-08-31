<?php

namespace App\Services;

use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Models\UmurGeologi;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataKoleksiTemplateService
{
    /**
     * Hasilkan file Excel (.xlsx) yang berisi Sheet 1 (Template Data) dan Sheet 2 (Referensi Dropdown).
     */
    public static function download(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();

        // -------------------------------------------------------------
        // SHEET 1: TEMPLATE DATA KOLEKSI
        // -------------------------------------------------------------
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Template Data Koleksi');

        $headers = [
            'id' => 'ID (Kosongkan utk data baru)',
            'kategori_bmn' => 'Kategori BMN',
            'nup_bmn' => 'NUP BMN',
            'no_registrasi' => 'No Registrasi (Otomatis jika kosong)',
            'no_inventaris' => 'No Inventaris',
            'no_awal' => 'No Awal',
            'satuan' => 'Satuan',
            'kelompok_koleksi_id' => 'Kelompok Koleksi (ID / Nama)',
            'jenis_koleksi_id' => 'Jenis Koleksi (ID / Nama)',
            'sub_jenis_koleksi_id' => 'Sub Jenis Koleksi (ID / Nama)',
            'kode_koleksi' => 'Kode Koleksi',
            'storage_id' => 'Storage / Ruang (ID / Nama)',
            'lantai_id' => 'Lantai (ID / Nama)',
            'no_lajur' => 'No Lajur',
            'no_lemari' => 'No Lemari',
            'no_laci' => 'No Laci',
            'no_slot' => 'No Slot',
            'lokasi' => 'Lokasi',
            'ruang_penyimpanan' => 'Ruang Penyimpanan',
            'kondisi' => 'Kondisi (Pilih Dropdown)',
            'nama_koleksi' => 'Nama Koleksi',
            'deskripsi_koleksi' => 'Deskripsi Koleksi',
            'nama_formasi' => 'Nama Formasi',
            'umur_geologi' => 'Umur Geologi (Teks)',
            'umur_geologi_bawah' => 'Umur Geologi Batas Bawah (ID / Kala)',
            'umur_geologi_atas' => 'Umur Geologi Batas Atas (ID / Kala)',
            'ditemukan' => 'Ditemukan (Pilih Dropdown)',
            'pulau' => 'Pulau',
            'propinsi' => 'Propinsi',
            'kota' => 'Kota',
            'alamat' => 'Alamat',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'elevasi' => 'Elevasi',
            'skala' => 'Skala (Pilih Dropdown)',
            'lembar_peta' => 'Lembar Peta Geologi',
            'cara_perolehan' => 'Cara Perolehan (Pilih Dropdown)',
            'tahun_perolehan' => 'Tahun Perolehan',
            'kolektor' => 'Kolektor',
            'kepemilikan_awal' => 'Kepemilikan Awal',
            'publikasi' => 'Publikasi',
            'url' => 'URL',
            'determinator' => 'Determinator',
            'keterangan' => 'Keterangan',
            'status_koleksi' => 'Status Koleksi (Pilih Dropdown)',
        ];

        // Write headers in row 1
        $colIndex = 1;
        foreach ($headers as $key => $label) {
            $cellCoordinate = static::columnLetter($colIndex) . '1';
            $sheet1->setCellValue($cellCoordinate, $label);
            $colIndex++;
        }

        // Style header row 1
        $totalCols = count($headers);
        $headerRange = 'A1:' . static::columnLetter($totalCols) . '1';
        $sheet1->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F2937'], // Dark slate header
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '374151'],
                ],
            ],
        ]);
        $sheet1->getRowDimension(1)->setRowHeight(36);

        // Add 5 sample rows for user testing and guidance
        $sampleRows = [
            // Row 1 (Baris 2 Excel): Contoh Batuan Beku (Menggunakan Nama Text)
            [
                '', // id (kosongkan)
                'BMN-01', // kategori_bmn
                '1', // nup_bmn
                '', // no_registrasi (otomatis)
                'INV-BT-001', // no_inventaris
                'AWAL-01', // no_awal
                'Spesimen', // satuan
                'Batuan', // kelompok_koleksi (Nama)
                'Batuan Beku', // jenis_koleksi (Nama)
                'Basalt', // sub_jenis_koleksi (Nama)
                'BBK', // kode_koleksi
                'Gudang Utama - Gedung A', // storage (Nama)
                'Lantai 1 Utama', // lantai (Nama)
                '1', // no_lajur
                '2', // no_lemari
                '1', // no_laci
                '3', // no_slot
                'Gedung A, Ruang Koleksi Utama', // lokasi
                'Ruang A1', // ruang_penyimpanan
                'Baik', // kondisi
                'Spesimen Basalt Vesikuler', // nama_koleksi
                'Batuan beku afanitik berstruktur vesikuler berwarna gelap', // deskripsi_koleksi
                'Formasi Andesit Old Andesite', // nama_formasi
                'Pleistosen Bawah - Pleistosen Tengah', // umur_geologi
                'Pleistosen Bawah', // umur_geologi_bawah
                'Pleistosen Tengah', // umur_geologi_atas
                'Dalam Negeri', // ditemukan
                'Jawa', // pulau
                'Jawa Barat', // propinsi
                'Bandung', // kota
                'Jl. Diponegoro No. 57', // alamat
                '-6.9001', // latitude
                '107.6186', // longitude
                '725', // elevasi
                '1:100000', // skala
                '1209-411', // lembar_peta
                'Penyelidikan Geologi', // cara_perolehan
                '2022', // tahun_perolehan
                'Tim Survey Geologi', // kolektor
                'Museum Geologi', // kepemilikan_awal
                'Jurnal Geologi Indonesia 2022', // publikasi
                'https://geologi.esdm.go.id', // url
                'Dr. Geologi', // determinator
                'Kondisi fisik spesimen sangat utuh.', // keterangan
                'Disimpan', // status_koleksi
            ],
            // Row 2 (Baris 3 Excel): Contoh Fosil (Menggunakan Numeric ID Referensi)
            [
                '', // id
                'BMN-FOSIL-02', // kategori_bmn
                '2', // nup_bmn
                '', // no_registrasi (otomatis)
                'INV-FOS-002', // no_inventaris
                'AWAL-02', // no_awal
                'Buah', // satuan
                '2', // kelompok_koleksi (ID: Fosil)
                '4', // jenis_koleksi (ID: Fosil Vertebrata)
                '', // sub_jenis_koleksi
                'FOS', // kode_koleksi
                '1', // storage (ID: Gudang Utama)
                '1', // lantai (ID: Lantai 1 Utama)
                '2', // no_lajur
                '1', // no_lemari
                '3', // no_laci
                '1', // no_slot
                'Ruang Pameran Fosil', // lokasi
                'Ruang Fosil', // ruang_penyimpanan
                'Baik', // kondisi
                'Gigi Molar Elephas maximus', // nama_koleksi
                'Fosil gigi molar gajah purba dalam kondisi baik', // deskripsi_koleksi
                'Formasi Kabuh', // nama_formasi
                'Pleistosen Tengah', // umur_geologi
                'Pleistosen Tengah', // umur_geologi_bawah
                'Pleistosen Tengah', // umur_geologi_atas
                'Dalam Negeri', // ditemukan
                'Jawa', // pulau
                'Jawa Tengah', // propinsi
                'Sragen', // kota
                'Situs Sangiran', // alamat
                '-7.4532', // latitude
                '110.8354', // longitude
                '145', // elevasi
                '1:50000', // skala
                '1408-212', // lembar_peta
                'Ekskavasi', // cara_perolehan
                '2021', // tahun_perolehan
                'Tim Arkeologi & Paleontologi', // kolektor
                'BPCB Jawa Tengah', // kepemilikan_awal
                'Buletin Paleontologi 2021', // publikasi
                '', // url
                'Prof. Paleontologi', // determinator
                'Terawat di dalam etalase khusus', // keterangan
                'Disimpan', // status_koleksi
            ],
            // Row 3 (Baris 4 Excel): Contoh Batuan Sedimen (Batu gamping)
            [
                '', // id
                'BMN-SED-03', // kategori_bmn
                '3', // nup_bmn
                '', // no_registrasi (otomatis)
                'INV-SED-003', // no_inventaris
                'AWAL-03', // no_awal
                'Spesimen', // satuan
                'Batuan', // kelompok_koleksi (Nama)
                'Batuan Sedimen', // jenis_koleksi (Nama)
                'Batu gamping', // sub_jenis_koleksi (Nama)
                'BSD', // kode_koleksi
                'Gudang Penyimpanan B', // storage (Nama)
                'Lantai 1 Gudang B', // lantai (Nama)
                '3', // no_lajur
                '4', // no_lemari
                '2', // no_laci
                '5', // no_slot
                'Gudang B, Seksi Batuan Sedimen', // lokasi
                'Ruang B2', // ruang_penyimpanan
                'Baik', // kondisi
                'Batu Gamping Nummulites', // nama_koleksi
                'Batu gamping kaya fosil foraminifera besar Nummulites', // deskripsi_koleksi
                'Formasi Rajamandala', // nama_formasi
                'Oligosen Atas - Miosen Bawah', // umur_geologi
                'Oligosen Atas', // umur_geologi_bawah
                'Miosen Bawah', // umur_geologi_atas
                'Dalam Negeri', // ditemukan
                'Jawa', // pulau
                'Jawa Barat', // propinsi
                'Padalarang', // kota
                'Kawasan Karst Rajamandala', // alamat
                '-6.8341', // latitude
                '107.4215', // longitude
                '650', // elevasi
                '1:25000', // skala
                '1209-324', // lembar_peta
                'Penyelidikan Geologi', // cara_perolehan
                '2023', // tahun_perolehan
                'Drs. Sudirman', // kolektor
                'Museum Geologi', // kepemilikan_awal
                'Studi Karst Rajamandala', // publikasi
                '', // url
                'Tim Paleontologi', // determinator
                'Sampel batuan intact', // keterangan
                'Disimpan', // status_koleksi
            ],
            // Row 4 (Baris 5 Excel): Contoh Mineral (Kuarsa)
            [
                '', // id
                'BMN-MNR-04', // kategori_bmn
                '4', // nup_bmn
                '', // no_registrasi (otomatis)
                'INV-MNR-004', // no_inventaris
                'AWAL-04', // no_awal
                'Spesimen', // satuan
                'Mineral', // kelompok_koleksi (Nama)
                '', // jenis_koleksi
                '', // sub_jenis_koleksi
                'MNR', // kode_koleksi
                'Gudang Utama - Gedung A', // storage
                'Lantai 2 Utama', // lantai
                '1', // no_lajur
                '5', // no_lemari
                '1', // no_laci
                '2', // no_slot
                'Gedung A, Ruang Mineral', // lokasi
                'Ruang M1', // ruang_penyimpanan
                'Baik', // kondisi
                'Kristal Kuarsa Transparan (Quartz Crystal)', // nama_koleksi
                'Kristal kuarsa prisma heksagonal dengan terminasi sempurna', // deskripsi_koleksi
                'Formasi Pegunungan Selatan', // nama_formasi
                'Miosen Tengah', // umur_geologi
                'Miosen Tengah', // umur_geologi_bawah
                'Miosen Tengah', // umur_geologi_atas
                'Dalam Negeri', // ditemukan
                'Jawa', // pulau
                'Jawa Timur', // propinsi
                'Pacitan', // kota
                'Donorojo', // alamat
                '-8.1254', // latitude
                '111.0214', // longitude
                '320', // elevasi
                '1:50000', // skala
                '1507-112', // lembar_peta
                'Hibah', // cara_perolehan
                '2020', // tahun_perolehan
                'Masyarakat Lokal', // kolektor
                'Koleksi Pribadi', // kepemilikan_awal
                '', // publikasi
                '', // url
                'Dr. Mineralogi', // determinator
                'Kristal sangat bening', // keterangan
                'Disimpan', // status_koleksi
            ],
            // Row 5 (Baris 6 Excel): Contoh Batuan Metamorf (Gneiss)
            [
                '', // id
                'BMN-MTM-05', // kategori_bmn
                '5', // nup_bmn
                '', // no_registrasi (otomatis)
                'INV-MTM-005', // no_inventaris
                'AWAL-05', // no_awal
                'Spesimen', // satuan
                'Batuan', // kelompok_koleksi
                'Batuan Metamorf', // jenis_koleksi
                '', // sub_jenis_koleksi
                'BMT', // kode_koleksi
                'Ruang Konservasi C', // storage
                'Lantai Dasar Ruang C', // lantai
                '2', // no_lajur
                '2', // no_lemari
                '1', // no_laci
                '1', // no_slot
                'Ruang Konservasi C', // lokasi
                'Ruang C1', // ruang_penyimpanan
                'Rusak Ringan', // kondisi
                'Spesimen Gneiss Foliasi', // nama_koleksi
                'Batuan metamorfik derajat tinggi dengan struktur foliasi jelas', // deskripsi_koleksi
                'Kompleks Luk Ulo', // nama_formasi
                'Kapur Atas', // umur_geologi
                'Kapur Atas', // umur_geologi_bawah
                'Kapur Atas', // umur_geologi_atas
                'Dalam Negeri', // ditemukan
                'Jawa', // pulau
                'Jawa Tengah', // propinsi
                'Kebumen', // kota
                'Karangsambung', // alamat
                '-7.5412', // latitude
                '109.6541', // longitude
                '180', // elevasi
                '1:25000', // skala
                '1308-511', // lembar_peta
                'Penyelidikan Geologi', // cara_perolehan
                '2019', // tahun_perolehan
                'Tim Geologi Karangsambung', // kolektor
                'LIPI Karangsambung', // kepemilikan_awal
                'Panduan Ekskursi Karangsambung', // publikasi
                '', // url
                'Tim Petrologi', // determinator
                'Perlu tindakan konservasi ringan pada retakan', // keterangan
                'Dikonservasi/ Diperbaiki', // status_koleksi
            ],
        ];

        $rowIndex = 2;
        foreach ($sampleRows as $sampleRow) {
            $colIndex = 1;
            foreach ($sampleRow as $val) {
                $sheet1->setCellValue(static::columnLetter($colIndex) . $rowIndex, $val);
                $colIndex++;
            }
            $rowIndex++;
        }

        // Style sample rows (Row 2 to 6)
        $sampleRange = 'A2:' . static::columnLetter($totalCols) . '6';
        $sheet1->getStyle($sampleRange)->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '1F2937']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F9FAFB'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E5E7EB'],
                ],
            ],
        ]);

        // Auto size columns for Sheet 1
        for ($i = 1; $i <= $totalCols; $i++) {
            $sheet1->getColumnDimension(static::columnLetter($i))->setWidth(24);
        }

        // -------------------------------------------------------------
        // SHEET 2: REFERENSI DROPDOWN
        // -------------------------------------------------------------
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Referensi Dropdown');

        // Fetch Master Data
        $kelompoks = KelompokKoleksi::all(['id', 'name', 'kategori_bmn']);
        $jenises = JenisKoleksi::with('kelompok_koleksi')->get(['id', 'nama_jenis_koleksi', 'kelompok_koleksi_id']);
        $subJenises = SubJenisKoleksi::with('jenis_koleksi')->get(['id', 'nama_subjenis_koleksi', 'jenis_koleksi_id']);
        $storages = Storage::all(['id', 'nama']);
        $lantais = Lantai::with('storage')->get(['id', 'nama', 'storage_id']);
        $umurGeologis = UmurGeologi::orderBy('urutan')->get(['id', 'urutan', 'kala']);

        // Static Dropdown lists
        $kondisiList = ['Baik', 'Rusak Ringan', 'Rusak Berat'];
        $statusList = ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki', 'Dihapus'];
        $caraPerolehanList = ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi'];
        $ditemukanList = ['Dalam Negeri', 'Luar Negeri', 'TD'];
        $skalaList = ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000', '1:500000', '1:1000000'];

        // Write Header Info Title on Sheet 2
        $sheet2->setCellValue('A1', 'TABEL REFERENSI DROPDOWN & ID MASTER DATA');
        $sheet2->mergeCells('A1:U1');
        $sheet2->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '111827']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);

        $sheet2->setCellValue('A2', 'Gunakan Nama atau ID dari tabel referensi di bawah ini untuk mengisi kolom dropdown pada sheet "Template Data Koleksi".');
        $sheet2->mergeCells('A2:U2');
        $sheet2->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '6B7280']],
        ]);

        // Helper to format table headers on Sheet 2
        $styleHeader = function ($sheet, $range, $title) {
            $sheet->getStyle($range)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E40AF']], // Dark Blue
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1D4ED8']]],
            ]);
        };

        // Section Headers (Row 4)
        // Col A-C: Kelompok Koleksi
        $sheet2->setCellValue('A4', '1. KELOMPOK KOLEKSI');
        $sheet2->setCellValue('A5', 'ID');
        $sheet2->setCellValue('B5', 'Nama Kelompok');
        $sheet2->setCellValue('C5', 'Kategori BMN');
        $styleHeader($sheet2, 'A5:C5', 'Kelompok');

        $r = 6;
        foreach ($kelompoks as $item) {
            $sheet2->setCellValue("A{$r}", $item->id);
            $sheet2->setCellValue("B{$r}", $item->name);
            $sheet2->setCellValue("C{$r}", $item->kategori_bmn);
            $r++;
        }

        // Col E-G: Jenis Koleksi
        $sheet2->setCellValue('E4', '2. JENIS KOLEKSI');
        $sheet2->setCellValue('E5', 'ID');
        $sheet2->setCellValue('F5', 'Nama Jenis');
        $sheet2->setCellValue('G5', 'Kelompok');
        $styleHeader($sheet2, 'E5:G5', 'Jenis');

        $r = 6;
        foreach ($jenises as $item) {
            $sheet2->setCellValue("E{$r}", $item->id);
            $sheet2->setCellValue("F{$r}", $item->nama_jenis_koleksi);
            $sheet2->setCellValue("G{$r}", $item->kelompok_koleksi?->name);
            $r++;
        }

        // Col I-K: Sub Jenis Koleksi
        $sheet2->setCellValue('I4', '3. SUB JENIS KOLEKSI');
        $sheet2->setCellValue('I5', 'ID');
        $sheet2->setCellValue('J5', 'Nama Sub Jenis');
        $sheet2->setCellValue('K5', 'Jenis Koleksi');
        $styleHeader($sheet2, 'I5:K5', 'SubJenis');

        $r = 6;
        foreach ($subJenises as $item) {
            $sheet2->setCellValue("I{$r}", $item->id);
            $sheet2->setCellValue("J{$r}", $item->nama_subjenis_koleksi);
            $sheet2->setCellValue("K{$r}", $item->jenis_koleksi?->nama_jenis_koleksi);
            $r++;
        }

        // Col M-N: Storage / Ruang
        $sheet2->setCellValue('M4', '4. STORAGE / RUANG');
        $sheet2->setCellValue('M5', 'ID');
        $sheet2->setCellValue('N5', 'Nama Storage');
        $styleHeader($sheet2, 'M5:N5', 'Storage');

        $r = 6;
        foreach ($storages as $item) {
            $sheet2->setCellValue("M{$r}", $item->id);
            $sheet2->setCellValue("N{$r}", $item->nama);
            $r++;
        }

        // Col P-R: Lantai
        $sheet2->setCellValue('P4', '5. LANTAI');
        $sheet2->setCellValue('P5', 'ID');
        $sheet2->setCellValue('Q5', 'Nama Lantai');
        $sheet2->setCellValue('R5', 'Storage');
        $styleHeader($sheet2, 'P5:R5', 'Lantai');

        $r = 6;
        foreach ($lantais as $item) {
            $sheet2->setCellValue("P{$r}", $item->id);
            $sheet2->setCellValue("Q{$r}", $item->nama);
            $sheet2->setCellValue("R{$r}", $item->storage?->nama);
            $r++;
        }

        // Col T-V: Umur Geologi (Kala)
        $sheet2->setCellValue('T4', '6. UMUR GEOLOGI (KALA)');
        $sheet2->setCellValue('T5', 'ID');
        $sheet2->setCellValue('U5', 'Urutan');
        $sheet2->setCellValue('V5', 'Nama Kala');
        $styleHeader($sheet2, 'T5:V5', 'UmurGeologi');

        $r = 6;
        foreach ($umurGeologis as $item) {
            $sheet2->setCellValue("T{$r}", $item->id);
            $sheet2->setCellValue("U{$r}", $item->urutan);
            $sheet2->setCellValue("V{$r}", $item->kala);
            $r++;
        }

        // Col X: Kondisi
        $sheet2->setCellValue('X4', '7. KONDISI');
        $sheet2->setCellValue('X5', 'Pilihan Dropdown');
        $styleHeader($sheet2, 'X5:X5', 'Kondisi');
        $r = 6;
        foreach ($kondisiList as $item) {
            $sheet2->setCellValue("X{$r}", $item);
            $r++;
        }

        // Col Z: Status Koleksi
        $sheet2->setCellValue('Z4', '8. STATUS KOLEKSI');
        $sheet2->setCellValue('Z5', 'Pilihan Dropdown');
        $styleHeader($sheet2, 'Z5:Z5', 'Status');
        $r = 6;
        foreach ($statusList as $item) {
            $sheet2->setCellValue("Z{$r}", $item);
            $r++;
        }

        // Col AB: Cara Perolehan
        $sheet2->setCellValue('AB4', '9. CARA PEROLEHAN');
        $sheet2->setCellValue('AB5', 'Pilihan Dropdown');
        $styleHeader($sheet2, 'AB5:AB5', 'CaraPerolehan');
        $r = 6;
        foreach ($caraPerolehanList as $item) {
            $sheet2->setCellValue("AB{$r}", $item);
            $r++;
        }

        // Col AD: Ditemukan
        $sheet2->setCellValue('AD4', '10. DITEMUKAN');
        $sheet2->setCellValue('AD5', 'Pilihan Dropdown');
        $styleHeader($sheet2, 'AD5:AD5', 'Ditemukan');
        $r = 6;
        foreach ($ditemukanList as $item) {
            $sheet2->setCellValue("AD{$r}", $item);
            $r++;
        }

        // Col AF: Skala
        $sheet2->setCellValue('AF4', '11. SKALA PETA');
        $sheet2->setCellValue('AF5', 'Pilihan Dropdown');
        $styleHeader($sheet2, 'AF5:AF5', 'Skala');
        $r = 6;
        foreach ($skalaList as $item) {
            $sheet2->setCellValue("AF{$r}", $item);
            $r++;
        }

        // Auto width for Sheet 2 columns
        foreach (range('A', 'Z') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet2->getColumnDimension('AA')->setAutoSize(true);
        $sheet2->getColumnDimension('AB')->setAutoSize(true);
        $sheet2->getColumnDimension('AC')->setAutoSize(true);
        $sheet2->getColumnDimension('AD')->setAutoSize(true);
        $sheet2->getColumnDimension('AE')->setAutoSize(true);
        $sheet2->getColumnDimension('AF')->setAutoSize(true);

        // Add Excel Data Validation dropdowns to Sheet 1 rows 2-500
        static::applyExcelDataValidation($sheet1, $kondisiList, 'T'); // Kondisi -> Col T (20)
        static::applyExcelDataValidation($sheet1, $ditemukanList, 'AA'); // Ditemukan -> Col AA (27)
        static::applyExcelDataValidation($sheet1, $skalaList, 'AI'); // Skala -> Col AI (35)
        static::applyExcelDataValidation($sheet1, $caraPerolehanList, 'AK'); // Cara Perolehan -> Col AK (37)
        static::applyExcelDataValidation($sheet1, $statusList, 'AS'); // Status Koleksi -> Col AS (45)

        // Set active sheet back to Sheet 1
        $spreadsheet->setActiveSheetIndex(0);

        // Output Stream Response
        $fileName = 'Template_Import_Data_Koleksi_MG_' . date('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Pasang Excel Data Validation Dropdown ke kolom tertentu di Sheet 1 (Row 2 s.d. 500).
     */
    protected static function applyExcelDataValidation($sheet, array $options, string $colLetter): void
    {
        $formula = '"' . implode(',', $options) . '"';

        for ($row = 2; $row <= 300; $row++) {
            $cellCoordinate = $colLetter . $row;
            $validation = $sheet->getCell($cellCoordinate)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1($formula);
        }
    }

    /**
     * Converts numeric column index (1-indexed) to Excel column letter (A, B, ..., AA, AB, etc.).
     */
    protected static function columnLetter(int $colIndex): string
    {
        $letter = '';
        while ($colIndex > 0) {
            $modulo = ($colIndex - 1) % 26;
            $letter = chr(65 + $modulo) . $letter;
            $colIndex = (int) (($colIndex - $modulo) / 26);
        }

        return $letter;
    }
}
