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
            ExportColumn::make('kategori_bmn'),
            ExportColumn::make('nup_bmn'),
            ExportColumn::make('no_registrasi'),
            ExportColumn::make('no_inventaris'),
            ExportColumn::make('no_awal'),
            ExportColumn::make('satuan'),
            ExportColumn::make('kelompok_koleksi.name'),
            ExportColumn::make('jenis_koleksi.nama_jenis_koleksi'),
            ExportColumn::make('sub_jenis_koleksi.nama_subjenis_koleksi'),
            ExportColumn::make('kode_koleksi'),
            ExportColumn::make('storage.nama'),
            ExportColumn::make('lantai.nama'),
            ExportColumn::make('no_lajur'),
            ExportColumn::make('no_lemari'),
            ExportColumn::make('no_laci'),
            ExportColumn::make('no_slot'),
            ExportColumn::make('lokasi'),
            ExportColumn::make('ruang_penyimpanan'),
            ExportColumn::make('kondisi'),
            ExportColumn::make('nama_koleksi'),
            ExportColumn::make('deskripsi_koleksi'),
            ExportColumn::make('nama_formasi'),
            ExportColumn::make('umur_geologi'),
            ExportColumn::make('umur_geologi_bawah.kala')->label('Umur Geologi Batas Bawah'),
            ExportColumn::make('umur_geologi_atas.kala')->label('Umur Geologi Batas Atas'),
            ExportColumn::make('ditemukan'),
            ExportColumn::make('pulau'),
            ExportColumn::make('propinsi'),
            ExportColumn::make('kota'),
            ExportColumn::make('alamat'),
            ExportColumn::make('latitude'),
            ExportColumn::make('longitude'),
            ExportColumn::make('elevasi'),
            ExportColumn::make('skala'),
            ExportColumn::make('lembar_peta_geologi')->label('lembar_peta'),
            ExportColumn::make('cara_perolehan'),
            ExportColumn::make('tahun_perolehan'),
            ExportColumn::make('kolektor'),
            ExportColumn::make('kepemilikan_awal'),
            ExportColumn::make('publikasi'),
            ExportColumn::make('url'),
            ExportColumn::make('determinator'),
            ExportColumn::make('keterangan'),
            //ExportColumn::make('gambar'),
            //ExportColumn::make('audio'),
            //ExportColumn::make('video'),
            ExportColumn::make('status_koleksi'),
            //ExportColumn::make('created_at'),
            //ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your data koleksi export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
