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
            ImportColumn::make('id')
                ->label('ID (kosongkan untuk data baru)')
                ->rules(['nullable', 'integer'])
                ->fillRecordUsing(function ($record, $state) {
                    // ID dipakai resolveRecord() — tidak perlu di-set ulang di sini
                }),
            ImportColumn::make('kategori_bmn')->rules(['nullable']),
            ImportColumn::make('nup_bmn')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_registrasi')->rules(['nullable', 'max:12']),
            ImportColumn::make('no_inventaris')->rules(['nullable', 'max:50']),
            ImportColumn::make('no_awal')->rules(['nullable', 'max:50']),
            ImportColumn::make('satuan')->rules(['nullable', 'max:50']),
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
            ImportColumn::make('lokasi')->rules(['nullable', 'max:255']),
            ImportColumn::make('ruang_penyimpanan')->rules(['nullable', 'max:12']),
            ImportColumn::make('kondisi')->rules(['nullable']),
            ImportColumn::make('nama_koleksi')->rules(['nullable']),
            ImportColumn::make('deskripsi_koleksi')->rules(['nullable']),
            ImportColumn::make('nama_formasi')->rules(['nullable', 'max:255']),
            ImportColumn::make('umur_geologi')->rules(['nullable', 'max:100']),
            ImportColumn::make('umur_geologi_bawah')
                ->rules(['nullable', 'max:100'])
                ->fillRecordUsing(function ($record, $state) {
                    // Terima nama Kala ("Pleistosen Bawah") atau nomor urut ("6").
                    $record->umur_geologi_bawah_id = \App\Models\UmurGeologi::resolveId($state);
                }),
            ImportColumn::make('umur_geologi_atas')
                ->rules(['nullable', 'max:100'])
                ->fillRecordUsing(function ($record, $state) {
                    $record->umur_geologi_atas_id = \App\Models\UmurGeologi::resolveId($state);
                }),
            ImportColumn::make('ditemukan')->rules(['nullable']),
            ImportColumn::make('pulau')->rules(['nullable', 'max:25']),
            ImportColumn::make('propinsi')->rules(['nullable', 'max:50']),
            ImportColumn::make('kota')->rules(['nullable', 'max:35']),
            ImportColumn::make('alamat')->rules(['nullable', 'max:255']),
            ImportColumn::make('latitude')->rules(['nullable']),
            ImportColumn::make('longitude')->rules(['nullable']),
            ImportColumn::make('elevasi')->rules(['nullable']),
            ImportColumn::make('peta')
                ->rules(['nullable'])
                ->fillRecordUsing(function ($record, $state) {
                    // Ignore, column 'peta' does not exist in the database schema
                }),
            ImportColumn::make('skala')->rules(['nullable']),
            ImportColumn::make('lembar_peta')
                ->rules(['nullable', 'max:50'])
                ->fillRecordUsing(function ($record, $state) {
                    $record->lembar_peta_geologi = $state;
                }),
            ImportColumn::make('cara_perolehan')->rules(['nullable']),
            ImportColumn::make('tahun_perolehan')->rules(['nullable']),
            ImportColumn::make('kolektor')->rules(['nullable', 'max:100']),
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
        // Utamakan lookup berdasarkan ID (untuk update data yang sudah ada)
        $record = null;
        if (!empty($this->data['id'])) {
            $record = static::getModel()::find((int) $this->data['id']);
        }

        // Fallback: lookup berdasarkan no_registrasi
        if (!$record && !empty($this->data['no_registrasi'])) {
            $record = static::getModel()::query()
                ->where('no_registrasi', $this->data['no_registrasi'])
                ->first();
        }

        if (!$record) {
            $record = new (static::getModel())();
        }

        // Disable activity logging to prevent DB bottleneck during large imports
        $record->disableLogging();

        return $record;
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
        // 0. Umur geologi.
        $bawahId = $this->record->umur_geologi_bawah_id;
        $atasId = $this->record->umur_geologi_atas_id;

        // Jika Batas Bawah/Atas tidak diisi eksplisit, coba uraikan dari teks
        // legacy pada kolom `umur_geologi` (mis. "Plistosen Bawah - Plistosen Tengah").
        if (! $bawahId && ! $atasId && filled($this->record->umur_geologi)) {
            $parsed = \App\Models\UmurGeologi::parseUmurGeologi($this->record->umur_geologi);

            if ($parsed['matched']) {
                $bawahId = $parsed['bawah_id'];
                $atasId = $parsed['atas_id'];
                $this->record->umur_geologi_bawah_id = $bawahId;
                $this->record->umur_geologi_atas_id = $atasId;
            }
            // Tidak dikenali: biarkan teks legacy apa adanya, batas dibiarkan kosong.
        }

        if ($bawahId && $atasId) {
            $urutanBawah = \App\Models\UmurGeologi::cached()->firstWhere('id', $bawahId)?->urutan;
            $urutanAtas = \App\Models\UmurGeologi::cached()->firstWhere('id', $atasId)?->urutan;

            // Batas Atas boleh sama, tetapi tidak boleh lebih tua dari Batas Bawah.
            if ($urutanAtas > $urutanBawah) {
                throw new \Filament\Actions\Imports\Exceptions\RowImportFailedException(
                    'Umur Geologi Batas Atas tidak boleh lebih tua daripada Batas Bawah.'
                );
            }
        }

        // Hanya bangun ringkasan bila minimal satu batas terpetakan; jika tidak,
        // pertahankan teks legacy pada kolom `umur_geologi`.
        if ($bawahId || $atasId) {
            $this->record->umur_geologi = DataKoleksi::buildUmurGeologiRingkasan($bawahId, $atasId);
        }

        // 1. Format numeric values and coordinates (replace comma with dot) directly on the record
        $numericFields = ['nup_bmn', 'no_lajur', 'no_lemari', 'no_laci', 'no_slot', 'latitude', 'longitude', 'elevasi'];
        foreach ($numericFields as $field) {
            if (isset($this->record->{$field})) {
                $value = str_replace(',', '.', $this->record->{$field});
                $this->record->{$field} = is_numeric($value) ? $value : null;
            }
        }

        // 2. Clean and map Enum values to match database constraints
        $enumMappings = [
            'kondisi' => [
                'baik' => 'Baik',
                'Rusak ringan' => 'Rusak Ringan',
            ],
            'ditemukan' => [
                'Dalam negeri' => 'Dalam Negeri',
            ],
            'skala' => [
                '1:100.000' => '1:100000',
                '1:250.000' => '1:250000',
            ],
            'status_koleksi' => [
                'dipinjam' => 'Dipinjam',
            ],
        ];

        $enums = [
            'kondisi' => ['Baik', 'Rusak Ringan', 'Rusak Berat'],
            'ditemukan' => ['Dalam Negeri', 'Luar Negeri', 'TD'],
            'skala' => ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000', '1:500000', '1:1000000'],
            'cara_perolehan' => ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi'],
            'status_koleksi' => ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki', 'Dihapus']
        ];

        foreach ($enums as $field => $validOptions) {
            if (isset($this->record->{$field})) {
                $val = trim($this->record->{$field});
                
                // Try to map typo/casing to correct value first
                if (isset($enumMappings[$field][$val])) {
                    $val = $enumMappings[$field][$val];
                }

                // If value is invalid, set to null to avoid SQL truncated error
                if ($val !== '' && !in_array($val, $validOptions)) {
                    $val = null;
                }

                $this->record->{$field} = $val !== '' ? $val : null;
            }
        }

        // 3. Truncate fields that exceed maximum database varchar limits
        $limits = [
            'no_inventaris' => 50,
            'lokasi' => 255,
            'nama_formasi' => 255,
            'umur_geologi' => 100,
            'no_awal' => 50,
            'satuan' => 50,
            'kolektor' => 100,
            'propinsi' => 50,
        ];

        foreach ($limits as $field => $maxLen) {
            if (isset($this->record->{$field}) && $this->record->{$field} !== '') {
                if (mb_strlen($this->record->{$field}) > $maxLen) {
                    $this->record->{$field} = mb_substr($this->record->{$field}, 0, $maxLen);
                }
            }
        }

        // 4. Stamp the uploading user. Imports run on the queue with no Auth
        //    session, so the Blameable trait cannot detect the user here.
        if ($userId = $this->import->user_id) {
            if (! $this->record->exists) {
                $this->record->created_by = $userId;
            }
            $this->record->updated_by = $userId;
        }
    }

    public function saveRecord(): void
    {
        try {
            $this->record->save();
        } catch (\Throwable $e) {
            Log::error("Failed to import CSV row. No. Registrasi: " . ($this->record->no_registrasi ?? 'N/A') . " - Error: " . $e->getMessage());
            throw $e;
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
