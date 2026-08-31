<?php

namespace App\Filament\Exports;

use App\Models\DataKoleksi;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class DataKoleksiExporter extends Exporter
{
    protected static ?string $model = DataKoleksi::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('kategori_bmn')->label('Kategori BMN'),
            ExportColumn::make('nup_bmn')->label('NUP BMN'),
            ExportColumn::make('no_registrasi')->label('No Registrasi'),
            ExportColumn::make('no_inventaris')->label('No Inventaris'),
            ExportColumn::make('no_awal')->label('No Awal'),
            ExportColumn::make('satuan')->label('Satuan'),
            ExportColumn::make('kelompok_koleksi.name')->label('Kelompok Koleksi'),
            ExportColumn::make('jenis_koleksi.nama_jenis_koleksi')->label('Jenis Koleksi'),
            ExportColumn::make('sub_jenis_koleksi.nama_subjenis_koleksi')->label('Sub Jenis Koleksi'),
            ExportColumn::make('kode_koleksi')->label('Kode Koleksi'),
            ExportColumn::make('storage.nama')->label('Storage / Ruang'),
            ExportColumn::make('lantai.nama')->label('Lantai'),
            ExportColumn::make('no_lajur')->label('No Lajur'),
            ExportColumn::make('no_lemari')->label('No Lemari'),
            ExportColumn::make('no_laci')->label('No Laci'),
            ExportColumn::make('no_slot')->label('No Slot'),
            ExportColumn::make('lokasi')->label('Lokasi'),
            ExportColumn::make('ruang_penyimpanan')->label('Ruang Penyimpanan'),
            ExportColumn::make('kondisi')->label('Kondisi'),
            ExportColumn::make('nama_koleksi')->label('Nama Koleksi'),
            ExportColumn::make('deskripsi_koleksi')->label('Deskripsi Koleksi'),
            ExportColumn::make('nama_formasi')->label('Nama Formasi'),
            ExportColumn::make('umur_geologi')->label('Umur Geologi'),
            ExportColumn::make('umur_geologi_bawah.kala')->label('Umur Geologi Batas Bawah'),
            ExportColumn::make('umur_geologi_atas.kala')->label('Umur Geologi Batas Atas'),
            ExportColumn::make('ditemukan')->label('Ditemukan'),
            ExportColumn::make('pulau')->label('Pulau'),
            ExportColumn::make('propinsi')->label('Propinsi'),
            ExportColumn::make('kota')->label('Kota'),
            ExportColumn::make('alamat')->label('Alamat'),
            ExportColumn::make('latitude')->label('Latitude'),
            ExportColumn::make('longitude')->label('Longitude'),
            ExportColumn::make('elevasi')->label('Elevasi'),
            ExportColumn::make('skala')->label('Skala'),
            ExportColumn::make('lembar_peta_geologi')->label('Lembar Peta Geologi'),
            ExportColumn::make('cara_perolehan')->label('Cara Perolehan'),
            ExportColumn::make('tahun_perolehan')->label('Tahun Perolehan'),
            ExportColumn::make('kolektor')->label('Kolektor'),
            ExportColumn::make('kepemilikan_awal')->label('Kepemilikan Awal'),
            ExportColumn::make('publikasi')->label('Publikasi'),
            ExportColumn::make('url')->label('URL'),
            ExportColumn::make('determinator')->label('Determinator'),
            ExportColumn::make('keterangan')->label('Keterangan'),
            ExportColumn::make('status_koleksi')->label('Status Koleksi'),
        ];
    }

    public static function getCompletedNotificationTitle(Export $export): string
    {
        return 'Ekspor Data Koleksi Selesai';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor data koleksi telah selesai diproses. Total ' . number_format($export->successful_rows) . ' ' . str('baris')->plural($export->successful_rows) . ' berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('baris')->plural($failedRowsCount) . ' gagal diekspor.';
        }

        return $body;
    }
}
