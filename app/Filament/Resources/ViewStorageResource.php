<?php

namespace App\Filament\Resources;

use Livewire\Component;
use App\Filament\Resources\ViewStorageResource\Pages;
use App\Filament\Resources\ViewStorageResource\Pages\CreateViewStorage;
use App\Filament\Resources\ViewStorageResource\RelationManagers;
use App\Filament\Resources\StorageResource\Pages\ViewStorage;
use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KategoriBmn;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Collection;
use Filament\Tables\Filters\Filter;


class ViewStorageResource extends Resource
{
    use \Livewire\WithFileUploads;

    protected static ?string $model = DataKoleksi::class;
    //protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Lihat Data Storage';
    protected static ?string $navigationGroup = 'Master Data';
    protected static ?string $pluralModelLabel = 'Lihat Data Storage';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'lihat-data-storage';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Informasi Koleksi')
                        ->schema([
                            Forms\Components\Select::make('kelompok_koleksi_id')
                                ->label('Kelompok Koleksi')
                                //->relationship(name: 'jenis_koleksi', titleAttribute: 'nama')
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
                                ->afterStateUpdated(fn(Set $set) => $set('jenis_koleksi_id', null))
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kategori_bmn')
                                ->readOnly()
                                ->label('Kategori BMN'),
                            Forms\Components\TextInput::make('nup_bmn')
                                ->label('NUP BMN')
                                ->numeric(),
                            Forms\Components\TextInput::make('no_registrasi')
                                ->required(false)
                                ->unique(ignoreRecord: true)
                                ->maxLength(12),
                            Forms\Components\TextInput::make('no_inventaris')
                                ->required(false)
                                ->maxLength(9)
                                ->unique(ignoreRecord: true),
                            Forms\Components\TextInput::make('no_awal')
                                ->required(false)
                                ->unique(ignoreRecord: true)
                                ->maxLength(10),
                            Forms\Components\Select::make('satuan')
                                ->required(false)
                                ->options([
                                    'Buah' => 'Buah',
                                    'Unit' => 'Unit',
                                    'Set' => 'Set',
                                ]),
                            Forms\Components\Select::make('jenis_koleksi_id')
                                ->label('Jenis Koleksi')
                                ->options(fn(Get $get): Collection => JenisKoleksi::query()
                                    ->where('kelompok_koleksi_id', $get('kelompok_koleksi_id'))
                                    ->pluck('nama_jenis_koleksi', 'id'))
                                ->preload()
                                ->reactive()
                                ->afterStateUpdated(fn(Set $set) => $set('sub_jenis_koleksi_id', null))
                                ->afterStateUpdated(fn(Set $set) => $set('kode_koleksi', null))
                                ->required(false),
                            Forms\Components\Select::make('sub_jenis_koleksi_id')
                                ->label('Sub Jenis Koleksi')
                                ->options(fn(Get $get): Collection => SubJenisKoleksi::query()
                                    ->where('jenis_koleksi_id', $get('jenis_koleksi_id'))
                                    ->pluck('nama_subjenis_koleksi', 'id'))
                                ->preload()
                                ->live()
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
                            Forms\Components\TextInput::make('nama_koleksi')
                                ->maxLength(35),
                            Forms\Components\TextInput::make('nama_formasi')
                                ->maxLength(50),
                            Forms\Components\TextInput::make('umur_geologi')
                                ->maxLength(25),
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
                                ->afterStateUpdated(fn(Set $set) => $set('storage_id', null))
                                ->afterStateUpdated(fn(Set $set) => $set('lantai_id', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_slot', null)),
                            Forms\Components\Select::make('storage_id')
                                ->label('No. Storage')
                                ->preload()
                                ->options(Storage::query()->pluck(column: 'nama', key: 'id'))
                                ->afterStateUpdated(fn(Set $set) => $set('lantai_id', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_slot', null))
                                ->live(),
                            Forms\Components\Select::make('lantai_id')
                                ->label('No. Lantai')
                                ->options(fn(Get $get): Collection => Lantai::query()
                                    ->where('storage_id', $get('storage_id'))
                                    ->pluck('nama', 'id'))
                                ->preload()
                                ->afterStateUpdated(fn(Set $set) => $set('no_lajur', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_lemari', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_laci', null))
                                ->afterStateUpdated(fn(Set $set) => $set('no_slot', null))
                                ->live()
                                ->columnSpan(2),
                            Forms\Components\TextInput::make('no_lajur')
                                ->numeric(),
                            Forms\Components\TextInput::make('no_lemari')
                                ->numeric(),
                            Forms\Components\TextInput::make('no_laci')
                                ->numeric(),
                            Forms\Components\TextInput::make('no_slot')
                                ->numeric(),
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
                                ->afterStateUpdated(fn(Set $set) => $set('pulau', null))
                                ->afterStateUpdated(fn(Set $set) => $set('propinsi', null))
                                ->afterStateUpdated(fn(Set $set) => $set('kota', null))
                                ->required(false),
                            Forms\Components\Select::make('pulau')
                                ->options(fn(Get $get): array => match ($get('ditemukan')) {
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
                                ->afterStateUpdated(fn(Set $set) => $set('propinsi', null))
                                ->afterStateUpdated(fn(Set $set) => $set('kota', null)),
                            Forms\Components\Select::make('propinsi')
                                ->options(fn(Get $get): array => match ($get('pulau')) {
                                    'BALI dan NUSA TENGGARA' => [
                                        'Bali' => 'Bali',
                                        'Nusa Tenggara Barat' => 'Nusa Tenggara Barat',
                                        'Nusa Tenggara Timur' => 'Nusa Tenggara Timur',
                                    ],
                                    'JAWA' => [
                                        'Banten' => 'Banten',
                                        'Daerah Istimewa Yogyakarta' => 'Daerah Istimewa Yogyakartat',
                                        'Jakarta' => 'Jakarta',
                                        'Jawa Barat' => 'Jawa Barat',
                                        'Jawa Tengah' => 'Jawa Tengah',
                                        'Jawa Timur' => 'Jawa Timur',
                                    ],
                                    'KALIMANTAN' => [
                                        'Kalimantan Barat' => 'Kalimantan Barat',
                                        'Kalimantan Selatan' => 'Kalimantan Selatan',
                                        'Kalimantan Tengah' => 'Kalimantan Tengah',
                                        'Kalimantan Timur' => 'Kalimantan Timur',
                                        'Kalimantan Utara' => 'Kalimantan Utara',
                                    ],
                                    'MALUKU dan PAPUA' => [
                                        'Maluku Utara' => 'Maluku Utara',
                                        'Maluku' => 'Maluku',
                                        'Papua Barat Daya' => 'Papua Barat Daya',
                                        'Papua' => 'Papua',
                                    ],
                                    'SULAWESI' => [
                                        'Gorontalo' => 'Gorontalo',
                                        'Sulawesi Selatan' => 'Sulawesi Selatan',
                                        'Sulawesi Tengah' => 'Sulawesi Tengah',
                                        'Sulawesi Tenggara' => 'Sulawesi Tenggara',
                                        'Sulawesi Utara' => 'Sulawesi Utara',
                                    ],
                                    'SUMATERA' => [
                                        'Aceh' => 'Aceh',
                                        'Bangka Belitung' => 'Bangka Belitung',
                                        'Bengkulu' => 'Bengkulu',
                                        'Jambi' => 'Jambi',
                                        'Kepulauan Riau' => 'Kepulauan Riau',
                                        'Lampung' => 'Lampung',
                                        'Riau' => 'Riau',
                                        'Sumatera Barat' => 'Sumatera Barat',
                                        'Sumatera Selatan' => 'Sumatera Selatan',
                                        'Sumatera Utara' => 'Sumatera Utara',
                                    ],
                                    default => [],
                                })
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn(Set $set) => $set('kota', null)),
                            Forms\Components\Select::make('kota')
                                ->options(fn(Get $get): array => match ($get('propinsi')) {
                                    'Aceh' => [
                                        'Banda Aceh' => 'Banda Aceh',
                                        'Langsa' => 'Langsa',
                                        'Lhokseumawe' => 'Lhokseumawe',
                                        'Sabang' => 'Sabang',
                                        'Subulussalam' => 'Subulussalam',
                                    ],
                                    'Bali' => [
                                        'Denpasar' => 'Denpasar',
                                    ],
                                    'Bangka Belitung' => [
                                        'Pangkal Pinang' => 'Pangkal Pinang',
                                    ],
                                    'Banten' => [
                                        'Cilegon' => 'Cilegon',
                                        'Serang' => 'Serang',
                                        'Tangerang Selatan' => 'Tangerang Selatan',
                                        'Tangerang' => 'Tangerang',
                                    ],
                                    'Bengkulu' => [
                                        'Bengkulu' => 'Bengkulu',
                                    ],
                                    'Daerah Istimewa Yogyakarta' => [
                                        'Yogyakarta' => 'Yogyakarta',
                                    ],
                                    'Gorontola' => [
                                        'Gorontola' => 'Gorontola',
                                    ],
                                    'Jakarta' => [
                                        'Kota Administrasi Jakarta Barat' => 'Kota Administrasi Jakarta Barat',
                                        'Kota Administrasi Jakarta Pusat' => 'Kota Administrasi Jakarta Pusat',
                                        'Kota Administrasi Jakarta Timur' => 'Kota Administrasi Jakarta Timur',
                                        'Kota Administrasi Jakarta Selatan' => 'Kota Administrasi Jakarta Selatan',
                                        'Kota Administrasi Jakarta Utara' => 'Kota Administrasi Jakarta Utara',
                                    ],
                                    'Jambi' => [
                                        'Sungai Penuh' => 'Sungai Penuh',
                                        'Jambi' => 'Jambi',
                                    ],
                                    'Jawa Barat' => [
                                        'Bandung' => 'Bandung',
                                        'Bekasi' => 'Bekasi',
                                        'Bogor' => 'Bogor',
                                        'Cimahi' => 'Cimahi',
                                        'Cirebon' => 'Cirebon',
                                        'Depok' => 'Depok',
                                        'Sukabumi' => 'Sukabumi',
                                        'Tasikmalaya' => 'Tasikmalaya',
                                        'Banjar' => 'Banjar',
                                    ],
                                    'Jawa Tengah' => [
                                        'Magelang' => 'Magelang',
                                        'Pekalongan' => 'Pekalongan',
                                        'Salatiga' => 'Salatiga',
                                        'Semarang' => 'Semarang',
                                        'Surakarta' => 'Surakarta',
                                        'Tegal' => 'Tegal',
                                    ],
                                    'Jawa Timur' => [
                                        'Batu' => 'Batu',
                                        'Blitar' => 'Blitar',
                                        'Kediri' => 'Kediri',
                                        'Madiun' => 'Madiun',
                                        'Malang' => 'Malang',
                                        'Mojokerto' => 'Mojokerto',
                                        'Pasuruan' => 'Pasuruan',
                                        'Probolinggo' => 'Probolinggo',
                                        'Surabaya' => 'Surabaya',
                                    ],
                                    'Kalimantan Barat' => [
                                        'Pontianak' => 'Pontianak',
                                        'Singkawang' => 'Singkawang',
                                    ],
                                    'Kalimantan Selatan' => [
                                        'Banjarbaru' => 'Banjarbaru',
                                        'Banjarmasin' => 'Banjarmasin',
                                    ],
                                    'Kalimantan Tengah' => [
                                        'Palangka Raya' => 'Palangka Raya',
                                    ],
                                    'Kalimantan Timur' => [
                                        'Balikpapan' => 'Balikpapan',
                                        'Bontang' => 'Bontang',
                                        'Samarinda' => 'Samarinda',
                                        'Nusantara' => 'Nusantara',
                                    ],
                                    'Kalimantan Utara' => [
                                        'Tarakan' => 'Tarakan',
                                    ],
                                    'Kepulauan Riau' => [
                                        'Batam' => 'Batam',
                                        'Tanjungpinang' => 'Tanjungpinang',
                                    ],
                                    'Lampung' => [
                                        'Bandar Lampung' => 'Bandar Lampung',
                                        'Metro' => 'Metro',
                                    ],
                                    'Maluku Utara' => [
                                        'Ternate' => 'Ternate',
                                        'Tidore Kepulauan' => 'Tidore Kepulauan',
                                    ],
                                    'Maluku' => [
                                        'Ambon' => 'Ambon',
                                        'Tual' => 'Tual',
                                    ],
                                    'Nusa Tenggara Barat' => [
                                        'Bima' => 'Bima',
                                        'Mataram' => 'Mataram',
                                    ],
                                    'Nusa Tenggara Timur' => [
                                        'Kupang' => 'Kupang',
                                    ],
                                    'Papua Barat Daya' => [
                                        'Sorong' => 'Sorong',
                                    ],
                                    'Papua' => [
                                        'Jayapura' => 'Jayapura',
                                    ],
                                    'Riau' => [
                                        'Dumai' => 'Dumai',
                                        'Pekanbaru' => 'Pekanbaru',
                                    ],
                                    'Sulawesi Selatan' => [
                                        'Makassar' => 'Makassar',
                                        'Palopo' => 'Palopo',
                                        'Parepare' => 'Parepare',
                                    ],
                                    'Sulawesi Tengah' => [
                                        'Palu' => 'Palu',
                                    ],
                                    'Sulawesi Tenggara' => [
                                        'Baubau' => 'Baubau',
                                        'Kendari' => 'Kendari',
                                    ],
                                    'Sulawesi Utara' => [
                                        'Bitung' => 'Bitung',
                                        'Kotamobagu' => 'Kotamobagu',
                                        'Manado' => 'Manado',
                                        'Tomohon' => 'Tomohon',
                                    ],
                                    'Sumatera Barat' => [
                                        'Bukittinggi' => 'Bukittinggi',
                                        'Padang' => 'Padang',
                                        'Padang Panjang' => 'Padang Panjang',
                                        'Pariaman' => 'Pariaman',
                                        'Payakumbuh' => 'Payakumbuh',
                                        'Sawahlunto' => 'Sawahlunto',
                                        'Solok' => 'Solok',
                                    ],
                                    'Sumatera Selatan' => [
                                        'Lubuklinggau' => 'Lubuklinggau',
                                        'Pagar Alam' => 'Pagar Alam',
                                        'Palembang' => 'Palembang',
                                        'Prabumulih' => 'Prabumulih',
                                    ],
                                    'Sumatera Utara' => [
                                        'Binjai' => 'Binjai',
                                        'Gunungsitoli' => 'Gunungsitoli',
                                        'Medan' => 'Medan',
                                        'Padangsidimpuan' => 'Padangsidimpuan',
                                        'Pematangsiantar' => 'Pematangsiantar',
                                        'Sibolga' => 'Sibolga',
                                        'Tanjungbalai' => 'Tanjungbalai',
                                        'Tebing Tinggi' => 'Tebing Tinggi',
                                    ],
                                    default => [],
                                })
                                ->preload()
                                ->live(),
                            Forms\Components\TextInput::make('alamat')
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('latitude'),
                            Forms\Components\TextInput::make('longitude'),
                            Forms\Components\TextInput::make('elevasi'),
                            Forms\Components\Select::make('peta')
                                ->options([
                                    'Rupabumi' => 'Rupabumi',
                                    'Geologi' => 'Geologi',
                                    'Blad' => 'Blad',
                                    'Luar Negeri' => 'Luar Negeri',
                                ]),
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
                            Forms\Components\TextInput::make('lembar_peta')
                                ->maxLength(50),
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
                            // Dibagi menjadi tgl, bulan, tahun perolehan
                            Forms\Components\Grid::make(3)
                                ->schema([
                                    Forms\Components\TextInput::make('tgl_perolehan')
                                        ->label('Tgl Perolehan')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(31)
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
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(12)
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
                                        ->numeric()
                                        ->minValue(1000)
                                        ->maxValue(date('Y') + 10)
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
                                ->maxLength(50)
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('kepemilikan_awal')
                                ->maxLength(50),
                            Forms\Components\Textarea::make('publikasi'),
                            Forms\Components\TextInput::make('url')
                                ->url()
                                ->maxLength(255),
                            Forms\Components\TextInput::make('determinator')
                                ->maxLength(255)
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
                                ->disk('public'),
                            Forms\Components\FileUpload::make('audio')
                                ->directory('audio')
                                ->disk('public'),
                            Forms\Components\FileUpload::make('video')
                                ->directory('video')
                                //->previewable(true)
                                ->openable()
                                ->downloadable()
                                ->disk('public'),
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
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lantai.nama')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lajur')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_lemari')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_laci')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_slot')
                    ->numeric()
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
            ])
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

                        Forms\Components\Select::make('storage_id')
                            ->relationship('storage', 'nama')
                            ->preload()
                            ->label('Storage')
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('lantai_id')
                            ->label('Lantai')
                            ->options(function (Get $get) {
                                $storageId = $get('storage_id');
                                if (!$storageId) return [];
                                return \App\Models\Lantai::where('storage_id', $storageId)->pluck('nama', 'id');
                            })
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_lajur')
                            ->label('No Lajur')
                            ->options(array_combine(range(1, 8), range(1, 8)))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_lemari')
                            ->label('No Lemari')
                            ->options(array_combine(range(1, 14), range(1, 14)))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_laci')
                            ->label('No Laci')
                            ->options(array_combine(range(1, 11), range(1, 11)))
                            ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                            ->columns(2),

                        Forms\Components\Select::make('no_slot')
                            ->label('No Slot')
                            ->options(array_combine(range(1, 14), range(1, 14)))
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
                            ->when($data['storage_id'] ?? null, function (Builder $query, $storageId) {
                                return $query->where('storage_id', $storageId);
                            })
                            ->when($data['lantai_id'] ?? null, function (Builder $query, $lantaiId) {
                                return $query->where('lantai_id', $lantaiId);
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
                                return $query->where('lokasi', 'like', "%{$lokasi}%");
                            });
                    })

                    ->indicator(function (array $data): ?string {
                        if (! empty($data['ruang_penyimpanan'])) {
                            if ($data['ruang_penyimpanan'] === 'Storage') {
                                $label = 'Storage';
                                if (!empty($data['storage_id'])) {
                                    $storage = \App\Models\Storage::find($data['storage_id']);
                                    $label .= ' - ' . ($storage?->nama ?? '');
                                }
                                if (!empty($data['lantai_id'])) {
                                    $lantai = \App\Models\Lantai::find($data['lantai_id']);
                                    $label .= ' / Lantai: ' . ($lantai?->nama ?? '');
                                }
                                if (!empty($data['no_lajur'])) $label .= ' / Lajur: ' . $data['no_lajur'];
                                if (!empty($data['no_lemari'])) $label .= ' / Lemari: ' . $data['no_lemari'];
                                if (!empty($data['no_laci'])) $label .= ' / Laci: ' . $data['no_laci'];
                                if (!empty($data['no_slot'])) $label .= ' / Slot: ' . $data['no_slot'];
                                return $label;
                            }
                            if ($data['ruang_penyimpanan'] === 'Non Storage' && !empty($data['lokasi_search'])) {
                                return 'Lokasi mengandung: ' . $data['lokasi_search'];
                            }
                            return 'Ruang: ' . $data['ruang_penyimpanan'];
                        }
                        return null;
                    })->columns(6),
                    
                ], layout: FiltersLayout::AboveContent)
                ->filtersFormColumns(1)
                
                ->actions([
                Tables\Actions\ViewAction::make(),
                //Tables\Actions\EditAction::make(),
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
            //'create' => Pages\CreateViewStorage::route('/create'),
            //'view' => Pages\ViewViewStorage::route('/{record}'),
            //'edit' => Pages\EditViewStorage::route('/{record}/edit'),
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

