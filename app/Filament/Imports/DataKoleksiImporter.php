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
            ImportColumn::make('kategori_bmn')->rules(['nullable']),
            ImportColumn::make('nup_bmn')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_registrasi')->rules(['nullable', 'max:12']),
            ImportColumn::make('no_inventaris')->rules(['nullable', 'max:9']),
            ImportColumn::make('no_awal')->rules(['nullable', 'max:27']),
            ImportColumn::make('satuan')->rules(['nullable', 'max:5']),
            ImportColumn::make('kelompok_koleksi_id')->rules(['nullable', 'exists:kelompok_koleksis,id']),
            ImportColumn::make('jenis_koleksi_id')->rules(['nullable', 'exists:jenis_koleksis,id']),
            ImportColumn::make('sub_jenis_koleksi_id')->rules(['nullable', 'exists:sub_jenis_koleksis,id']),
            ImportColumn::make('kode_koleksi')->rules(['nullable', 'max:3']),
            ImportColumn::make('storage_id')->rules(['nullable', 'exists:storages,id']),
            ImportColumn::make('lantai_id')->rules(['nullable', 'exists:lantais,id']),
            ImportColumn::make('no_lajur')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_lemari')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_laci')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_slot')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('lokasi')->rules(['nullable', 'max:35']),
            ImportColumn::make('ruang_penyimpanan')->rules(['nullable', 'max:12']),
            ImportColumn::make('kondisi')->rules(['nullable']),
            ImportColumn::make('nama_koleksi')->rules(['nullable', 'max:35']),
            ImportColumn::make('deskripsi_koleksi')->rules(['nullable']),
            ImportColumn::make('nama_formasi')->rules(['nullable', 'max:50']),
            ImportColumn::make('umur_geologi')->rules(['nullable', 'max:35']),
            ImportColumn::make('ditemukan')->rules(['nullable']),
            ImportColumn::make('pulau')->rules(['nullable', 'max:25']),
            ImportColumn::make('propinsi')->rules(['nullable', 'max:25']),
            ImportColumn::make('kota')->rules(['nullable', 'max:35']),
            ImportColumn::make('alamat')->rules(['nullable', 'max:255']),
            ImportColumn::make('latitude')->rules(['nullable']),
            ImportColumn::make('longitude')->rules(['nullable']),
            ImportColumn::make('elevasi')->rules(['nullable']),
            ImportColumn::make('peta')->rules(['nullable']),
            ImportColumn::make('skala')->rules(['nullable']),
            ImportColumn::make('lembar_peta')->rules(['nullable', 'max:50']),
            ImportColumn::make('cara_perolehan')->rules(['nullable']),
            ImportColumn::make('tahun_perolehan')->rules(['nullable']),
            ImportColumn::make('kolektor')->rules(['nullable', 'max:50']),
            ImportColumn::make('kepemilikan_awal')->rules(['nullable', 'max:50']),
            ImportColumn::make('publikasi')->rules(['nullable']),
            ImportColumn::make('url')->rules(['nullable', 'max:255']),
            ImportColumn::make('determinator')->rules(['nullable', 'max:255']),
            ImportColumn::make('keterangan')->rules(['nullable']),
            // ImportColumn::make('gambar')->rules(['nullable']),
            // ImportColumn::make('audio')->rules(['nullable']),
            // ImportColumn::make('video')->rules(['nullable']),
            // ImportColumn::make('document')->rules(['nullable']),
            ImportColumn::make('status_koleksi')->rules(['nullable']),
        ];
    }

    public function resolveRecord(): ?DataKoleksi
    {
        // Gunakan pencarian berdasarkan no_registrasi saja (unique)
        if (!empty($this->data['no_registrasi'])) {
            return static::getModel()::query()
                ->where('no_registrasi', $this->data['no_registrasi'])
                ->first() ?? new (static::getModel())();
        }
        return new (static::getModel())();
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
