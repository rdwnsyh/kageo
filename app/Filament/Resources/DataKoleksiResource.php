<?php

namespace App\Filament\Resources;

use App\Filament\Exports\DataKoleksiExporter;
use App\Filament\Imports\DataKoleksiImporter;
use App\Filament\Resources\DataKoleksiResource\Pages;
//use App\Filament\Resources\DataKoleksiResource\RelationManagers;
//use App\Filament\Resources\SubJenisKoleksiResource\Pages\ListSubJenisKoleksis;
use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi as ModelsSubJenisKoleksi;
use App\Services\WilayahApiService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
//use Illuminate\Database\Eloquent\Builder;
//use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
//use Filament\Forms\Components\FileUpload;
//use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
//use Filament\Forms\Components\Actions\Action;
//use Filament\Forms\Components\Wizard;
//use Filament\Infolists\infolist;
//use Filament\Infolists\Components\Tabs;
//use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Filament\Tables\Actions\ImportAction;

class DataKoleksiResource extends Resource
{
    protected static ?string $model = DataKoleksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Data Koleksi';
    protected static ?string $navigationGroup = 'Master Data';
    protected static ?string $pluralModelLabel = 'Data Koleksi';
    protected static ?int $navigationSort = 1;
    protected static ?string $slug = 'data-koleksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Informasi BMN & Koleksi')
                        ->schema([
                            Forms\Components\Select::make('kelompok_koleksi_id')
                                ->label('Kelompok Koleksi')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->preload()
                                ->options(KelompokKoleksi::query()->pluck(column: 'name', key: 'id'))
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    $koleksi = KelompokKoleksi::find($state);
                                    if ($koleksi) {
                                        $set('kategori_bmn', $koleksi->kategori_bmn);
                                    } else {
                                        $set('kategori_bmn', null);
                                    }
                                    $set('jenis_koleksi_id', null);
                                    $set('sub_jenis_koleksi_id', null);
                                    $set('kode_koleksi', null);
                                    $set('no_inventaris', null);
                                })
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kategori_bmn')
                                ->readOnly()
                                ->label('Kategori BMN'),
                            Forms\Components\TextInput::make('nup_bmn')
                                ->label('NUP BMN')
                                ->numeric()
                                ->helperText('Nomor Urut Pendaftaran BMN (Hanya angka).'),
                            Forms\Components\Select::make('jenis_koleksi_id')
                                ->label('Jenis Koleksi')
                                ->options(fn(Get $get): Collection => JenisKoleksi::query()
                                    ->where('kelompok_koleksi_id', $get('kelompok_koleksi_id'))
                                    ->pluck('nama_jenis_koleksi', 'id'))
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (Set $set) {
                                    $set('sub_jenis_koleksi_id', null);
                                    $set('kode_koleksi', null);
                                    $set('no_inventaris', null);
                                })
                                ->required(fn (string $operation): bool => $operation !== 'view'),
                            Forms\Components\Select::make('sub_jenis_koleksi_id')
                                ->label('Sub Jenis Koleksi')
                                ->options(fn(Get $get): Collection => ModelsSubJenisKoleksi::query()
                                    ->where('jenis_koleksi_id', $get('jenis_koleksi_id'))
                                    ->pluck('nama_subjenis_koleksi', 'id'))
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    $kode_koleksi = ModelsSubJenisKoleksi::find($state);
                                    if ($kode_koleksi) {
                                        $set('kode_koleksi', $kode_koleksi->kode);
                                        $set('no_inventaris', DataKoleksi::generateNextNoInventaris($kode_koleksi->kode));
                                    } else {
                                        $set('kode_koleksi', null);
                                        $set('no_inventaris', null);
                                    }
                                })
                                ->required(fn (string $operation): bool => $operation !== 'view'),
                            Forms\Components\TextInput::make('kode_koleksi')
                                ->readOnly(),
                            Forms\Components\TextInput::make('no_registrasi')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->readOnly()
                                ->default(fn () => DataKoleksi::generateNextNoRegistrasi())
                                ->maxLength(12),
                            Forms\Components\TextInput::make('no_inventaris')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->readOnly()
                                ->maxLength(50),
                            Forms\Components\TextInput::make('no_awal')
                                ->maxLength(50),
                            Forms\Components\Select::make('satuan')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->options([
                                    'Buah' => 'Buah',
                                    'Unit' => 'Unit',
                                    'Set' => 'Set',
                                ]),
                            Forms\Components\Select::make('kondisi')
                                ->options([
                                    'Baik' => 'Baik',
                                    'Rusak Ringan' => 'Rusak Ringan',
                                    'Rusak Berat' => 'Rusak Berat',
                                ])
                                ->required(fn (string $operation): bool => $operation !== 'view'),
                            Forms\Components\TextInput::make('nama_koleksi')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->maxLength(255),
                            Forms\Components\TextInput::make('nama_formasi')
                                ->maxLength(255),
                            Forms\Components\Select::make('umur_geologi_bawah_id')
                                ->label('Umur Geologi - Batas Bawah')
                                ->options(fn (): array => \App\Models\DataKoleksi::umurGeologiOptions())
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                    // Batas Atas boleh sama atau lebih muda dari Batas Bawah.
                                    // Reset hanya bila pilihan lama jadi lebih tua (tak valid).
                                    $atas = $get('umur_geologi_atas_id');
                                    $urutanBawah = \App\Models\DataKoleksi::umurGeologiUrutan($state);
                                    $urutanAtas = \App\Models\DataKoleksi::umurGeologiUrutan($atas);

                                    if ($urutanBawah === null || $urutanAtas === null || $urutanAtas > $urutanBawah) {
                                        $set('umur_geologi_atas_id', null);
                                    }
                                })
                                ->helperText(function (Get $get): string {
                                    $kala = \App\Models\UmurGeologi::find($get('umur_geologi_bawah_id'));

                                    return $kala
                                        ? 'Hasil Batas Bawah: ' . rtrim(rtrim((string) $kala->batas_bawah, '0'), '.') . ' Jtl'
                                        : 'Kala umur tertua (Mulai). Nilai Jtl lebih besar.';
                                }),
                            Forms\Components\Select::make('umur_geologi_atas_id')
                                ->label('Umur Geologi - Batas Atas')
                                ->options(fn (Get $get): array => \App\Models\DataKoleksi::umurGeologiOptionsAtas($get('umur_geologi_bawah_id')))
                                ->searchable()
                                ->live()
                                ->helperText(function (Get $get): string {
                                    if (blank($get('umur_geologi_bawah_id'))) {
                                        return 'Pilih Batas Bawah terlebih dahulu.';
                                    }

                                    $kala = \App\Models\UmurGeologi::find($get('umur_geologi_atas_id'));

                                    return $kala
                                        ? 'Hasil Batas Atas: ' . rtrim(rtrim((string) $kala->batas_atas, '0'), '.') . ' Jtl'
                                        : 'Kala yang sama atau lebih muda dari Batas Bawah.';
                                }),
                            Forms\Components\Textarea::make('deskripsi_koleksi')
                                ->columnSpanFull(),
                        ])->columns(3)
                        ->afterValidation(function ($state, $livewire, string $operation) {
                            // The registration/inventory collision handling only applies when
                            // creating a new record. On edit/view the record's own numbers
                            // already exist in the DB, which would otherwise always trigger the
                            // confirmation dialog (defined only on the Create page) and block the
                            // wizard's "Next" button.
                            if ($operation !== 'create') {
                                return;
                            }

                            $noRegistrasi = $state['no_registrasi'] ?? null;
                            $noInventaris = $state['no_inventaris'] ?? null;
                            $kodeKoleksi = $state['kode_koleksi'] ?? null;
                            
                            $regDuplicate = $noRegistrasi && \App\Models\DataKoleksi::where('no_registrasi', $noRegistrasi)->exists();
                            $invDuplicate = $noInventaris && \App\Models\DataKoleksi::where('no_inventaris', $noInventaris)->exists();
                            
                            if ($regDuplicate || $invDuplicate) {
                                if ($regDuplicate) {
                                    $livewire->tempNewNoRegistrasi = \App\Models\DataKoleksi::generateNextNoRegistrasi();
                                    $livewire->tempOldNoRegistrasi = $noRegistrasi;
                                } else {
                                    $livewire->tempNewNoRegistrasi = null;
                                    $livewire->tempOldNoRegistrasi = null;
                                }
                                
                                if ($invDuplicate) {
                                    $livewire->tempNewNoInventaris = \App\Models\DataKoleksi::generateNextNoInventaris($kodeKoleksi);
                                    $livewire->tempOldNoInventaris = $noInventaris;
                                } else {
                                    $livewire->tempNewNoInventaris = null;
                                    $livewire->tempOldNoInventaris = null;
                                }
                                
                                $livewire->tempCreateAnother = false;
                                $livewire->tempIsSubmitting = false;
                                
                                $livewire->mountAction('confirmNoRegistrasiChanged');
                                
                                throw new \Filament\Support\Exceptions\Halt();
                            }
                        }),
                    Forms\Components\Wizard\Step::make('Tempat Penyimpanan')
                        ->schema([
                            Forms\Components\Select::make('ruang_penyimpanan')
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->options([
                                    'Storage' => 'Storage',
                                    'Non Storage' => 'Non Storage',
                                ])
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (string $state, Set $set) {
                                    if ($state === 'Non Storage') {
                                        $set('storage_id', null);
                                        $set('lantai_id', null);
                                        $set('no_lajur', null);
                                        $set('no_lemari', null);
                                        $set('no_laci', null);
                                        $set('no_slot', null);
                                    } else {
                                        $set('lokasi', null);
                                    }
                                }),

                            Forms\Components\Select::make('storage_id')
                                ->label('No. Storage')
                                ->preload()
                                ->options(Storage::query()->orderBy('id', 'asc')->pluck('nama', 'id'))
                                ->afterStateUpdated(fn(Set $set) => $set('lantai_id', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_slot', null))
                                ->live()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),

                            Forms\Components\Select::make('lantai_id')
                                ->label('No. Lantai')
                                ->options(fn(Get $get): Collection => Lantai::query()
                                    ->where('storage_id', $get('storage_id'))
                                    ->orderBy('id', 'asc')
                                    ->pluck('nama', 'id'))
                                ->preload()
                                ->afterStateUpdated(fn(Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_slot', null))
                                ->live()
                                ->columnSpan(2)
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_lajur')
                                ->maxLength(2)
                                ->rules(['regex:/^[0-9]+$/'])
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_lemari')
                                ->maxLength(2)
                                ->rules(['regex:/^[0-9]+$/'])
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_laci')
                                ->maxLength(2)
                                ->rules(['regex:/^[0-9]+$/'])
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_slot')
                                ->maxLength(2)
                                ->rules(['regex:/^[0-9]+$/'])
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('lokasi')
                                ->maxLength(255)
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Non Storage'),
                        ])->columns(4),
                    Forms\Components\Wizard\Step::make('Lokasi Temuan')
                        ->schema([
                            Forms\Components\Select::make('ditemukan')
                                ->options([
                                    'Dalam Negeri' => 'Dalam Negeri',
                                    'Luar Negeri' => 'Luar Negeri',
                                ])
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (Set $set) {
                                    $set('pulau', null);
                                    $set('propinsi', null);
                                    $set('kota', null);
                                    $set('kecamatan', null);
                                    $set('desa', null);
                                    $set('pulau_luar', null);
                                    $set('propinsi_luar', null);
                                    $set('kota_luar', null);
                                })
                                ->required(fn (string $operation): bool => $operation !== 'view'),
                            Forms\Components\Select::make('pulau')
                                ->options(fn(Get $get): array => match ($get('ditemukan')) {
                                    'Dalam Negeri' => [
                                        'SUMATERA' => 'SUMATERA',
                                        'JAWA dan MADURA' => 'JAWA dan MADURA',
                                        'NUSA TENGGARA dan TIMOR' => 'NUSA TENGGARA dan TIMOR',
                                        'KALIMANTAN' => 'KALIMANTAN',
                                        'SULAWESI' => 'SULAWESI',
                                        'MALUKU' => 'MALUKU',
                                        'IRIAN' => 'IRIAN',
                                    ],
                                    default => [],
                                })
                                ->preload()
                                ->live()
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                                ->afterStateUpdated(function (Set $set) {
                                    $set('propinsi', null);
                                    $set('kota', null);
                                    $set('kecamatan', null);
                                    $set('desa', null);
                                }),
                            // ✅ Provinsi - Dynamic from API filtered by Pulau
                            Forms\Components\Select::make('propinsi')
                                ->label('Provinsi')
                                ->options(function (Get $get) {
                                    if ($get('ditemukan') !== 'Dalam Negeri') {
                                        return [];
                                    }

                                    $pulau = $get('pulau');
                                    if (!$pulau) {
                                        return [];
                                    }

                                    // Mapping pulau to province code prefixes
                                    $provinsiPrefixes = match ($pulau) {
                                        'SUMATERA' => ['11', '12', '13', '14', '15', '16', '17', '18', '19', '21'],
                                        'JAWA dan MADURA' => ['31', '32', '33', '34', '35', '36'],
                                        'NUSA TENGGARA dan TIMOR' => ['51', '52', '53'],
                                        'KALIMANTAN' => ['61', '62', '63', '64', '65'],
                                        'SULAWESI' => ['71', '72', '73', '74', '75', '76'],
                                        'MALUKU' => ['81', '82'],
                                        'IRIAN' => ['91', '92', '93', '94', '95', '96'],
                                        default => [],
                                    };

                                    $wilayahService = app(WilayahApiService::class);
                                    $allProvinsi = $wilayahService->getProvinsi();

                                    // Filter provinces based on selected island
                                    return collect($allProvinsi)
                                        ->filter(function ($nama, $kode) use ($provinsiPrefixes) {
                                            return in_array($kode, $provinsiPrefixes);
                                        })
                                        ->mapWithKeys(fn($name) => [$name => $name])
                                        ->toArray();
                                })
                                ->searchable()
                                ->live()
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                                ->afterStateHydrated(function ($state, $record, Set $set) {
                                    $raw = $record ? $record->getRawOriginal('propinsi') : $state;
                                    if ($raw && is_numeric($raw)) {
                                        $allProvinsi = app(WilayahApiService::class)->getProvinsi();
                                        if (isset($allProvinsi[$raw])) {
                                            $set('propinsi', $allProvinsi[$raw]);
                                        }
                                    }
                                })
                                ->afterStateUpdated(function (Set $set) {
                                    $set('kota', null);
                                }),
                            // ✅ Kota - Dynamic from API based on Provinsi
                            Forms\Components\Select::make('kota')
                                ->label('Kota/Kabupaten')
                                ->options(function (Get $get) {
                                    if ($get('ditemukan') !== 'Dalam Negeri') {
                                        return [];
                                    }
                                    $provinsiName = $get('propinsi');
                                    if (!$provinsiName) {
                                        return [];
                                    }

                                    $wilayahService = app(WilayahApiService::class);
                                    $allProvinsi = $wilayahService->getProvinsi();

                                    // Try mapping name to ID
                                    $provinsiId = array_search(strtoupper($provinsiName), $allProvinsi);
                                    if (!$provinsiId) {
                                        // Fallback to legacy ID
                                        $provinsiId = $provinsiName;
                                    }

                                    $cities = $wilayahService->getKotaByProvinsi($provinsiId);
                                    return collect($cities)
                                        ->mapWithKeys(fn($name) => [$name => $name])
                                        ->toArray();
                                })
                                ->searchable()
                                ->live()
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                                ->afterStateHydrated(function ($state, $record, Get $get, Set $set) {
                                    $raw = $record ? $record->getRawOriginal('kota') : $state;
                                    if ($raw && (preg_match('/^\d+\.\d+$/', $raw) || is_numeric($raw))) {
                                        $provinsiName = $get('propinsi');
                                        
                                        $provinsiId = null;
                                        $allProvinsi = app(WilayahApiService::class)->getProvinsi();
                                        if ($provinsiName && !is_numeric($provinsiName)) {
                                            $provinsiId = array_search(strtoupper($provinsiName), $allProvinsi);
                                        } else {
                                            $provinsiId = $provinsiName;
                                        }

                                        if ($provinsiId) {
                                            $cities = app(WilayahApiService::class)->getKotaByProvinsi($provinsiId);
                                            if (isset($cities[$raw])) {
                                                $set('kota', $cities[$raw]);
                                            }
                                        }
                                    }
                                }),
                            
                            // ✅ Luar Negeri Fields
                            Forms\Components\TextInput::make('pulau_luar')
                                ->label('Negara/Benua')
                                ->maxLength(25)
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                                ->dehydrated(false),
                            Forms\Components\TextInput::make('propinsi_luar')
                                ->label('Provinsi / Negara Bagian')
                                ->maxLength(50)
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                                ->dehydrated(false),
                            Forms\Components\TextInput::make('kota_luar')
                                ->label('Kota')
                                ->maxLength(35)
                                ->visible(fn(Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                                ->dehydrated(false),
                            Forms\Components\TextInput::make('alamat')
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('latitude')
                                ->helperText('Format derajat desimal. Contoh: -6.1754'),
                            Forms\Components\TextInput::make('longitude')
                                ->helperText('Format derajat desimal. Contoh: 106.8272'),
                            Forms\Components\TextInput::make('elevasi')
                                ->numeric()
                                ->suffix('mdpl')
                                ->helperText('Dalam meter (mdpl). Contoh: 750'),
                            // Forms\Components\Select::make('peta')
                            //     ->label('Peta')
                            //     ->multiple()
                            //     ->options([
                            //         'Rupabumi' => 'Rupabumi',
                            //         'Geologi' => 'Geologi',
                            //         'Blad' => 'Blad',
                            //         'Lainnya' => 'Lainnya',
                            //     ])
                            //     ->preload(),
                            Forms\Components\Select::make('skala')
                                ->options([
                                    '1:10000' => '1:10000',
                                    '1:25000' => '1:25000',
                                    '1:50000' => '1:50000',
                                    '1:100000' => '1:100000',
                                    '1:250000' => '1:250000',
                                    '1:500000' => '1:500000',
                                    '1:1000000' => '1:1000000',
                                ])
                                ->columnSpan(2),

                            Forms\Components\TextInput::make('lembar_peta_geologi')
                                ->label('Lembar Peta Geologi')
                                ->maxLength(50)
                                ->columnSpan(2),

                            Forms\Components\Select::make('cara_perolehan')
                                ->options([
                                    'Pembelian' => 'Pembelian',
                                    'Pembuatan' => 'Pembuatan',
                                    'Hibah' => 'Hibah',
                                    'Barter' => 'Barter',
                                    'Penyelidikan Geologi' => 'Penyelidikan Geologi',
                                    'Ekskavasi' => 'Ekskavasi',
                                ])
                                // ->required()
                                ->columnSpan(2),

                            // Baris baru dengan 4 kolom (dibagi menjadi tgl, bulan, tahun perolehan)
                            Forms\Components\Grid::make(3)
                                ->schema([
                                    Forms\Components\TextInput::make('tgl_perolehan')
                                        ->label('Tgl Perolehan')
                                        ->numeric(fn (string $operation): bool => $operation !== 'view')
                                        ->nullable()
                                        ->minValue(fn (string $operation): ?int => $operation !== 'view' ? 1 : null)
                                        ->maxValue(fn (string $operation): ?int => $operation !== 'view' ? 31 : null)
                                        ->placeholder('HH')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Forms\Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = \App\Models\DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('tgl_perolehan', $parsed['tgl']);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('bulan_perolehan')
                                        ->label('Bulan Perolehan')
                                        ->numeric(fn (string $operation): bool => $operation !== 'view')
                                        ->nullable()
                                        ->minValue(fn (string $operation): ?int => $operation !== 'view' ? 1 : null)
                                        ->maxValue(fn (string $operation): ?int => $operation !== 'view' ? 12 : null)
                                        ->placeholder('BB')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Forms\Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = \App\Models\DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('bulan_perolehan', $parsed['bulan']);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('tahun_perolehan_input')
                                        ->label('Tahun Perolehan')
                                        ->numeric(fn (string $operation): bool => $operation !== 'view')
                                        ->nullable()
                                        ->minValue(fn (string $operation): ?int => $operation !== 'view' ? 1000 : null)
                                        ->maxValue(fn (string $operation): ?int => $operation !== 'view' ? date('Y') + 10 : null)
                                        ->placeholder('TTTT')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Forms\Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = \App\Models\DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('tahun_perolehan_input', $parsed['tahun']);
                                            }
                                        }),
                                    Forms\Components\Hidden::make('tahun_perolehan')
                                        ->dehydrated(true)
                                        ->dehydrateStateUsing(function ($state, Forms\Get $get) {
                                            $tgl = $get('tgl_perolehan');
                                            $bulan = $get('bulan_perolehan');
                                            $tahun = $get('tahun_perolehan_input');

                                            if (($tgl !== null && $tgl !== '') || ($bulan !== null && $bulan !== '') || ($tahun !== null && $tahun !== '')) {
                                                return json_encode([
                                                    'tgl' => $tgl !== null && $tgl !== '' ? (int)$tgl : null,
                                                    'bulan' => $bulan !== null && $bulan !== '' ? (int)$bulan : null,
                                                    'tahun' => $tahun !== null && $tahun !== '' ? (int)$tahun : null,
                                                ]);
                                            }
                                            return null;
                                        }),
                                ])
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('kolektor')
                                ->label('Kolektor')
                                // ->required()
                                ->maxLength(100)
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('kepemilikan_awal')
                                ->label('Kepemilikan Awal')
                                ->maxLength(255)
                                ->columnSpan(1),

                            Forms\Components\Textarea::make('publikasi')
                                ->label('Publikasi')
                                ->rows(3)
                                ->columnSpan(1),

                            // Sisa form input dengan layout yang disesuaikan
                            Forms\Components\TextInput::make('url')
                                ->label('URL')
                                ->url()
                                ->maxLength(255)
                                ->columnSpan(2),

                            Forms\Components\TextInput::make('determinator')
                                ->label('Determinator')
                                ->maxLength(255)
                                ->columnSpan(2),

                            Forms\Components\Textarea::make('keterangan')
                                ->label('Keterangan')
                                ->rows(3)
                                ->columnSpan(2),

                            Forms\Components\Select::make('status_koleksi')
                                ->label('Status Koleksi')
                                ->options([
                                    'Disimpan' => 'Disimpan',
                                    'Dipinjam' => 'Dipinjam',
                                    'Dikonservasi/ Diperbaiki' => 'Dikonservasi/ Diperbaiki',
                                    'Dihapus' => 'Dihapus',
                                ])
                                ->required(fn (string $operation): bool => $operation !== 'view')
                                ->columnSpan(2),
                        ])->columns(4),
                    Forms\Components\Wizard\Step::make('Gambar/Audio/Video')
                        ->schema([
                            Forms\Components\FileUpload::make('gambar')
                                ->image()
                                ->multiple()
                                ->directory('storage')
                                ->maxSize(2048) // 2MB limit
                                ->openable()
                                ->nullable()
                                ->disk('public')
                                ->helperText('Format: JPG, JPEG, PNG. Maksimal: 2MB per file.'),
                            Forms\Components\FileUpload::make('audio')
                                ->directory('audio')
                                ->maxSize(5120) // 5MB limit
                                ->nullable()
                                ->disk('public')
                                ->helperText('Format: MP3, WAV, M4A. Maksimal: 5MB.'),
                            Forms\Components\FileUpload::make('video')
                                ->directory('video')
                                ->maxSize(10240) // 10MB limit
                                ->openable()
                                ->nullable()
                                ->downloadable()
                                ->disk('public')
                                ->helperText('Format: MP4, MOV, AVI. Maksimal: 10MB.'),
                            Forms\Components\FileUpload::make('document')
                                ->directory('document')
                                ->maxSize(2048) // 2MB limit
                                ->openable()
                                ->nullable()
                                ->downloadable()
                                ->acceptedFileTypes(['application/pdf'])
                                ->disk('public')
                                ->helperText('Format: PDF. Maksimal: 2MB.'),
                        ])->columns(2),
                ])
                ->submitAction(view('filament.components.wizard-submit'))
                ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kategori_bmn')
                    ->searchable()
                    ->sortable(),
                //Tables\Columns\TextColumn::make('nup_bmn')
                //    ->numeric(),
                Tables\Columns\TextColumn::make('no_registrasi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_inventaris')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_awal')
                    ->searchable(),
                Tables\Columns\TextColumn::make('satuan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kelompok_koleksi.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('jenis_koleksi.nama_jenis_koleksi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sub_jenis_koleksi.nama_subjenis_koleksi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('kode_koleksi'),
                Tables\Columns\TextColumn::make('storage.nama')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::padStorageNumber($state))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lantai.nama')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lajur')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lemari')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_laci')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_slot')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('ruang_penyimpanan')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lokasi')
                    ->label('Lokasi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('kondisi'),
                Tables\Columns\TextColumn::make('nama_koleksi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_formasi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('umur_geologi_bawah.kala')
                    ->label('Umur Geologi (Batas Bawah)')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('umur_geologi_atas.kala')
                    ->label('Umur Geologi (Batas Atas)')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('umur_geologi')
                    ->label('Umur Geologi (Ringkasan)')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('ditemukan')
                    ->sortable(),
                Tables\Columns\TextColumn::make('pulau')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('propinsi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kota')
                    ->searchable(),
                Tables\Columns\TextColumn::make('alamat')
                    ->searchable(),
                Tables\Columns\TextColumn::make('latitude'),
                Tables\Columns\TextColumn::make('longitude'),
                Tables\Columns\TextColumn::make('elevasi'),
                // Tables\Columns\TextColumn::make('peta'),
                Tables\Columns\TextColumn::make('skala'),
                Tables\Columns\TextColumn::make('lembar_peta_geologi'),
                Tables\Columns\TextColumn::make('cara_perolehan'),
                Tables\Columns\TextColumn::make('tahun_perolehan')
                    ->formatStateUsing(fn ($state) => \App\Models\DataKoleksi::formatTahunPerolehan($state))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('kolektor')
                    ->searchable()
                    ->sortable(),
                /*Tables\Columns\TextColumn::make('kepemilikan_awal')
                    ->searchable(),
                Tables\Columns\TextColumn::make('url')
                    ->searchable(),
                Tables\Columns\TextColumn::make('determinator')
                    ->searchable(),
                Tables\Columns\TextColumn::make('gambar_satu'),
                Tables\Columns\TextColumn::make('gambar_dua'),
                Tables\Columns\TextColumn::make('gambar_tiga'),
                Tables\Columns\TextColumn::make('audio'),
                Tables\Columns\TextColumn::make('video'),*/
                Tables\Columns\TextColumn::make('status_koleksi'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updater.name')
                    ->label('Updated By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('no_registrasi', 'desc')
            ->filters([
                //
            ])
            ->headerActions([
                ImportAction::make()->importer(DataKoleksiImporter::class)
                    ->chunkSize(1000)
                    ->label('Import CSV')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->button()
                    ->color('primary')
                    ->fileRules([
                        function () {
                            return function (string $attribute, mixed $value, \Closure $fail) {
                                if (! $value instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                                    return;
                                }

                                $filePath = $value->getRealPath();
                                if (! $filePath || ! file_exists($filePath)) {
                                    return;
                                }

                                $content = file_get_contents($filePath);
                                if (empty($content)) {
                                    return;
                                }

                                $firstLine = strtok($content, "\r\n");
                                if (empty($firstLine)) {
                                    return;
                                }

                                $delimiter = str_contains($firstLine, ';') ? ';' : ',';
                                $lines = preg_split('/\r\n|\r|\n/', $content);
                                $modified = false;
                                $cleanedLines = [];

                                foreach ($lines as $line) {
                                    $pattern = '/' . preg_quote($delimiter, '/') . '+\s*$/';
                                    $cleanedLine = preg_replace($pattern, '', $line);
                                    if ($cleanedLine !== $line) {
                                        $modified = true;
                                    }
                                    $cleanedLines[] = $cleanedLine;
                                }

                                if ($modified) {
                                    file_put_contents($filePath, implode("\n", $cleanedLines));
                                }
                            };
                        },
                    ]),
                ExportAction::make()->exporter(DataKoleksiExporter::class)
                    ->label('Export CSV')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->button()
                    ->color('primary'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->label('Export CSV')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->button()
                        ->exporter(DataKoleksiExporter::class),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /*public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Tabs::make('Tabs')
                    ->tabs([
                        Tabs\Tab::make('Informasi BMN & Koleksi')
                            ->schema([
                                TextEntry::make('jenis_koleksi.nama'),
                                TextEntry::make('kategori_bmn'),
                                TextEntry::make('nup_bmn'),
                                TextEntry::make('no_registrasi'),
                                TextEntry::make('no_inventaris'),
                                TextEntry::make('no_awal'),
                                TextEntry::make('satuan'),
                                TextEntry::make('sub_jenis_koleksi.nama_sub_jenis_koleksi'),
                                TextEntry::make('kode_koleksi'),
                                TextEntry::make('kondisi'),
                                TextEntry::make('nama_koleksi'),
                                TextEntry::make('nama_formasi'),
                                TextEntry::make('umur_geologi'),
                                TextEntry::make('deskripsi_koleksi')
                                    ->columnSpanFull(),
                            ])->columns(3),
                    ])
            ]);
    }*/

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDataKoleksis::route('/'),
            'create' => Pages\CreateDataKoleksi::route('/create'),
            'view' => Pages\ViewDataKoleksi::route('/{record}'),
            'edit' => Pages\EditDataKoleksi::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_any_data::koleksi') ?? false;
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('view_data::koleksi') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_data::koleksi') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('update_data::koleksi') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('delete_data::koleksi') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('delete_any_data::koleksi') ?? false;
    }

    public static function canReplicate($record): bool
    {
        return auth()->user()?->can('replicate_data::koleksi') ?? false;
    }

    public static function canReorder(): bool
    {
        return auth()->user()?->can('reorder_data::koleksi') ?? false;
    }

    public static function canRestore($record): bool
    {
        return auth()->user()?->can('restore_data::koleksi') ?? false;
    }

    public static function canRestoreAny(): bool
    {
        return auth()->user()?->can('restore_any_data::koleksi') ?? false;
    }

    public static function canForceDelete($record): bool
    {
        return auth()->user()?->can('force_delete_data::koleksi') ?? false;
    }

    public static function canForceDeleteAny(): bool
    {
        return auth()->user()?->can('force_delete_any_data::koleksi') ?? false;
    }
}
