<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViewStorageResource\Pages;
use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Services\WilayahApiService;
use App\Support\Uploads;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\WithFileUploads;

class ViewStorageResource extends Resource
{
    use WithFileUploads;

    protected static ?string $model = DataKoleksi::class;

    protected static ?string $modelLabel = 'Lihat Data Storage';

    // protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Lihat Data Storage';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $pluralModelLabel = 'Lihat Data Storage';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'lihat-data-storage';

    /**
     * Two-digit filter options (e.g. 1..8 => "01".."08") matching the stored text values.
     */
    protected static function paddedNumberOptions(int $max): array
    {
        return collect(range(1, $max))
            ->mapWithKeys(function (int $n) {
                $padded = str_pad((string) $n, 2, '0', STR_PAD_LEFT);

                return [$padded => $padded];
            })
            ->all();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Informasi Koleksi')
                        ->schema([
                            Forms\Components\Select::make('kelompok_koleksi_id')
                                ->label('Kelompok Koleksi')
                                ->required(false)
                                ->preload()
                                ->options(KelompokKoleksi::query()->pluck(column: 'name', key: 'id'))
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $koleksi = KelompokKoleksi::find($state);
                                    if ($koleksi) {
                                        $set('kategori_bmn', $koleksi->kategori_bmn);
                                    }
                                })
                                ->reactive()
                                ->afterStateUpdated(fn (Set $set) => $set('jenis_koleksi_id', null))
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kategori_bmn')
                                ->readOnly()
                                ->label('Kategori BMN'),
                            Forms\Components\TextInput::make('nup_bmn')
                                ->label('NUP BMN'),
                            Forms\Components\TextInput::make('no_registrasi')
                                ->required(false),
                            Forms\Components\TextInput::make('no_inventaris')
                                ->required(false),
                            Forms\Components\TextInput::make('no_awal')
                                ->required(false),
                            Forms\Components\Select::make('satuan')
                                ->required(false)
                                ->options([
                                    'Buah' => 'Buah',
                                    'Unit' => 'Unit',
                                    'Set' => 'Set',
                                ]),
                            Forms\Components\Select::make('jenis_koleksi_id')
                                ->label('Jenis Koleksi')
                                ->options(fn (Get $get): Collection => JenisKoleksi::query()
                                    ->where('kelompok_koleksi_id', $get('kelompok_koleksi_id'))
                                    ->pluck('nama_jenis_koleksi', 'id'))
                                ->preload()
                                ->reactive()
                                ->afterStateUpdated(fn (Set $set) => $set('sub_jenis_koleksi_id', null))
                                ->afterStateUpdated(fn (Set $set) => $set('kode_koleksi', null))
                                ->required(false),
                            Forms\Components\Select::make('sub_jenis_koleksi_id')
                                ->label('Sub Jenis Koleksi')
                                ->options(fn (Get $get): Collection => SubJenisKoleksi::query()
                                    ->where('jenis_koleksi_id', $get('jenis_koleksi_id'))
                                    ->pluck('nama_subjenis_koleksi', 'id'))
                                ->preload()
                                ->live()
                                ->placeholder(function (Get $get): string {
                                    $jenisId = $get('jenis_koleksi_id');
                                    if (blank($jenisId)) {
                                        return 'Pilih Sub Jenis Koleksi';
                                    }

                                    $hasSub = SubJenisKoleksi::query()
                                        ->where('jenis_koleksi_id', $jenisId)
                                        ->exists();

                                    return $hasSub ? 'Pilih Sub Jenis Koleksi' : 'Tidak ada sub jenis koleksi';
                                })
                                ->helperText(function (Get $get): ?string {
                                    $jenisId = $get('jenis_koleksi_id');
                                    if (blank($jenisId)) {
                                        return null;
                                    }

                                    $hasSub = SubJenisKoleksi::query()
                                        ->where('jenis_koleksi_id', $jenisId)
                                        ->exists();

                                    if (! $hasSub) {
                                        return '⚠️ Jenis Koleksi ini belum memiliki Sub Jenis yang di-setup di Master Data.';
                                    }

                                    return null;
                                })
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $kode_koleksi = SubJenisKoleksi::find($state);
                                    if ($kode_koleksi) {
                                        $set('kode_koleksi', $kode_koleksi->kode);
                                    }
                                })
                                ->reactive()
                                ->required(false),
                            Forms\Components\TextInput::make('kode_koleksi')
                                ->readOnly(),
                            Forms\Components\Select::make('kondisi')
                                ->options([
                                    'Baik' => 'Baik',
                                    'Rusak Ringan' => 'Rusak Ringan',
                                    'Rusak Berat' => 'Rusak Berat',
                                ])
                                ->required(false),
                            Forms\Components\TextInput::make('nama_koleksi'),
                            Forms\Components\TextInput::make('nama_formasi'),
                            Forms\Components\TextInput::make('umur_geologi'),
                            Forms\Components\Textarea::make('deskripsi_koleksi')
                                ->columnSpanFull(),
                        ])->columns(3),
                    Forms\Components\Wizard\Step::make('Storage')
                        ->schema([
                            Forms\Components\Select::make('ruang_penyimpanan')
                                ->required(false)
                                ->options([
                                    'Storage' => 'Storage',
                                    'Non Storage' => 'Non Storage',
                                ])
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('storage_id', null))
                                ->afterStateUpdated(fn (Set $set) => $set('lantai_id', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_slot', null)),
                            Forms\Components\Select::make('storage_id')
                                ->label('No. Storage')
                                ->preload()
                                ->options(Storage::query()->pluck(column: 'nama', key: 'id'))
                                ->afterStateUpdated(fn (Set $set) => $set('lantai_id', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_slot', null))
                                ->live(),
                            Forms\Components\Select::make('lantai_id')
                                ->label('No. Lantai')
                                ->options(fn (Get $get): Collection => Lantai::query()
                                    ->where('storage_id', $get('storage_id'))
                                    ->pluck('nama', 'id'))
                                ->preload()
                                ->afterStateUpdated(fn (Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn (Set $set) => $set('no_slot', null))
                                ->live()
                                ->columnSpan(2),
                            Forms\Components\TextInput::make('no_lajur'),
                            Forms\Components\TextInput::make('no_lemari'),
                            Forms\Components\TextInput::make('no_laci'),
                            Forms\Components\TextInput::make('no_slot'),
                        ])->columns(4),
                    Forms\Components\Wizard\Step::make('Lokasi Temuan')
                        ->schema([
                            Forms\Components\Select::make('ditemukan')
                                ->options([
                                    'Dalam Negeri' => 'Dalam Negeri',
                                    'Luar Negeri' => 'Luar Negeri',
                                    'TD' => 'TD',
                                ])
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('pulau', null))
                                ->afterStateUpdated(fn (Set $set) => $set('propinsi', null))
                                ->afterStateUpdated(fn (Set $set) => $set('kota', null))
                                ->required(false),
                            Forms\Components\Select::make('pulau')
                                ->options(fn (Get $get): array => match ($get('ditemukan')) {
                                    'Dalam Negeri' => [
                                        'BALI dan NUSA TENGGARA' => 'BALI dan NUSA TENGGARA',
                                        'JAWA' => 'JAWA',
                                        'KALIMANTAN' => 'KALIMANTAN',
                                        'MALUKU dan PAPUA' => 'MALUKU dan PAPUA',
                                        'SULAWESI' => 'SULAWESI',
                                        'SUMATERA' => 'SUMATERA',
                                    ],
                                    default => [],
                                })
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('propinsi', null))
                                ->afterStateUpdated(fn (Set $set) => $set('kota', null)),
                            Forms\Components\Select::make('propinsi')
                                ->label('Provinsi')
                                ->options(function (Get $get) {
                                    if ($get('ditemukan') !== 'Dalam Negeri') {
                                        return [];
                                    }

                                    $pulau = $get('pulau');
                                    if (! $pulau) {
                                        return [];
                                    }

                                    $provinsiPrefixes = match ($pulau) {
                                        'SUMATERA' => ['11', '12', '13', '14', '15', '16', '17', '18', '19', '21'],
                                        'JAWA' => ['31', '32', '33', '34', '35', '36'],
                                        'BALI dan NUSA TENGGARA' => ['51', '52', '53'],
                                        'KALIMANTAN' => ['61', '62', '63', '64', '65'],
                                        'SULAWESI' => ['71', '72', '73', '74', '75', '76'],
                                        'MALUKU dan PAPUA' => ['81', '82', '91', '92', '93', '94', '95', '96'],
                                        default => [],
                                    };

                                    $wilayahService = app(WilayahApiService::class);
                                    $allProvinsi = $wilayahService->getProvinsi();

                                    return collect($allProvinsi)
                                        ->filter(function ($nama, $kode) use ($provinsiPrefixes) {
                                            return in_array($kode, $provinsiPrefixes);
                                        })
                                        ->mapWithKeys(fn ($name) => [$name => $name])
                                        ->toArray();
                                })
                                ->searchable()
                                ->live()
                                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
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
                            Forms\Components\Select::make('kota')
                                ->label('Kota/Kabupaten')
                                ->options(function (Get $get) {
                                    if ($get('ditemukan') !== 'Dalam Negeri') {
                                        return [];
                                    }
                                    $provinsiName = $get('propinsi');
                                    if (! $provinsiName) {
                                        return [];
                                    }

                                    $wilayahService = app(WilayahApiService::class);
                                    $allProvinsi = $wilayahService->getProvinsi();

                                    $provinsiId = array_search(strtoupper($provinsiName), $allProvinsi);
                                    if (! $provinsiId) {
                                        $provinsiId = $provinsiName;
                                    }

                                    $cities = $wilayahService->getKotaByProvinsi($provinsiId);

                                    return collect($cities)
                                        ->mapWithKeys(fn ($name) => [$name => $name])
                                        ->toArray();
                                })
                                ->searchable()
                                ->live()
                                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                                ->afterStateHydrated(function ($state, $record, Get $get, Set $set) {
                                    $raw = $record ? $record->getRawOriginal('kota') : $state;
                                    if ($raw && (preg_match('/^\d+\.\d+$/', $raw) || is_numeric($raw))) {
                                        $provinsiName = $get('propinsi');

                                        $provinsiId = null;
                                        $allProvinsi = app(WilayahApiService::class)->getProvinsi();
                                        if ($provinsiName && ! is_numeric($provinsiName)) {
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
                            Forms\Components\TextInput::make('alamat')
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('latitude'),
                            Forms\Components\TextInput::make('longitude'),
                            Forms\Components\TextInput::make('elevasi'),
                            Forms\Components\Select::make('skala')
                                ->options([
                                    '1:10000' => '1:10000',
                                    '1:25000' => '1:25000',
                                    '1:50000' => '1:50000',
                                    '1:100000' => '1:100000',
                                    '1:250000' => '1:250000',
                                    '1:500000' => '1:500000',
                                    '1:1000000' => '1:1000000',
                                ]),
                            Forms\Components\TextInput::make('lembar_peta_geologi')
                                ->label('Lembar Peta Geologi'),
                            Forms\Components\Select::make('cara_perolehan')
                                ->options([
                                    'Pembelian' => 'Pembelian',
                                    'Pembuatan' => 'Pembuatan',
                                    'Hibah' => 'Hibah',
                                    'Barter' => 'Barter',
                                    'Penyelidikan Geologi' => 'Penyelidikan Geologi',
                                    'Ekskavasi' => 'Ekskavasi',
                                ])
                                ->required(false),
                            Forms\Components\Grid::make(3)
                                ->schema([
                                    Forms\Components\TextInput::make('tgl_perolehan')
                                        ->label('Tgl Perolehan')
                                        ->nullable()
                                        ->placeholder('HH')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('tgl_perolehan', $parsed['tgl']);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('bulan_perolehan')
                                        ->label('Bulan Perolehan')
                                        ->nullable()
                                        ->placeholder('BB')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('bulan_perolehan', $parsed['bulan']);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('tahun_perolehan_input')
                                        ->label('Tahun Perolehan')
                                        ->nullable()
                                        ->placeholder('TTTT')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function ($state, $record, Set $set) {
                                            if ($record && $record->tahun_perolehan) {
                                                $parsed = DataKoleksi::parseTahunPerolehan($record->tahun_perolehan);
                                                $set('tahun_perolehan_input', $parsed['tahun']);
                                            }
                                        }),
                                    Forms\Components\Hidden::make('tahun_perolehan')
                                        ->dehydrated(true)
                                        ->dehydrateStateUsing(function ($state, Get $get) {
                                            $tgl = $get('tgl_perolehan');
                                            $bulan = $get('bulan_perolehan');
                                            $tahun = $get('tahun_perolehan_input');

                                            if (($tgl !== null && $tgl !== '') || ($bulan !== null && $bulan !== '') || ($tahun !== null && $tahun !== '')) {
                                                return json_encode([
                                                    'tgl' => $tgl !== null && $tgl !== '' ? (int) $tgl : null,
                                                    'bulan' => $bulan !== null && $bulan !== '' ? (int) $bulan : null,
                                                    'tahun' => $tahun !== null && $tahun !== '' ? (int) $tahun : null,
                                                ]);
                                            }

                                            return null;
                                        }),
                                ])
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kolektor')
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kepemilikan_awal'),
                            Forms\Components\Textarea::make('publikasi'),
                            Forms\Components\TextInput::make('url'),
                            Forms\Components\TextInput::make('determinator')
                                ->columnSpan(2),
                            Forms\Components\Textarea::make('keterangan')
                                ->columnSpan(2),
                            Forms\Components\Select::make('status_koleksi')
                                ->options([
                                    'Disimpan' => 'Disimpan',
                                    'Dipinjam' => 'Dipinjam',
                                    'Dikonservasi/ Diperbaiki' => 'Dikonservasi/ Diperbaiki',
                                    'Dihapus' => 'Dihapus',
                                ])->required(false),
                        ])->columns(4),
                    Forms\Components\Wizard\Step::make('Gambar/Audio/Video')
                        ->schema([
                            Forms\Components\FileUpload::make('gambar')
                                ->image()
                                ->multiple()
                                ->directory('storage')
                                ->openable()
                                ->disk(Uploads::diskName())
                                ->maxSize(2048)
                                ->rules(['nullable', 'mimes:jpeg,jpg,png,webp'])
                                ->live()
                                ->afterStateUpdated(function ($component, $livewire) {
                                    $livewire->resetErrorBag($component->getStatePath());
                                    $livewire->resetErrorBag($component->getName());
                                })
                                ->helperText('Format: JPG, JPEG, PNG. Maksimal: 2MB per file.'),
                            Forms\Components\FileUpload::make('audio')
                                ->directory('audio')
                                ->maxSize(5120)
                                ->disk(Uploads::diskName())
                                ->acceptedFileTypes([
                                    'audio/*',
                                    '.mp3',
                                    '.wav',
                                    '.m4a',
                                    '.aac',
                                    '.ogg',
                                    '.webm',
                                    'audio/mpeg',
                                    'audio/wav',
                                    'audio/x-wav',
                                    'audio/mp4',
                                    'audio/aac',
                                    'audio/ogg',
                                    'audio/x-m4a',
                                    'audio/m4a',
                                    'audio/mp3',
                                    'audio/webm',
                                ])
                                ->rules(['nullable', 'file', 'mimes:mp3,wav,m4a,aac,ogg,webm'])
                                ->live()
                                ->afterStateUpdated(function ($component, $livewire) {
                                    $livewire->resetErrorBag($component->getStatePath());
                                    $livewire->resetErrorBag($component->getName());
                                })
                                ->helperText('Format: MP3, WAV, M4A. Maksimal: 5MB.'),
                            Forms\Components\FileUpload::make('video')
                                ->directory('video')
                                ->maxSize(10240)
                                ->openable()
                                ->downloadable()
                                ->disk(Uploads::diskName())
                                ->acceptedFileTypes([
                                    'video/*',
                                    '.mp4',
                                    '.mov',
                                    '.avi',
                                    '.wmv',
                                    '.mkv',
                                    '.webm',
                                    'video/mp4',
                                    'video/quicktime',
                                    'video/x-msvideo',
                                    'video/avi',
                                    'video/mpeg',
                                    'video/webm',
                                    'video/ogg',
                                    'video/3gpp',
                                ])
                                ->rules(['nullable', 'file', 'mimes:mp4,mov,avi,wmv,mkv,webm'])
                                ->live()
                                ->afterStateUpdated(function ($component, $livewire) {
                                    $livewire->resetErrorBag($component->getStatePath());
                                    $livewire->resetErrorBag($component->getName());
                                })
                                ->helperText('Format: MP4, MOV, AVI. Maksimal: 10MB.'),
                        ])->columns(2),
                ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kategori_bmn')
                    ->searchable()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('nup_bmn')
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
                    ->formatStateUsing(fn ($state) => DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('lantai.nama')
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lajur')
                    ->formatStateUsing(fn ($state) => DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lemari')
                    ->formatStateUsing(fn ($state) => DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_laci')
                    ->formatStateUsing(fn ($state) => DataKoleksi::padStorageNumber($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_slot')
                    ->formatStateUsing(fn ($state) => DataKoleksi::padStorageNumber($state))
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
                Tables\Columns\TextColumn::make('umur_geologi')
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
                Tables\Columns\TextColumn::make('skala'),
                Tables\Columns\TextColumn::make('lembar_peta_geologi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('cara_perolehan'),
                Tables\Columns\TextColumn::make('tahun_perolehan')
                    ->formatStateUsing(fn ($state) => DataKoleksi::formatTahunPerolehan($state))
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
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'kelompok_koleksi:id,name',
                'jenis_koleksi:id,nama_jenis_koleksi',
                'sub_jenis_koleksi:id,nama_subjenis_koleksi',
                'storage:id,nama',
                'lantai:id,nama',
            ]))
            ->filters([
                Filter::make('storage_filter')
                    ->form([
                        Forms\Components\Select::make('ruang_penyimpanan')
                            ->label('Ruang Penyimpanan')
                            ->options([
                                'Storage' => 'Storage',
                                'Non Storage' => 'Non Storage',
                            ])
                            ->preload()
                            ->live()
                            ->columns(1),

                        // Nilai storage_id & lantai_id = UUID (tampil di URL), bukan ID.
                        Forms\Components\Select::make('storage_id')
                            ->options(fn () => Storage::query()->orderBy('nama')->pluck('nama', 'uuid'))
                            ->preload()
                            ->label('Storage')
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('lantai_id')
                            ->label('Lantai')
                            ->options(function (Get $get) {
                                $storageId = Storage::idForUuid($get('storage_id'));
                                if (! $storageId) {
                                    return [];
                                }

                                return Lantai::where('storage_id', $storageId)->pluck('nama', 'uuid');
                            })
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_lajur')
                            ->label('No Lajur')
                            ->options(self::paddedNumberOptions(8))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_lemari')
                            ->label('No Lemari')
                            ->options(self::paddedNumberOptions(14))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_laci')
                            ->label('No Laci')
                            ->options(self::paddedNumberOptions(11))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_slot')
                            ->label('No Slot')
                            ->options(self::paddedNumberOptions(14))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\TextInput::make('lokasi_search')
                            ->label('Cari Lokasi')
                            ->placeholder('Cari lokasi koleksi...')
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Non Storage')
                            ->columns(2),
                    ])
                    // gunakan array agar responsif dan lebih rapi
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['ruang_penyimpanan'] ?? null, function (Builder $query, $ruang) {
                                return $query->where('ruang_penyimpanan', $ruang);
                            })
                            ->when($data['storage_id'] ?? null, function (Builder $query, $storageUuid) {
                                return $query->whereIn('storage_id', Storage::whereUuid($storageUuid)->select('id'));
                            })
                            ->when($data['lantai_id'] ?? null, function (Builder $query, $lantaiUuid) {
                                return $query->whereIn('lantai_id', Lantai::whereUuid($lantaiUuid)->select('id'));
                            })
                            ->when($data['no_lajur'] ?? null, function (Builder $query, $noLajur) {
                                return $query->where('no_lajur', $noLajur);
                            })
                            ->when($data['no_lemari'] ?? null, function (Builder $query, $noLemari) {
                                return $query->where('no_lemari', $noLemari);
                            })
                            ->when($data['no_laci'] ?? null, function (Builder $query, $noLaci) {
                                return $query->where('no_laci', $noLaci);
                            })
                            ->when($data['no_slot'] ?? null, function (Builder $query, $noSlot) {
                                return $query->where('no_slot', $noSlot);
                            })
                            ->when($data['lokasi_search'] ?? null, function (Builder $query, $lokasi) {
                                return $query->whereLike('lokasi', "%{$lokasi}%");
                            });
                    })

                    ->indicator(function (array $data): ?string {
                        if (! empty($data['ruang_penyimpanan'])) {
                            if ($data['ruang_penyimpanan'] === 'Storage') {
                                $label = 'Storage';
                                if (! empty($data['storage_id'])) {
                                    $storage = Storage::whereUuid($data['storage_id'])->first();
                                    $label .= ' - '.DataKoleksi::padStorageNumber($storage?->nama ?? '');
                                }
                                if (! empty($data['lantai_id'])) {
                                    $lantai = Lantai::whereUuid($data['lantai_id'])->first();
                                    $label .= ' / Lantai: '.($lantai?->nama ?? '');
                                }
                                if (! empty($data['no_lajur'])) {
                                    $label .= ' / Lajur: '.DataKoleksi::padStorageNumber($data['no_lajur']);
                                }
                                if (! empty($data['no_lemari'])) {
                                    $label .= ' / Lemari: '.DataKoleksi::padStorageNumber($data['no_lemari']);
                                }
                                if (! empty($data['no_laci'])) {
                                    $label .= ' / Laci: '.DataKoleksi::padStorageNumber($data['no_laci']);
                                }
                                if (! empty($data['no_slot'])) {
                                    $label .= ' / Slot: '.DataKoleksi::padStorageNumber($data['no_slot']);
                                }

                                return $label;
                            }
                            if ($data['ruang_penyimpanan'] === 'Non Storage' && ! empty($data['lokasi_search'])) {
                                return 'Lokasi mengandung: '.$data['lokasi_search'];
                            }

                            return 'Ruang: '.$data['ruang_penyimpanan'];
                        }

                        return null;
                    })->columns(6),

            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
            /*Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),*/]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListViewStorages::route('/'),
            // 'create' => Pages\CreateViewStorage::route('/create'),
            // 'view' => Pages\ViewViewStorage::route('/{record}'),
            // 'edit' => Pages\EditViewStorage::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_any_view::storage') ?? false;
    }

    public static function canView($record): bool
    {
        return auth()->user()?->can('view_view::storage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canReplicate($record): bool
    {
        return false;
    }

    public static function canReorder(): bool
    {
        return false;
    }

    public static function canRestore($record): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function canForceDelete($record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }
}
