<?php

namespace App\Filament\Imports;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\SubJenisKoleksi;
use App\Models\Storage;
use App\Models\Lantai;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Log;

class DataKoleksiImporter extends Importer
{
    protected static ?string $model = DataKoleksi::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('kategori_bmn')
                ->relationship()
                ->rules(['required']),
            ImportColumn::make('nup_bmn')
                ->numeric()
                ->rules(['integer']),
            ImportColumn::make('jenis_koleksi')
                ->relationship()
                ->rules(['required']),
            ImportColumn::make('sub_jenis_koleksi')
                ->relationship()
                ->rules(['required']),
            ImportColumn::make('storage')
                ->relationship(),
            ImportColumn::make('lantai')
                ->relationship(),
            ImportColumn::make('no_registrasi')
                ->rules(['max:12']),
            ImportColumn::make('no_inventaris')
                ->rules(['max:9']),
            ImportColumn::make('no_awal')
                ->rules(['max:10']),
            ImportColumn::make('satuan'),
            ImportColumn::make('kode_koleksi')
                ->rules(['max:3']),
            ImportColumn::make('no_lajur')
                ->numeric()
                ->rules(['integer']),
            ImportColumn::make('no_lemari')
                ->numeric()
                ->rules(['integer']),
            ImportColumn::make('no_laci')
                ->numeric()
                ->rules(['integer']),
            ImportColumn::make('no_slot')
                ->numeric()
                ->rules(['integer']),
            ImportColumn::make('ruang_penyimpanan')
                ->rules(['max:12']),
            ImportColumn::make('kondisi'),
            ImportColumn::make('nama_koleksi')
                ->rules(['max:35']),
            ImportColumn::make('deskripsi_koleksi'),
            ImportColumn::make('nama_formasi')
                ->rules(['max:50']),
            ImportColumn::make('umur_geologi')
                ->rules(['max:25']),
            ImportColumn::make('ditemukan'),
            ImportColumn::make('pulau')
                ->rules(['max:25']),
            ImportColumn::make('propinsi')
                ->rules(['max:25']),
            ImportColumn::make('kota')
                ->rules(['max:35']),
            ImportColumn::make('alamat')
                ->rules(['max:255']),
            ImportColumn::make('latitude')
                ->numeric(),
            ImportColumn::make('longitude')
                ->numeric(),
            ImportColumn::make('elevasi')
                ->numeric(),
            ImportColumn::make('peta')
                ->rules(['max:12']),
            ImportColumn::make('skala'),
            ImportColumn::make('lembar_peta')
                ->rules(['max:50']),
            ImportColumn::make('cara_perolehan'),
            ImportColumn::make('tahun_perolehan'),
            ImportColumn::make('kolektor')
                ->rules(['max:50']),
            ImportColumn::make('kepemilikan_awal')
                ->rules(['max:50']),
            ImportColumn::make('publikasi'),
            ImportColumn::make('url')
                ->rules(['max:255']),
            ImportColumn::make('determinator')
                ->rules(['max:255']),
            ImportColumn::make('keterangan'),
            //ImportColumn::make('gambar'),
            //ImportColumn::make('audio'),
            //ImportColumn::make('video'),
            ImportColumn::make('status_koleksi'),
        ];
    }

    public function resolveRecord(): ?DataKoleksi
    {
        // Check if record exists by unique identifier
        $record = static::getModel()::query()
            ->where('no_registrasi', $this->data['no_registrasi'])
            ->orWhere('no_inventaris', $this->data['no_inventaris'])
            ->orWhere('no_awal', $this->data['no_awal'])
            ->first();

        // Return existing or new record
        return $record ?? new (static::getModel())();
    }

    protected function beforeCreate(): void
    {
        try {
            // Validate relationships
            if (!empty($this->data['kelompok_koleksi_id'])) {
                $kelompok = KelompokKoleksi::findOrFail($this->data['kelompok_koleksi_id']);
                $this->data['kategori_bmn'] = $kelompok->kategori_bmn;
            }

            // Handle empty values
            foreach ($this->data as $key => $value) {
                if ($value === '') {
                    $this->data[$key] = null;
                }
            }

        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function beforeSave(): void
    {
        // Format numeric values
        $numericFields = ['nup_bmn', 'no_lajur', 'no_lemari', 'no_laci', 'no_slot', 'latitude', 'longitude', 'elevasi'];
        foreach ($numericFields as $field) {
            if (isset($this->data[$field])) {
                $this->data[$field] = is_numeric($this->data[$field]) ? $this->data[$field] : null;
            }
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your data koleksi import has completed and ' . number_format($import->successful_rows) . ' ' . str('row')->plural($import->successful_rows) . ' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to import.';
        }

        return $body;
    }
}
