<?php

namespace App\Filament\Imports;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Models\UmurGeologi;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Log;

class DataKoleksiImporter extends Importer
{
    protected static ?string $model = DataKoleksi::class;

    protected static ?string $lastGeneratedNoReg = null;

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
            ImportColumn::make('no_registrasi')
                ->label('No Registrasi (Otomatis jika kosong)')
                ->rules(['nullable', 'max:12']),
            ImportColumn::make('no_inventaris')->rules(['nullable', 'max:50']),
            ImportColumn::make('no_awal')->rules(['nullable', 'max:50']),
            ImportColumn::make('satuan')->rules(['required', 'max:50']),
            ImportColumn::make('kelompok_koleksi_id')
                ->label('Kelompok Koleksi (ID / Nama)')
                ->rules(['required'])
                ->fillRecordUsing(function ($record, $state) {
                    if (blank($state)) {
                        $record->kelompok_koleksi_id = null;

                        return;
                    }
                    $val = trim((string) $state);
                    if (is_numeric($val) && KelompokKoleksi::where('id', (int) $val)->exists()) {
                        $record->kelompok_koleksi_id = (int) $val;
                    } else {
                        $id = KelompokKoleksi::whereRaw('LOWER(name) = ?', [mb_strtolower($val)])
                            ->orWhere('name', 'LIKE', "%{$val}%")
                            ->value('id');
                        $record->kelompok_koleksi_id = $id ?: null;
                    }
                }),
            ImportColumn::make('jenis_koleksi_id')
                ->label('Jenis Koleksi (ID / Nama)')
                ->rules(['required'])
                ->fillRecordUsing(function ($record, $state) {
                    if (blank($state)) {
                        $record->jenis_koleksi_id = null;

                        return;
                    }
                    $val = trim((string) $state);
                    if (is_numeric($val) && JenisKoleksi::where('id', (int) $val)->exists()) {
                        $record->jenis_koleksi_id = (int) $val;
                    } else {
                        $id = JenisKoleksi::whereRaw('LOWER(nama_jenis_koleksi) = ?', [mb_strtolower($val)])
                            ->orWhere('nama_jenis_koleksi', 'LIKE', "%{$val}%")
                            ->value('id');
                        $record->jenis_koleksi_id = $id ?: null;
                    }
                }),
            ImportColumn::make('sub_jenis_koleksi_id')
                ->label('Sub Jenis Koleksi (ID / Nama)')
                ->rules(['required'])
                ->fillRecordUsing(function ($record, $state) {
                    if (blank($state)) {
                        $record->sub_jenis_koleksi_id = null;

                        return;
                    }
                    $val = trim((string) $state);
                    if (is_numeric($val) && SubJenisKoleksi::where('id', (int) $val)->exists()) {
                        $record->sub_jenis_koleksi_id = (int) $val;
                    } else {
                        $id = SubJenisKoleksi::whereRaw('LOWER(nama_subjenis_koleksi) = ?', [mb_strtolower($val)])
                            ->orWhere('nama_subjenis_koleksi', 'LIKE', "%{$val}%")
                            ->value('id');
                        $record->sub_jenis_koleksi_id = $id ?: null;
                    }
                }),
            ImportColumn::make('kode_koleksi')->rules(['nullable', 'max:3']),
            ImportColumn::make('storage_id')
                ->label('Storage / Ruang (ID / Nama)')
                ->rules(['nullable'])
                ->fillRecordUsing(function ($record, $state) {
                    if (blank($state)) {
                        $record->storage_id = null;

                        return;
                    }
                    $val = trim((string) $state);
                    if (is_numeric($val) && Storage::where('id', (int) $val)->exists()) {
                        $record->storage_id = (int) $val;
                    } else {
                        $id = Storage::whereRaw('LOWER(nama) = ?', [mb_strtolower($val)])
                            ->orWhere('nama', 'LIKE', "%{$val}%")
                            ->value('id');
                        $record->storage_id = $id ?: null;
                    }
                }),
            ImportColumn::make('lantai_id')
                ->label('Lantai (ID / Nama)')
                ->rules(['nullable'])
                ->fillRecordUsing(function ($record, $state) {
                    if (blank($state)) {
                        $record->lantai_id = null;

                        return;
                    }
                    $val = trim((string) $state);
                    if (is_numeric($val) && Lantai::where('id', (int) $val)->exists()) {
                        $record->lantai_id = (int) $val;
                    } else {
                        $id = Lantai::whereRaw('LOWER(nama) = ?', [mb_strtolower($val)])
                            ->orWhere('nama', 'LIKE', "%{$val}%")
                            ->value('id');
                        $record->lantai_id = $id ?: null;
                    }
                }),
            ImportColumn::make('no_lajur')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_lemari')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_laci')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('no_slot')->numeric()->rules(['nullable', 'integer']),
            ImportColumn::make('lokasi')->rules(['nullable', 'max:255']),
            ImportColumn::make('ruang_penyimpanan')->rules(['required', 'max:12']),
            ImportColumn::make('kondisi')->rules(['required']),
            ImportColumn::make('nama_koleksi')->rules(['required']),
            ImportColumn::make('deskripsi_koleksi')->rules(['nullable']),
            ImportColumn::make('nama_formasi')->rules(['nullable', 'max:255']),
            ImportColumn::make('umur_geologi')->rules(['nullable', 'max:100']),
            ImportColumn::make('umur_geologi_bawah')
                ->rules(['nullable', 'max:100'])
                ->fillRecordUsing(function ($record, $state) {
                    // Terima nama Kala ("Pleistosen Bawah"), ID, atau nomor urut ("6").
                    $record->umur_geologi_bawah_id = UmurGeologi::resolveId($state);
                }),
            ImportColumn::make('umur_geologi_atas')
                ->rules(['nullable', 'max:100'])
                ->fillRecordUsing(function ($record, $state) {
                    $record->umur_geologi_atas_id = UmurGeologi::resolveId($state);
                }),
            ImportColumn::make('ditemukan')->rules(['required']),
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
            ImportColumn::make('status_koleksi')->rules(['required']),
        ];
    }

    public function resolveRecord(): ?DataKoleksi
    {
        // Utamakan lookup berdasarkan ID (untuk update data yang sudah ada)
        $record = null;
        if (! empty($this->data['id'])) {
            $record = static::getModel()::find((int) $this->data['id']);
        }

        // Fallback: lookup berdasarkan no_registrasi
        if (! $record && ! empty($this->data['no_registrasi'])) {
            $record = static::getModel()::query()
                ->where('no_registrasi', $this->data['no_registrasi'])
                ->first();
        }

        if (! $record) {
            $record = new (static::getModel())();
        }

        // Disable activity logging to prevent DB bottleneck during large imports
        $record->disableLogging();

        return $record;
    }

    protected function beforeCreate(): void
    {
        try {
            // Handle empty values
            foreach ($this->data as $key => $value) {
                if ($value === '') {
                    $this->data[$key] = null;
                }
            }
        } catch (\Exception $e) {
            Log::error('Import error: '.$e->getMessage());
            throw $e;
        }
    }

    protected function beforeSave(): void
    {
        // Micro-pause per row (10ms) to allow realistic progress bar animation & testing
        usleep(10000);

        // 0. Otomatis generate no_registrasi jika data baru dan no_registrasi masih kosong
        if (! $this->record->exists && empty($this->record->no_registrasi)) {
            $this->record->no_registrasi = static::generateNoRegistrasiSequentially();
        }

        // 0.1. Data baru hasil import selalu masuk sebagai draft, mengikuti alur workflow
        // yang sama seperti input manual (baru bisa lanjut ke Kurator/Verifikator/Registrar
        // lewat aksi workflow di halaman, bukan lewat import massal).
        if (! $this->record->exists) {
            $this->record->workflow_status = DataKoleksi::WORKFLOW_DRAFT;
        }

        // 1. Auto-fill kategori_bmn jika kelompok_koleksi_id terisi
        if ($this->record->kelompok_koleksi_id && empty($this->record->kategori_bmn)) {
            $kelompok = KelompokKoleksi::find($this->record->kelompok_koleksi_id);
            if ($kelompok) {
                $this->record->kategori_bmn = $kelompok->kategori_bmn;
            }
        }

        // 2. Umur geologi.
        $bawahId = $this->record->umur_geologi_bawah_id;
        $atasId = $this->record->umur_geologi_atas_id;

        // Jika Batas Bawah/Atas tidak diisi eksplisit, coba uraikan dari teks
        // legacy pada kolom `umur_geologi` (mis. "Plistosen Bawah - Plistosen Tengah").
        if (! $bawahId && ! $atasId && filled($this->record->umur_geologi)) {
            $parsed = UmurGeologi::parseUmurGeologi($this->record->umur_geologi);

            if ($parsed['matched']) {
                $bawahId = $parsed['bawah_id'];
                $atasId = $parsed['atas_id'];
                $this->record->umur_geologi_bawah_id = $bawahId;
                $this->record->umur_geologi_atas_id = $atasId;
            }
        }

        if ($bawahId && $atasId) {
            $urutanBawah = UmurGeologi::cached()->firstWhere('id', $bawahId)?->urutan;
            $urutanAtas = UmurGeologi::cached()->firstWhere('id', $atasId)?->urutan;

            if ($urutanAtas > $urutanBawah) {
                throw new RowImportFailedException(
                    'Umur Geologi Batas Atas tidak boleh lebih tua daripada Batas Bawah.'
                );
            }
        }

        if ($bawahId || $atasId) {
            $this->record->umur_geologi = DataKoleksi::buildUmurGeologiRingkasan($bawahId, $atasId);
        }

        // 3. Format numeric values and coordinates (replace comma with dot) directly on the record
        $numericFields = ['nup_bmn', 'no_lajur', 'no_lemari', 'no_laci', 'no_slot', 'latitude', 'longitude', 'elevasi'];
        foreach ($numericFields as $field) {
            if (isset($this->record->{$field})) {
                $value = str_replace(',', '.', $this->record->{$field});
                $this->record->{$field} = is_numeric($value) ? $value : null;
            }
        }

        // 4. Clean and map Enum values to match database constraints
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
            'status_koleksi' => ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki', 'Dihapus'],
        ];

        foreach ($enums as $field => $validOptions) {
            if (isset($this->record->{$field})) {
                $val = trim($this->record->{$field});

                if (isset($enumMappings[$field][$val])) {
                    $val = $enumMappings[$field][$val];
                }

                if ($val !== '' && ! in_array($val, $validOptions)) {
                    $val = null;
                }

                $this->record->{$field} = $val !== '' ? $val : null;
            }
        }

        // 5. Truncate fields that exceed maximum database varchar limits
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

        // 6. Stamp user
        if ($userId = $this->import->user_id) {
            if (! $this->record->exists) {
                $this->record->created_by = $userId;
            }
            $this->record->updated_by = $userId;
        }
    }

    public static function generateNoRegistrasiSequentially(): string
    {
        $prefix = 'MGB';

        $lastRecord = DataKoleksi::query()
            ->where('no_registrasi', 'like', $prefix.'%')
            ->orderBy('no_registrasi', 'desc')
            ->first();

        $highestNum = 0;
        if ($lastRecord) {
            $highestNum = (int) substr($lastRecord->no_registrasi, strlen($prefix));
        }

        if (static::$lastGeneratedNoReg) {
            $lastNumInMem = (int) substr(static::$lastGeneratedNoReg, strlen($prefix));
            if ($lastNumInMem > $highestNum) {
                $highestNum = $lastNumInMem;
            }
        }

        $nextNum = $highestNum + 1;
        $nextNoReg = $prefix.str_pad($nextNum, 8, '0', STR_PAD_LEFT);
        static::$lastGeneratedNoReg = $nextNoReg;

        return $nextNoReg;
    }

    public function saveRecord(): void
    {
        try {
            $this->record->save();
        } catch (\Throwable $e) {
            Log::error('Failed to import CSV/Excel row. No. Registrasi: '.($this->record->no_registrasi ?? 'N/A').' - Error: '.$e->getMessage());
            throw $e;
        }
    }

    public static function getCompletedNotificationTitle(Import $import): string
    {
        return 'Proses Import Data Koleksi Selesai';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import data koleksi telah selesai disproses. Total '.number_format($import->successful_rows).' '.str('baris')->plural($import->successful_rows).' berhasil di-import.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('baris')->plural($failedRowsCount).' gagal di-import. Silakan unduh berkas kegagalan untuk melihat detail kesalahan.';
        }

        return $body;
    }
}
