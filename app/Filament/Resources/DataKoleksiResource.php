<?php

namespace App\Filament\Resources;

use App\Filament\Actions\WorkflowTimelineAction;
use App\Filament\Exports\DataKoleksiExporter;
use App\Filament\Imports\DataKoleksiImporter;
// use App\Filament\Resources\DataKoleksiResource\RelationManagers;
// use App\Filament\Resources\SubJenisKoleksiResource\Pages\ListSubJenisKoleksis;
use App\Filament\Resources\DataKoleksiResource\Pages;
use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi as ModelsSubJenisKoleksi;
use App\Models\UmurGeologi;
use App\Models\User;
use App\Services\DataKoleksiTemplateService;
use App\Services\WilayahApiService;
use Filament\Forms;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
// use Illuminate\Database\Eloquent\Builder;
// use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;
// use Filament\Forms\Components\FileUpload;
// use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
// use Filament\Forms\Components\Actions\Action;
// use Filament\Forms\Components\Wizard;
// use Filament\Infolists\infolist;
// use Filament\Infolists\Components\Tabs;
// use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Exceptions\Halt;
use Filament\Tables;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Filament\Tables\Actions\ImportAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class DataKoleksiResource extends Resource
{
    protected static ?string $model = DataKoleksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Data Koleksi';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $pluralModelLabel = 'Data Koleksi';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'data-koleksi';

    public static function canEdit(mixed $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])) {
            return true;
        }

        if ($user->isDataEntry() && $record->workflow_status === DataKoleksi::WORKFLOW_DRAFT) {
            return true;
        }

        if ($user->isKurator() && in_array($record->workflow_status, [
            DataKoleksi::WORKFLOW_KURATOR,
            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
        ])) {
            return true;
        }

        if ($user->isVerifikator() && in_array($record->workflow_status, [
            DataKoleksi::WORKFLOW_VERIFIKATOR,
            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
        ])) {
            return true;
        }

        if ($user->isRegistrar() && $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR) {
            return true;
        }

        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->isKurator()) {
            $query = static::getModel()::whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_KURATOR,
                DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
            ]);
            $count = $user->applyCollectionScopeToQuery($query)->count();

            return $count > 0 ? (string) $count : null;
        }

        if ($user->isVerifikator()) {
            $query = static::getModel()::whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_VERIFIKATOR,
                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
            ]);
            $count = $user->applyCollectionScopeToQuery($query)->count();

            return $count > 0 ? (string) $count : null;
        }

        if ($user->isRegistrar()) {
            $count = static::getModel()::where('workflow_status', DataKoleksi::WORKFLOW_REGISTRAR)->count();

            return $count > 0 ? (string) $count : null;
        }

        return null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $user = auth()->user();

        if ($user?->isKurator()) {
            return 'warning';
        }

        if ($user?->isVerifikator()) {
            return 'info';
        }

        if ($user?->isRegistrar()) {
            return 'primary';
        }

        return 'primary';
    }

    protected static function canEditNupBmn(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isSuperAdmin()
            || $user?->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])
            || $user?->isAdminBmn());
    }

    /**
     * Kelompok status workflow per role — dipakai bersama oleh tab daftar
     * dan filter "Status Workflow" supaya keduanya selalu sama.
     *
     * @return array<string, array{label: string, statuses: array<int, string>, color: string}>
     */
    public static function workflowStatusGroups(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        if ($user->isDataEntry()) {
            $groups['draft'] = [
                'label' => 'Draft',
                'statuses' => [DataKoleksi::WORKFLOW_DRAFT],
                'color' => 'gray',
            ];
            $groups['dalam_proses'] = [
                'label' => 'Terkirim / Dalam Proses',
                'statuses' => array_values(array_diff(
                    array_keys(DataKoleksi::workflowStatusLabels()),
                    [DataKoleksi::WORKFLOW_DRAFT],
                )),
                'color' => 'info',
            ];
        }

        if ($user->isKurator()) {
            $groups['menunggu_kurator'] = [
                'label' => 'Menunggu Kurator',
                'statuses' => [DataKoleksi::WORKFLOW_KURATOR],
                'color' => 'warning',
            ];
            $groups['terkirim_ke_verifikator'] = [
                'label' => 'Terkirim ke Verifikator',
                'statuses' => [DataKoleksi::WORKFLOW_VERIFIKATOR, DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR],
                'color' => 'info',
            ];
            $groups['dikembalikan_ke_kurator'] = [
                'label' => 'Dikembalikan ke Kurator',
                'statuses' => [DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR],
                'color' => 'danger',
            ];
        }

        if ($user->isVerifikator()) {
            $groups['menunggu_verifikasi'] = [
                'label' => 'Menunggu Verifikasi',
                'statuses' => [DataKoleksi::WORKFLOW_VERIFIKATOR],
                'color' => 'info',
            ];
            $groups['dikembalikan_ke_verifikator'] = [
                'label' => 'Dikembalikan ke Verifikator',
                'statuses' => [DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR],
                'color' => 'danger',
            ];
            $groups['terkirim_ke_registrar'] = [
                'label' => 'Terkirim ke Registrar',
                'statuses' => [DataKoleksi::WORKFLOW_REGISTRAR, DataKoleksi::WORKFLOW_SELESAI],
                'color' => 'success',
            ];
            $groups['dikembalikan_ke_kurator'] ??= [
                'label' => 'Dikembalikan ke Kurator',
                'statuses' => [DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR],
                'color' => 'danger',
            ];
        }

        if ($user->isRegistrar()) {
            $groups['menunggu_registrar'] = [
                'label' => 'Menunggu Registrar',
                'statuses' => [DataKoleksi::WORKFLOW_REGISTRAR],
                'color' => 'primary',
            ];
            $groups['selesai'] = [
                'label' => 'Selesai',
                'statuses' => [DataKoleksi::WORKFLOW_SELESAI],
                'color' => 'success',
            ];
            $groups['dikembalikan_ke_verifikator'] ??= [
                'label' => 'Dikembalikan ke Verifikator',
                'statuses' => [DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR],
                'color' => 'danger',
            ];
        }

        return $groups;
    }

    public static function form(Form $form): Form
    {
        $step1Schema = [
            // Catatan dari petugas tahap sebelumnya (pengembalian maupun penerusan biasa).
            Forms\Components\Section::make(fn (?DataKoleksi $record) => DataKoleksi::isReturnStatus($record?->workflow_status)
                ? '⚠️ Alasan Pengembalian / Catatan Revisi'
                : '📝 Catatan dari Pengirim')
                ->description(fn (?DataKoleksi $record) => DataKoleksi::isReturnStatus($record?->workflow_status)
                    ? 'Catatan pengembalian data untuk diperbaiki/dilengkapi:'
                    : 'Catatan dari petugas yang meneruskan data ini:')
                ->schema([
                    Forms\Components\Placeholder::make('catatan_return_display')
                        ->label('')
                        ->content(function (?DataKoleksi $record) {
                            $note = $record?->currentWorkflowNote();

                            if (! $note) {
                                return '-';
                            }

                            $meta = collect([
                                $note->actor,
                                $note->created_at?->locale('id')->translatedFormat('d F Y, H:i'),
                            ])->filter()->implode(' · ');

                            return new HtmlString(
                                e($note->catatan)
                                .($meta ? '<span class="mt-1 block text-xs text-gray-500">'.e($meta).'</span>' : '')
                            );
                        }),
                ])
                ->visible(fn (?DataKoleksi $record) => $record?->currentWorkflowNote() !== null)
                ->columnSpanFull(),

            Forms\Components\Select::make('kelompok_koleksi_id')
                ->label('Kelompok Koleksi')
                ->required()
                ->preload()
                ->options(function () {
                    $user = auth()->user();
                    $query = KelompokKoleksi::query();

                    if ($user && $user->collectionScopes()->exists()) {
                        $scopes = $user->collectionScopes;
                        $allowedKelompokIds = collect();

                        foreach ($scopes as $scope) {
                            if ($scope->kelompok_koleksi_id) {
                                $allowedKelompokIds->push($scope->kelompok_koleksi_id);
                            } elseif ($scope->jenis_koleksi_id) {
                                $jenis = JenisKoleksi::find($scope->jenis_koleksi_id);
                                if ($jenis?->kelompok_koleksi_id) {
                                    $allowedKelompokIds->push($jenis->kelompok_koleksi_id);
                                }
                            }
                        }

                        $query->whereIn('id', $allowedKelompokIds->filter()->unique());
                    }

                    return $query->pluck('name', 'id');
                })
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
                // NUP ditetapkan Admin BMN lewat menu Penetapan NUP BMN, bukan oleh petugas workflow.
                ->disabled(fn (): bool => ! static::canEditNupBmn())
                ->helperText(fn (): string => static::canEditNupBmn()
                    ? 'Nomor Urut Pendaftaran BMN (Hanya angka).'
                    : 'Diisi oleh Admin BMN melalui menu Penetapan NUP BMN.'),
            Forms\Components\Select::make('jenis_koleksi_id')
                ->label('Jenis Koleksi')
                ->options(function (Get $get): Collection {
                    $kelompokId = $get('kelompok_koleksi_id');
                    if (! $kelompokId) {
                        return collect();
                    }

                    $user = auth()->user();
                    $query = JenisKoleksi::query()->where('kelompok_koleksi_id', $kelompokId);

                    if ($user && $user->collectionScopes()->exists()) {
                        $scopes = $user->collectionScopes;

                        $matchingScopes = $scopes->filter(function ($scope) use ($kelompokId) {
                            return $scope->kelompok_koleksi_id == $kelompokId || blank($scope->kelompok_koleksi_id);
                        });

                        if ($matchingScopes->isNotEmpty()) {
                            $allowsAllInKelompok = $matchingScopes->contains(fn ($s) => blank($s->jenis_koleksi_id));

                            if (! $allowsAllInKelompok) {
                                $allowedJenisIds = $matchingScopes->pluck('jenis_koleksi_id')->filter()->unique();
                                $query->whereIn('id', $allowedJenisIds);
                            }
                        } else {
                            return collect();
                        }
                    }

                    return $query->pluck('nama_jenis_koleksi', 'id');
                })
                ->preload()
                ->live()
                ->afterStateUpdated(function (Set $set) {
                    $set('sub_jenis_koleksi_id', null);
                    $set('kode_koleksi', null);
                    $set('no_inventaris', null);
                })
                ->required(),
            Forms\Components\Select::make('sub_jenis_koleksi_id')
                ->label('Sub Jenis Koleksi')
                ->options(fn (Get $get): Collection => ModelsSubJenisKoleksi::query()
                    ->where('jenis_koleksi_id', $get('jenis_koleksi_id'))
                    ->pluck('nama_subjenis_koleksi', 'id'))
                ->preload()
                ->live()
                ->afterStateUpdated(function ($state, Set $set) {
                    $kode_koleksi = ModelsSubJenisKoleksi::find($state);
                    if ($kode_koleksi) {
                        $set('kode_koleksi', $kode_koleksi->kode);
                    } else {
                        $set('kode_koleksi', null);
                    }
                })
                ->helperText(function (Get $get): ?HtmlString {
                    $jenisId = $get('jenis_koleksi_id');

                    if (blank($jenisId)) {
                        return null;
                    }

                    $hasSubJenis = ModelsSubJenisKoleksi::query()
                        ->where('jenis_koleksi_id', $jenisId)
                        ->exists();

                    if ($hasSubJenis) {
                        return null;
                    }

                    return new HtmlString(
                        '<span class="text-warning-600 dark:text-warning-400 font-medium">'
                        .'Sub Jenis Koleksi belum tersedia untuk Jenis Koleksi ini. Tambahkan terlebih dahulu di Master Data.'
                        .'</span>'
                    );
                })
                ->required(),
            Forms\Components\TextInput::make('kode_koleksi')
                ->readOnly(),
            Forms\Components\TextInput::make('no_registrasi')
                ->readOnly()
                ->maxLength(12)
                ->label('No. Registrasi')
                ->helperText('Diterbitkan otomatis saat Registrar approve.')
                ->visible(fn (?DataKoleksi $record) => in_array($record?->workflow_status, [
                    DataKoleksi::WORKFLOW_REGISTRAR,
                    DataKoleksi::WORKFLOW_SELESAI,
                ]))
                ->default(null),
            Forms\Components\TextInput::make('no_inventaris')
                ->readOnly()
                ->maxLength(50)
                ->label('No. Inventaris')
                ->helperText('Diterbitkan otomatis saat Registrar approve.')
                ->visible(fn (?DataKoleksi $record) => in_array($record?->workflow_status, [
                    DataKoleksi::WORKFLOW_REGISTRAR,
                    DataKoleksi::WORKFLOW_SELESAI,
                ]))
                ->default(null),
            Forms\Components\TextInput::make('no_awal')
                ->maxLength(50),
            Forms\Components\Select::make('satuan')
                ->required()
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
                ->required(),
            Forms\Components\TextInput::make('nama_koleksi')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('nama_formasi')
                ->maxLength(255),
            Forms\Components\Select::make('umur_geologi_bawah_id')
                ->label('Umur Geologi - Batas Bawah')
                ->options(fn (): array => DataKoleksi::umurGeologiOptions())
                ->searchable()
                ->live()
                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                    $atas = $get('umur_geologi_atas_id');
                    $urutanBawah = DataKoleksi::umurGeologiUrutan($state);
                    $urutanAtas = DataKoleksi::umurGeologiUrutan($atas);

                    if ($urutanBawah === null || $urutanAtas === null || $urutanAtas > $urutanBawah) {
                        $set('umur_geologi_atas_id', null);
                    }
                })
                ->helperText(function (Get $get): string {
                    $kala = UmurGeologi::find($get('umur_geologi_bawah_id'));

                    return $kala
                        ? 'Hasil Batas Bawah: '.rtrim(rtrim((string) $kala->batas_bawah, '0'), '.').' Jtl'
                        : 'Kala umur tertua (Mulai). Nilai Jtl lebih besar.';
                }),
            Forms\Components\Select::make('umur_geologi_atas_id')
                ->label('Umur Geologi - Batas Atas')
                ->options(fn (Get $get): array => DataKoleksi::umurGeologiOptionsAtas($get('umur_geologi_bawah_id')))
                ->searchable()
                ->live()
                ->helperText(function (Get $get): string {
                    if (blank($get('umur_geologi_bawah_id'))) {
                        return 'Pilih Batas Bawah terlebih dahulu.';
                    }

                    $kala = UmurGeologi::find($get('umur_geologi_atas_id'));

                    return $kala
                        ? 'Hasil Batas Atas: '.rtrim(rtrim((string) $kala->batas_atas, '0'), '.').' Jtl'
                        : 'Kala yang sama atau lebih muda dari Batas Bawah.';
                }),
            Textarea::make('deskripsi_koleksi')
                ->columnSpanFull(),
        ];

        $step2Schema = [
            Forms\Components\Select::make('ruang_penyimpanan')
                ->required()
                ->in(['Storage', 'Non Storage'])
                ->options([
                    'Storage' => 'Storage',
                    'Non Storage' => 'Non Storage',
                ])
                ->preload()
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set) {
                    if ($state === 'Non Storage') {
                        $set('storage_id', null);
                        $set('lantai_id', null);
                        $set('no_lajur', null);
                        $set('no_lemari', null);
                        $set('no_laci', null);
                        $set('no_slot', null);
                    } elseif ($state === 'Storage') {
                        $set('lokasi', null);
                    }
                }),

            Forms\Components\Select::make('storage_id')
                ->label('No. Storage')
                ->preload()
                ->options(Storage::query()->orderBy('id', 'asc')->pluck('nama', 'id'))
                ->afterStateUpdated(fn (Set $set) => $set('lantai_id', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_lajur', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_lemari', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_laci', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_slot', null))
                ->live()
                ->required(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage')
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),

            Forms\Components\Select::make('lantai_id')
                ->label('No. Lantai')
                ->options(fn (Get $get): Collection => Lantai::query()
                    ->where('storage_id', $get('storage_id'))
                    ->orderBy('id', 'asc')
                    ->pluck('nama', 'id'))
                ->preload()
                ->afterStateUpdated(fn (Set $set) => $set('no_lajur', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_lemari', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_laci', null))
                ->afterStateUpdated(fn (Set $set) => $set('no_slot', null))
                ->live()
                ->columnSpan(2)
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
            Forms\Components\TextInput::make('no_lajur')
                ->maxLength(2)
                ->rules(['regex:/^[0-9]+$/'])
                ->nullable()
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
            Forms\Components\TextInput::make('no_lemari')
                ->maxLength(2)
                ->rules(['regex:/^[0-9]+$/'])
                ->nullable()
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
            Forms\Components\TextInput::make('no_laci')
                ->maxLength(2)
                ->rules(['regex:/^[0-9]+$/'])
                ->nullable()
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
            Forms\Components\TextInput::make('no_slot')
                ->maxLength(2)
                ->rules(['regex:/^[0-9]+$/'])
                ->nullable()
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Storage'),
            Forms\Components\TextInput::make('lokasi')
                ->maxLength(255)
                ->required(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Non Storage')
                ->visible(fn (Get $get): bool => $get('ruang_penyimpanan') === 'Non Storage'),
        ];

        $step3Schema = [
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
                ->required(),
            Forms\Components\Select::make('pulau')
                ->options(fn (Get $get): array => match ($get('ditemukan')) {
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
                ->required(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
                ->afterStateUpdated(function (Set $set) {
                    $set('propinsi', null);
                    $set('kota', null);
                    $set('kecamatan', null);
                    $set('desa', null);
                }),
            Forms\Components\Select::make('propinsi')
                ->label('Provinsi')
                ->options(function (Get $get, $state) {
                    if ($get('ditemukan') !== 'Dalam Negeri') {
                        return [];
                    }

                    $pulau = $get('pulau');
                    if (! $pulau) {
                        return [];
                    }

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

                    $options = collect($allProvinsi)
                        ->filter(function ($nama, $kode) use ($provinsiPrefixes) {
                            return in_array($kode, $provinsiPrefixes);
                        })
                        ->mapWithKeys(fn ($name) => [$name => $name])
                        ->toArray();

                    if ($state && ! isset($options[$state])) {
                        $options[$state] = $state;
                    }

                    return $options;
                })
                ->searchable()
                ->live()
                ->required(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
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
                ->options(function (Get $get, $state) {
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

                    $options = collect($cities)
                        ->mapWithKeys(fn ($name) => [$name => $name])
                        ->toArray();

                    if ($state && ! isset($options[$state])) {
                        $options[$state] = $state;
                    }

                    return $options;
                })
                ->searchable()
                ->live()
                ->required(fn (Get $get): bool => $get('ditemukan') === 'Dalam Negeri')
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

            Forms\Components\TextInput::make('pulau_luar')
                ->label('Negara/Benua')
                ->maxLength(25)
                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                ->dehydrated(true),
            Forms\Components\TextInput::make('propinsi_luar')
                ->label('Provinsi / Negara Bagian')
                ->maxLength(50)
                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                ->dehydrated(true),
            Forms\Components\TextInput::make('kota_luar')
                ->label('Kota')
                ->maxLength(35)
                ->visible(fn (Get $get): bool => $get('ditemukan') === 'Luar Negeri')
                ->dehydrated(true),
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
                ->columnSpan(2),

            Forms\Components\Grid::make(3)
                ->schema([
                    Forms\Components\TextInput::make('tgl_perolehan')
                        ->label('Tgl Perolehan')
                        ->numeric()
                        ->nullable()
                        ->minValue(1)
                        ->maxValue(31)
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
                        ->numeric()
                        ->nullable()
                        ->minValue(1)
                        ->maxValue(12)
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
                        ->numeric()
                        ->nullable()
                        ->minValue(1000)
                        ->maxValue(date('Y') + 10)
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
                ->label('Kolektor')
                ->maxLength(100)
                ->columnSpanFull(),

            Forms\Components\TextInput::make('kepemilikan_awal')
                ->label('Kepemilikan Awal')
                ->maxLength(255)
                ->columnSpan(1),

            Textarea::make('publikasi')
                ->label('Publikasi')
                ->rows(3)
                ->columnSpan(1),

            Forms\Components\TextInput::make('url')
                ->label('URL')
                ->url()
                ->maxLength(255)
                ->columnSpan(2),

            Forms\Components\TextInput::make('determinator')
                ->label('Determinator')
                ->maxLength(255)
                ->columnSpan(2),

            Textarea::make('keterangan')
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
                ->default('Disimpan')
                ->selectablePlaceholder(false)
                ->required()
                ->columnSpan(2),
        ];

        $step4Schema = [
            Forms\Components\FileUpload::make('gambar')
                ->image()
                ->multiple()
                ->directory('storage')
                ->maxSize(2048)
                ->openable()
                ->nullable()
                ->disk('public')
                ->helperText('Format: JPG, JPEG, PNG. Maksimal: 2MB per file.'),
            Forms\Components\FileUpload::make('audio')
                ->directory('audio')
                ->maxSize(5120)
                ->nullable()
                ->disk('public')
                ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a'])
                ->helperText('Format: MP3, WAV, M4A. Maksimal: 5MB.'),
            Forms\Components\FileUpload::make('video')
                ->directory('video')
                ->maxSize(10240)
                ->openable()
                ->nullable()
                ->downloadable()
                ->disk('public')
                ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/x-msvideo'])
                ->helperText('Format: MP4, MOV, AVI. Maksimal: 10MB.'),
            Forms\Components\FileUpload::make('document')
                ->directory('document')
                ->maxSize(2048)
                ->openable()
                ->nullable()
                ->downloadable()
                ->acceptedFileTypes(['application/pdf'])
                ->disk('public')
                ->helperText('Format: PDF. Maksimal: 2MB.'),
            // Catatan untuk tahap berikutnya diisi lewat pop-up tombol "Simpan & Teruskan".
        ];

        if ($form->getOperation() === 'view') {
            return $form
                ->schema([
                    Forms\Components\Section::make('Informasi BMN & Koleksi')
                        ->schema($step1Schema)
                        ->columns(3),
                    Forms\Components\Section::make('Tempat Penyimpanan')
                        ->schema($step2Schema)
                        ->columns(4),
                    Forms\Components\Section::make('Lokasi Temuan')
                        ->schema($step3Schema)
                        ->columns(4),
                    Forms\Components\Section::make('Gambar/Audio/Video')
                        ->schema($step4Schema)
                        ->columns(2),
                ]);
        }

        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Informasi BMN & Koleksi')
                        ->schema($step1Schema)
                        ->columns(3)
                        ->afterValidation(function ($state, $livewire, string $operation) {
                            if ($operation !== 'create') {
                                return;
                            }

                            $noRegistrasi = $state['no_registrasi'] ?? null;
                            $noInventaris = $state['no_inventaris'] ?? null;
                            $kodeKoleksi = $state['kode_koleksi'] ?? null;

                            $regDuplicate = $noRegistrasi && DataKoleksi::where('no_registrasi', $noRegistrasi)->exists();
                            $invDuplicate = $noInventaris && DataKoleksi::where('no_inventaris', $noInventaris)->exists();

                            if ($regDuplicate || $invDuplicate) {
                                if ($regDuplicate) {
                                    $livewire->tempNewNoRegistrasi = DataKoleksi::generateNextNoRegistrasi();
                                    $livewire->tempOldNoRegistrasi = $noRegistrasi;
                                } else {
                                    $livewire->tempNewNoRegistrasi = null;
                                    $livewire->tempOldNoRegistrasi = null;
                                }

                                if ($invDuplicate) {
                                    $livewire->tempNewNoInventaris = DataKoleksi::generateNextNoInventaris($kodeKoleksi);
                                    $livewire->tempOldNoInventaris = $noInventaris;
                                } else {
                                    $livewire->tempNewNoInventaris = null;
                                    $livewire->tempOldNoInventaris = null;
                                }

                                $livewire->tempCreateAnother = false;
                                $livewire->tempIsSubmitting = false;

                                $livewire->mountAction('confirmNoRegistrasiChanged');

                                throw new Halt;
                            }
                        }),
                    Forms\Components\Wizard\Step::make('Tempat Penyimpanan')
                        ->schema($step2Schema)
                        ->columns(4),
                    Forms\Components\Wizard\Step::make('Lokasi Temuan')
                        ->schema($step3Schema)
                        ->columns(4),
                    Forms\Components\Wizard\Step::make('Gambar/Audio/Video')
                        ->schema($step4Schema)
                        ->columns(2),
                ])
                    ->view('filament.components.custom-wizard')
                    // Hanya boleh melompati langkah saat edit (data lama hasil impor bisa
                    // belum lengkap). Saat create, wizard wajib divalidasi per langkah:
                    // skippable() membuat Filament melewatkan validasi tombol "Selanjutnya",
                    // sehingga field wajib bisa dilompati. Tombol "Draft" tetap tersedia di
                    // semua langkah dan punya validasi terpisah (lihat stripRequiredRules).
                    ->skippable(fn (string $operation): bool => $operation === 'edit')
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
                // Tables\Columns\TextColumn::make('nup_bmn')
                //    ->numeric(),
                Tables\Columns\BadgeColumn::make('workflow_status')
                    ->label('Status Workflow')
                    ->formatStateUsing(fn ($state) => DataKoleksi::workflowStatusLabels()[$state] ?? $state)
                    ->color(fn ($state) => DataKoleksi::workflowStatusColor($state ?? 'draft'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_registrasi')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('no_inventaris')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),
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
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lantai.nama')
                    ->searchable()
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
            ->modifyQueryUsing(function ($query) {
                // Role scope sudah diterapkan oleh getEloquentQuery(); di sini
                // cukup eager-load relasi yang ditampilkan sebagai kolom agar
                // tidak N+1 (satu query tambahan per relasi, bukan per baris).
                return $query->with([
                    'kelompok_koleksi:id,name',
                    'jenis_koleksi:id,nama_jenis_koleksi',
                    'sub_jenis_koleksi:id,nama_subjenis_koleksi',
                    'storage:id,nama',
                    'lantai:id,nama',
                    'umur_geologi_bawah:id,kala',
                    'umur_geologi_atas:id,kala',
                    'creator:id,name',
                    'updater:id,name',
                ]);
            })
            ->filters([
                Tables\Filters\SelectFilter::make('workflow_status')
                    ->label('Status Workflow')
                    ->options(function () {
                        $user = auth()->user();

                        if (! $user) {
                            return [];
                        }

                        if ($user->isSuperAdmin() || $user->isManajemen() || $user->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])) {
                            return DataKoleksi::workflowStatusLabels();
                        }

                        $groups = static::workflowStatusGroups($user);

                        return $groups
                            ? array_map(fn (array $group) => $group['label'], $groups)
                            : DataKoleksi::workflowStatusLabels();
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (blank($value)) {
                            return $query;
                        }

                        // Pilihan role berupa kelompok (bisa berisi beberapa status);
                        // pilihan admin berupa status tunggal.
                        $user = auth()->user();
                        $isAdmin = $user?->isSuperAdmin() || $user?->isManajemen() || $user?->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi']);
                        $statuses = $isAdmin
                            ? [$value]
                            : (static::workflowStatusGroups($user)[$value]['statuses'] ?? [$value]);

                        return $query->whereIn('workflow_status', $statuses);
                    }),

                Tables\Filters\SelectFilter::make('kelompok_koleksi_id')
                    ->label('Kelompok Koleksi')
                    ->options(function () {
                        $user = auth()->user();
                        $query = KelompokKoleksi::query();

                        if ($user && $user->collectionScopes()->exists()) {
                            $scopes = $user->collectionScopes;
                            if ($scopes->isNotEmpty()) {
                                $allowedKelompokIds = collect();
                                foreach ($scopes as $scope) {
                                    if ($scope->kelompok_koleksi_id) {
                                        $allowedKelompokIds->push($scope->kelompok_koleksi_id);
                                    } elseif ($scope->jenis_koleksi_id) {
                                        $jenis = JenisKoleksi::find($scope->jenis_koleksi_id);
                                        if ($jenis?->kelompok_koleksi_id) {
                                            $allowedKelompokIds->push($jenis->kelompok_koleksi_id);
                                        }
                                    }
                                }
                                $query->whereIn('id', $allowedKelompokIds->filter()->unique());
                            }
                        }

                        return $query->pluck('name', 'uuid');
                    })
                    // Nilai filter = UUID (tampil di URL), bukan ID.
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('kelompok_koleksi_id', KelompokKoleksi::whereUuid($data['value'])->select('id'))
                        : $query),

                Tables\Filters\SelectFilter::make('jenis_koleksi_id')
                    ->label('Jenis Koleksi')
                    ->options(function () {
                        $user = auth()->user();
                        $query = JenisKoleksi::query();

                        if ($user && $user->collectionScopes()->exists()) {
                            $scopes = $user->collectionScopes;
                            if ($scopes->isNotEmpty()) {
                                $jenisIds = $scopes->pluck('jenis_koleksi_id')->filter()->unique();
                                $kelompokIds = $scopes->pluck('kelompok_koleksi_id')->filter()->unique();

                                if ($jenisIds->isNotEmpty()) {
                                    $query->whereIn('id', $jenisIds);
                                } elseif ($kelompokIds->isNotEmpty()) {
                                    $query->whereIn('kelompok_koleksi_id', $kelompokIds);
                                }
                            }
                        }

                        return $query->pluck('nama_jenis_koleksi', 'uuid');
                    })
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('jenis_koleksi_id', JenisKoleksi::whereUuid($data['value'])->select('id'))
                        : $query),
            ])
            ->headerActions([
                Tables\Actions\Action::make('downloadTemplate')
                    ->label('Unduh Template Excel')
                    ->icon('heroicon-m-document-arrow-down')
                    ->button()
                    ->color('success')
                    ->visible(fn () => static::canImportData())
                    ->action(fn () => DataKoleksiTemplateService::download()),
                Tables\Actions\Action::make('viewImportStatus')
                    ->label('Status & Progress Impor/Ekspor')
                    ->icon('heroicon-m-clock')
                    ->button()
                    ->color('info')
                    ->visible(fn () => static::canImportData() || static::canExportData())
                    ->modalHeading('Status & Progress Impor & Ekspor Data')
                    ->modalDescription('Pantau riwayat, persentase progress, pembatalan, serta tautan unduhan berkas impor dan ekspor data koleksi secara real-time.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn () => view('filament.components.import-status-wrapper')),
                ImportAction::make()->importer(DataKoleksiImporter::class)
                    ->chunkSize(1000)
                    ->label('Import CSV')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->button()
                    ->color('primary')
                    ->modalHeading('Import Data Koleksi')
                    ->modalDescription('Unggah file CSV atau Excel. Nomor Registrasi akan dibuat secara otomatis jika dikosongkan. Notifikasi real-time dan ringkasan hasil import (berhasil/gagal) akan dikirimkan otomatis setelah proses selesai.')
                    ->visible(fn () => static::canImportData())
                    ->fileRules([
                        function () {
                            return function (string $attribute, mixed $value, \Closure $fail) {
                                if (! $value instanceof TemporaryUploadedFile) {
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
                                    $pattern = '/'.preg_quote($delimiter, '/').'+\s*$/';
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
                    ->color('primary')
                    ->visible(fn () => static::canExportData()),
            ])
            ->actions([
                // ─── Workflow Actions ─────────────────────────────────────────

                // Kurator: teruskan ke verifikator
                Tables\Actions\Action::make('teruskan_ke_verifikator')
                    ->label('Teruskan ke Verifikator')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->visible(fn ($record) => (auth()->user()?->isKurator() || auth()->user()?->can('workflow_teruskan_ke_verifikator')) &&
                        in_array($record->workflow_status, [
                            DataKoleksi::WORKFLOW_KURATOR,
                            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                        ])
                    )
                    ->modalHeading('Teruskan ke Verifikator?')
                    ->modalDescription('Data akan diteruskan ke antrian Verifikator.')
                    ->modalSubmitActionLabel('Teruskan')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Catatan untuk Verifikator (opsional)')
                            ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Verifikator membuka data ini.')
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->moveWorkflowTo(
                            DataKoleksi::WORKFLOW_VERIFIKATOR,
                            $data['catatan'] ?? null,
                        );
                        Notification::make()
                            ->success()->title('Data berhasil diteruskan ke Verifikator')->send();
                    }),

                // Verifikator: teruskan ke registrar
                Tables\Actions\Action::make('teruskan_ke_registrar')
                    ->label('Teruskan ke Registrar')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->visible(fn ($record) => (auth()->user()?->isVerifikator() || auth()->user()?->can('workflow_teruskan_ke_registrar')) &&
                        in_array($record->workflow_status, [
                            DataKoleksi::WORKFLOW_VERIFIKATOR,
                            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        ])
                    )
                    ->modalHeading('Teruskan ke Registrar?')
                    ->modalDescription('Data akan diteruskan ke antrian Penetapan & Registrasi.')
                    ->modalSubmitActionLabel('Teruskan')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Catatan untuk Registrar (opsional)')
                            ->helperText('Boleh dikosongkan. Bila diisi, catatan tampil saat Registrar membuka data ini.')
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->moveWorkflowTo(
                            DataKoleksi::WORKFLOW_REGISTRAR,
                            $data['catatan'] ?? null,
                        );
                        Notification::make()
                            ->success()->title('Data diteruskan ke Registrar')->send();
                    }),

                // Verifikator: kembalikan ke kurator
                Tables\Actions\Action::make('kembalikan_ke_kurator')
                    ->label('Kembalikan ke Kurator')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn ($record) => (auth()->user()?->isVerifikator() || auth()->user()?->can('workflow_kembalikan_ke_kurator')) &&
                        in_array($record->workflow_status, [
                            DataKoleksi::WORKFLOW_VERIFIKATOR,
                            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        ])
                    )
                    ->modalHeading('Kembalikan ke Kurator?')
                    ->modalSubmitActionLabel('Kembalikan')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Catatan / Alasan Pengembalian ke Kurator')
                            ->helperText('Catatan ini tampil untuk Kurator saat membuka data ini.')
                            ->required()
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->moveWorkflowTo(
                            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                            $data['catatan'],
                        );
                        Notification::make()
                            ->warning()->title('Data dikembalikan ke Kurator')->send();
                    }),

                // Registrar: approve → generate no. registrasi & inventaris
                Tables\Actions\Action::make('approve_registrar')
                    ->label('Approve & Terbitkan Nomor')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn ($record) => auth()->user()?->can('workflow_approve_registrar') &&
                        $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                    )
                    ->modalHeading('Approve & Terbitkan Nomor?')
                    ->modalDescription('Apakah Anda yakin ingin menyetujui data ini? Nomor Registrasi dan Nomor Inventaris akan diterbitkan secara otomatis oleh sistem.')
                    ->modalSubmitActionLabel('Ya, Approve & Terbitkan')
                    ->modalCancelActionLabel('Batal')
                    ->form([
                        Textarea::make('catatan')
                            ->label('Catatan Persetujuan (opsional)')
                            ->helperText('Boleh dikosongkan. Bila diisi, catatan tersimpan di riwayat data ini.')
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function ($record, $livewire, array $data) {
                        $noRegistrasi = DataKoleksi::generateNextNoRegistrasi();
                        $noInventaris = DataKoleksi::generateNextNoInventaris(
                            $record->kode_koleksi
                        );
                        $record->moveWorkflowTo(
                            DataKoleksi::WORKFLOW_SELESAI,
                            $data['catatan'] ?? null,
                            [
                                'no_registrasi' => $noRegistrasi,
                                'no_inventaris' => $noInventaris,
                            ],
                        );

                        if (property_exists($livewire, 'approvedNoRegistrasi')) {
                            $livewire->approvedNoRegistrasi = $noRegistrasi;
                            $livewire->approvedNoInventaris = $noInventaris;
                            $livewire->mountAction('showApprovalSuccessModal');
                        }
                    }),

                // Registrar: kembalikan ke verifikator (bukan ke kurator)
                Tables\Actions\Action::make('kembalikan_ke_verifikator')
                    ->label('Kembalikan ke Verifikator')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn ($record) => auth()->user()?->can('workflow_kembalikan_ke_verifikator') &&
                        $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                    )
                    ->form([
                        Textarea::make('catatan')
                            ->label('Catatan / Alasan Pengembalian ke Verifikator')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function ($record, array $data) {
                        $record->moveWorkflowTo(
                            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                            $data['catatan'],
                        );
                        Notification::make()
                            ->warning()->title('Data dikembalikan ke Verifikator')->send();
                    }),

                // ─── Timeline progres (semua role bisa lihat) ─────────────────
                WorkflowTimelineAction::table(),

                // ─── Standard actions ─────────────────────────────────────────
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make()
                        ->visible(function ($record) {
                            $user = auth()->user();
                            if ($user?->isSuperAdmin() || $user?->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])) {
                                return true;
                            }
                            if ($user?->isDataEntry() && $record->workflow_status === DataKoleksi::WORKFLOW_DRAFT) {
                                return true;
                            }
                            if ($user?->isKurator() && in_array($record->workflow_status, [
                                DataKoleksi::WORKFLOW_KURATOR,
                                DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                            ])) {
                                return true;
                            }
                            if ($user?->isVerifikator() && in_array($record->workflow_status, [
                                DataKoleksi::WORKFLOW_VERIFIKATOR,
                                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                            ])) {
                                return true;
                            }
                            if ($user?->isRegistrar() && $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR) {
                                return true;
                            }

                            return false;
                        }),
                    Tables\Actions\DeleteAction::make()
                        ->visible(function ($record) {
                            $user = auth()->user();
                            if ($user?->isSuperAdmin() || $user?->hasAnyRole(['Administrator', 'Administrator2'])) {
                                return true;
                            }
                            if ($user?->isKurator() && in_array($record->workflow_status, [
                                DataKoleksi::WORKFLOW_KURATOR,
                                DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                            ])) {
                                return true;
                            }
                            if ($user?->isVerifikator() && in_array($record->workflow_status, [
                                DataKoleksi::WORKFLOW_VERIFIKATOR,
                                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                            ])) {
                                return true;
                            }
                            if ($user?->isRegistrar() && $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR) {
                                return true;
                            }

                            return false;
                        }),
                ]),
            ])
            ->recordUrl(function ($record) {
                $user = auth()->user();

                if ($user?->isDataEntry() && $record->workflow_status === DataKoleksi::WORKFLOW_DRAFT) {
                    return static::getUrl('edit', ['record' => $record]);
                }

                if ($user?->isKurator() && in_array($record->workflow_status, [DataKoleksi::WORKFLOW_KURATOR, DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR])) {
                    return static::getUrl('edit', ['record' => $record]);
                }

                if ($user?->isVerifikator() && in_array($record->workflow_status, [DataKoleksi::WORKFLOW_VERIFIKATOR, DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR])) {
                    return static::getUrl('edit', ['record' => $record]);
                }

                if ($user?->isSuperAdmin() || $user?->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi'])) {
                    return static::getUrl('edit', ['record' => $record]);
                }

                return static::getUrl('view', ['record' => $record]);
            })
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->label('Export CSV')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->button()
                        ->visible(fn () => static::canExportData())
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

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1=0');
        }

        return $user->applyRoleScopeToDataKoleksiQuery($query);
    }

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

    /**
     * Akses import data koleksi (tombol Import CSV, Unduh Template Excel, tab Impor di modal status).
     */
    public static function canImportData(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isSuperAdmin()
            || $user?->hasAnyRole(['Administrator', 'Administrator2'])
            || $user?->isDataEntry());
    }

    /**
     * Akses export data koleksi (tombol Export CSV, tab Ekspor di modal status).
     */
    public static function canExportData(): bool
    {
        return static::canViewAny();
    }
}
