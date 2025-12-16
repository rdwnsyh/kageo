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
use phpDocumentor\Reflection\PseudoTypes\False_;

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
                                //->relationship(name: 'jenis_koleksi', titleAttribute: 'nama')
                                ->required()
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
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(12),
                            Forms\Components\TextInput::make('no_inventaris')
                                ->required()
                                ->maxLength(9)
                                ->unique(ignoreRecord: true),
                            Forms\Components\TextInput::make('no_awal')
                                // ->required()
                                // ->unique(ignoreRecord: true)
                                ->maxLength(27),
                            Forms\Components\Select::make('satuan')
                                ->required()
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
                                ->required(),
                            Forms\Components\Select::make('sub_jenis_koleksi_id')
                                ->label('Sub Jenis Koleksi')
                                ->options(fn(Get $get): Collection => ModelsSubJenisKoleksi::query()
                                    ->where('jenis_koleksi_id', $get('jenis_koleksi_id'))
                                    ->pluck('nama_subjenis_koleksi', 'id'))
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    $kode_koleksi = ModelsSubJenisKoleksi::find($state);
                                    if ($kode_koleksi) {
                                        $set('kode_koleksi', $kode_koleksi->kode);
                                    }
                                })
                                ->reactive()
                                ->required(),
                            Forms\Components\TextInput::make('kode_koleksi')
                                ->readOnly(),
                            Forms\Components\Select::make('kondisi')
                                ->options([
                                    'Baik' => 'Baik',
                                    'Rusak Ringan' => 'Rusak Ringan',
                                    'Rusak Berat' => 'Rusak Berat',
                                ])
                                ->required(),
                            Forms\Components\TextInput::make('nama_koleksi')
                                ->required()
                                ->maxLength(35),
                            Forms\Components\TextInput::make('nama_formasi')
                                ->maxLength(50),
                            Forms\Components\TextInput::make('umur_geologi')
                                ->maxLength(25),
                            Forms\Components\Textarea::make('deskripsi_koleksi')
                                ->columnSpanFull(),
                        ])->columns(3),
                    Forms\Components\Wizard\Step::make('Tempat Penyimpanan')
                        ->schema([
                            Forms\Components\Select::make('ruang_penyimpanan')
                                ->required()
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
                                ->numeric()
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_lemari')
                                ->maxLength(2)
                                ->numeric()
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_laci')
                                ->maxLength(2)
                                ->numeric()
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('no_slot')
                                ->maxLength(2)
                                ->numeric()
                                ->nullable()
                                ->visible(fn(Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
                            Forms\Components\TextInput::make('lokasi')
                                ->maxLength(35)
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
                                ->afterStateUpdated(fn(Set $set) => $set('pulau', null))
                                ->afterStateUpdated(fn(Set $set) => $set('propinsi', null))
                                ->afterStateUpdated(fn(Set $set) => $set('kota', null))
                                ->required(),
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
                            Forms\Components\Select::make('Provinsi')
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
                            Forms\Components\TextInput::make('kecamatan')
                                ->maxLength(255)
                                ->label('Kecamatan'),
                            Forms\Components\TextInput::make('desa')
                                ->maxLength(255)
                                ->label('Desa/Kelurahan'),
                            Forms\Components\TextInput::make('alamat')
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('latitude'),
                            Forms\Components\TextInput::make('longitude'),
                            Forms\Components\TextInput::make('elevasi'),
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

                            // Baris baru dengan 4 kolom
                            Forms\Components\TextInput::make('tahun_perolehan')
                                ->label('Tahun Perolehan')
                                ->maxLength(10)
                                ->columnSpan(1),

                            Forms\Components\TextInput::make('kolektor')
                                ->label('Kolektor')
                                // ->required()
                                ->maxLength(50)
                                ->columnSpan(1),

                            Forms\Components\TextInput::make('kepemilikan_awal')
                                ->label('Kepemilikan Awal')
                                ->maxLength(50)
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
                                ->required()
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
                                ->disk('public'),
                            Forms\Components\FileUpload::make('audio')
                                ->directory('audio')
                                ->maxSize(5120) // 5MB limit
                                ->nullable()
                                ->disk('public'),
                            Forms\Components\FileUpload::make('video')
                                ->directory('video')
                                ->maxSize(10240) // 10MB limit
                                ->openable()
                                ->nullable()
                                ->downloadable()
                                ->disk('public'),
                            Forms\Components\FileUpload::make('document')
                                ->directory('document')
                                ->maxSize(2048) // 2MB limit
                                ->openable()
                                ->nullable()
                                ->downloadable()
                                ->acceptedFileTypes(['application/pdf'])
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
                    ->searchable(),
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
                    ->numeric(),
                Tables\Columns\TextColumn::make('jenis_koleksi.nama_jenis_koleksi')
                    ->numeric(),
                Tables\Columns\TextColumn::make('sub_jenis_koleksi.nama_subjenis_koleksi')
                    ->numeric(),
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
                Tables\Columns\TextColumn::make('ruang_penyimpanan'),
                Tables\Columns\TextColumn::make('kondisi'),
                Tables\Columns\TextColumn::make('nama_koleksi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_formasi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('umur_geologi'),
                Tables\Columns\TextColumn::make('ditemukan'),
                Tables\Columns\TextColumn::make('pulau')
                    ->searchable(),
                Tables\Columns\TextColumn::make('propinsi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kota')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kecamatan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('desa')
                    ->searchable(),
                Tables\Columns\TextColumn::make('alamat')
                    ->searchable(),
                Tables\Columns\TextColumn::make('latitude'),
                Tables\Columns\TextColumn::make('longitude'),
                Tables\Columns\TextColumn::make('elevasi'),
                Tables\Columns\TextColumn::make('peta')
                    ->searchable(),
                Tables\Columns\TextColumn::make('skala'),
                Tables\Columns\TextColumn::make('lembar_peta_geologi'),
                Tables\Columns\TextColumn::make('cara_perolehan'),
                Tables\Columns\TextColumn::make('tahun_perolehan'),
                Tables\Columns\TextColumn::make('kolektor')
                    ->searchable(),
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
                //
            ])
            ->headerActions([
                ImportAction::make()->importer(DataKoleksiImporter::class)
                    ->label('Import CSV')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->button()
                    ->color('primary'),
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
}
