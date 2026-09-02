<?php

namespace App\Filament\Resources;

use App\Filament\Exports\UserExporter;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;
use App\Models\UserCollectionScope;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Get;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Users';
    protected static ?string $navigationGroup = 'User Management';
    protected static ?string $pluralModelLabel = 'Data User';
    protected static ?int $navigationSort = 4;
    protected static ?string $slug = 'data-users';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereNull('email_verified_at')->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'nip'];
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // ✅ STEP 1: Pilih Tipe User
                Forms\Components\Section::make('Pilih Tipe User')
                    ->description('Tentukan apakah user adalah pegawai (internal) atau non pegawai (eksternal)')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipe User')
                            ->options([
                                'internal' => '👤 Internal (Pegawai)',
                                'eksternal' => '🌐 Eksternal (Non-Pegawai)',
                            ])
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Reset semua field saat ganti tipe
                                $set('sipeg_employee', null);
                                $set('name', null);
                                $set('email', null);
                                $set('nip', null);
                                $set('person_id', null);
                            })
                            ->helperText('⚠️ Pilih tipe user untuk melanjutkan')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord)
                    ->columnSpanFull(),

                // ✅ STEP 2A: Cari Karyawan SIPEG (Hanya untuk Internal)
                Forms\Components\Section::make('Cari Karyawan dari SIPEG')
                    ->description('Cari dan pilih karyawan dari database SIPEG untuk mengisi data otomatis')
                    ->schema([
                        Forms\Components\Select::make('sipeg_employee')
                            ->label('Cari Nama atau NIP Karyawan')
                            ->placeholder('Ketik minimal 3 karakter nama atau NIP untuk mencari...')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                if (strlen($search) < 3) {
                                    return [];
                                }

                                try {
                                    \Illuminate\Support\Facades\Log::info('SIPEG Search Request:', ['search' => $search]);

                                    $isNip = is_numeric($search);
                                    $searchParams = $isNip ? ['nip' => $search] : ['nama' => $search];

                                    \Illuminate\Support\Facades\Log::info('SIPEG Search Type:', [
                                        'type' => $isNip ? 'NIP' : 'Nama',
                                        'params' => $searchParams
                                    ]);

                                    $response = \Illuminate\Support\Facades\Http::withHeaders([
                                        'APIKey' => 'SIPEG',
                                        'client-id' => config('services.sipeg.client_id'),
                                        'client-secret' => config('services.sipeg.client_secret'),
                                    ])
                                        ->withOptions(['verify' => config('services.sipeg.verify_ssl', false)])
                                        ->timeout(10)
                                        ->get(config('services.sipeg.base_url') . '/sipeg/employee-all', $searchParams);

                                    if ($response->successful()) {
                                        $responseData = $response->json();

                                        \Illuminate\Support\Facades\Log::info('SIPEG Raw Response:', [
                                            'type' => gettype($responseData),
                                            'data' => $responseData
                                        ]);

                                        if (is_string($responseData)) {
                                            \Illuminate\Support\Facades\Log::error('SIPEG Response is string (HTML error?)', [
                                                'response' => substr($responseData, 0, 500)
                                            ]);
                                            return ['error' => '❌ Server SIPEG mengembalikan response tidak valid'];
                                        }

                                        $employees = [];
                                        if (isset($responseData['data']) && is_array($responseData['data'])) {
                                            $employees = $responseData['data'];
                                        } elseif (is_array($responseData)) {
                                            $employees = $responseData;
                                        }

                                        if (!is_array($employees)) {
                                            \Illuminate\Support\Facades\Log::error('SIPEG Employees not array:', [
                                                'type' => gettype($employees),
                                                'value' => $employees
                                            ]);
                                            return ['error' => '❌ Format data tidak valid'];
                                        }

                                        \Illuminate\Support\Facades\Log::info('SIPEG Search Results:', [
                                            'total' => count($employees),
                                            'search_by' => $isNip ? 'NIP' : 'Nama'
                                        ]);

                                        if (empty($employees)) {
                                            return ['no_result' => '❌ Tidak ada karyawan ditemukan'];
                                        }

                                        $results = [];
                                        foreach ($employees as $emp) {
                                            if (!is_array($emp)) {
                                                \Illuminate\Support\Facades\Log::warning('SIPEG Employee not array, skipping:', [
                                                    'type' => gettype($emp),
                                                    'value' => $emp
                                                ]);
                                                continue;
                                            }

                                            $nip = $emp['nip'] ?? null;

                                            if (!$nip) {
                                                \Illuminate\Support\Facades\Log::warning('SIPEG Employee missing NIP, skipping:', $emp);
                                                continue;
                                            }

                                            \Illuminate\Support\Facades\Cache::put(
                                                "sipeg_employee_{$nip}",
                                                $emp,
                                                now()->addMinutes(10)
                                            );

                                            $results[$nip] = sprintf(
                                                '%s - %s',
                                                $emp['nama_full'] ?? $emp['nama'] ?? 'Tanpa Nama',
                                                $nip
                                            );
                                        }

                                        if (empty($results)) {
                                            return ['no_result' => '❌ Tidak ada karyawan valid ditemukan'];
                                        }

                                        return collect($results)->take(50)->toArray();
                                    }

                                    \Illuminate\Support\Facades\Log::error('SIPEG Search Failed:', [
                                        'status' => $response->status(),
                                        'body' => $response->body()
                                    ]);

                                    return ['error' => '❌ Gagal terhubung ke server SIPEG (Status: ' . $response->status() . ')'];
                                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                                    \Illuminate\Support\Facades\Log::error('SIPEG Search Timeout:', [
                                        'error' => $e->getMessage()
                                    ]);

                                    return ['timeout' => '⏱️ Koneksi timeout. Silakan coba lagi'];
                                } catch (\Exception $e) {
                                    \Illuminate\Support\Facades\Log::error('SIPEG Search Error:', [
                                        'error' => $e->getMessage(),
                                        'trace' => $e->getTraceAsString()
                                    ]);

                                    return ['exception' => '❌ Terjadi kesalahan: ' . $e->getMessage()];
                                }
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if (!$state || in_array($state, ['no_result', 'error', 'timeout', 'exception'])) {
                                    return;
                                }

                                try {
                                    \Illuminate\Support\Facades\Log::info('SIPEG Loading Employee:', ['nip' => $state]);

                                    \Filament\Notifications\Notification::make()
                                        ->title('🔍 Memuat data karyawan...')
                                        ->body("NIP: {$state}")
                                        ->info()
                                        ->send();

                                    $employee = \Illuminate\Support\Facades\Cache::get("sipeg_employee_{$state}");

                                    if (!$employee) {
                                        \Illuminate\Support\Facades\Log::warning('Cache miss, fetching from API...', ['nip' => $state]);

                                        $response = \Illuminate\Support\Facades\Http::withHeaders([
                                            'APIKey' => 'SIPEG',
                                            'client-id' => config('services.sipeg.client_id'),
                                            'client-secret' => config('services.sipeg.client_secret'),
                                        ])
                                            ->withOptions(['verify' => config('services.sipeg.verify_ssl', false)])
                                            ->timeout(10)
                                            ->get(config('services.sipeg.base_url') . '/sipeg/employee-all', [
                                                'nip' => $state
                                            ]);

                                        if ($response->successful()) {
                                            $data = $response->json()['data'] ?? $response->json();
                                            $employee = is_array($data) && isset($data[0]) ? $data[0] : $data;

                                            if (empty($employee) || !isset($employee['nip'])) {
                                                throw new \Exception('Data pegawai tidak ditemukan');
                                            }
                                        } else {
                                            throw new \Exception('Gagal mengambil data dari server SIPEG (Status: ' . $response->status() . ')');
                                        }
                                    }

                                    \Illuminate\Support\Facades\Log::info('SIPEG Employee Data:', $employee);

                                    // ✅ Auto-fill form fields
                                    $set('name', $employee['nama_full'] ?? $employee['nama'] ?? '');
                                    $set('nip', $employee['nip'] ?? '');
                                    $set('email', $employee['email'] ?? self::generateEmail($employee));
                                    $set('person_id', $employee['person_id'] ?? $employee['employee_id'] ?? null);
                                    $set('foto_sipeg', $employee['foto'] ?? null);

                                    $set('sipeg_employee', null);
                                    \Illuminate\Support\Facades\Cache::forget("sipeg_employee_{$state}");

                                    \Filament\Notifications\Notification::make()
                                        ->title('✅ Data karyawan berhasil dimuat')
                                        ->body("NIP: {$employee['nip']}<br>Nama: " . ($employee['nama_full'] ?? $employee['nama'] ?? ''))
                                        ->success()
                                        ->duration(5000)
                                        ->send();
                                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('⏱️ Koneksi Timeout')
                                        ->body('Server SIPEG tidak merespon. Silakan coba lagi atau isi data manual.')
                                        ->warning()
                                        ->persistent()
                                        ->send();

                                    \Illuminate\Support\Facades\Log::error('SIPEG Detail Timeout:', [
                                        'nip' => $state,
                                        'error' => $e->getMessage()
                                    ]);
                                } catch (\Exception $e) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('❌ Gagal mengambil data karyawan')
                                        ->body($e->getMessage())
                                        ->danger()
                                        ->persistent()
                                        ->send();

                                    \Illuminate\Support\Facades\Log::error('SIPEG Detail Error:', [
                                        'nip' => $state,
                                        'error' => $e->getMessage(),
                                        'trace' => $e->getTraceAsString()
                                    ]);
                                }
                            })
                            ->helperText('💡 Ketik minimal 3 karakter.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(false)
                    ->visible(
                        fn(Get $get, $livewire) =>
                        $livewire instanceof CreateRecord && $get('type') === 'internal'
                    ),

                // ✅ STEP 3: Data User
                Forms\Components\Section::make('Data User')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        // ✅ NIP - Hanya untuk Internal
                        Forms\Components\TextInput::make('nip')
                            ->label('NIP')
                            ->maxLength(18)
                            ->placeholder('18 digit NIP')
                            ->numeric()
                            ->rules(['nullable', 'digits:18'])
                            ->unique(ignoreRecord: true)
                            ->visible(fn(Get $get) => $get('type') === 'internal'),

                        // ✅ Person ID - Hidden tapi tetap save (untuk Internal)
                        Forms\Components\Hidden::make('person_id')
                            ->dehydrated()
                            ->visible(fn(Get $get) => $get('type') === 'internal'),

                        // ✅ Foto SIPEG URL (Hidden, hanya untuk referensi)
                        Forms\Components\Hidden::make('foto_sipeg')
                            ->dehydrated(false),

                        Forms\Components\FileUpload::make('foto')
                            ->label('Upload Foto Profil (Opsional)')
                            ->image()
                            ->directory('user-photos')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->imageEditor()
                            ->circleCropper()
                            ->rules(['nullable', 'mimes:jpeg,jpg,png,webp'])
                            ->live()
                            ->afterStateUpdated(function ($component, $livewire) {
                                $livewire->resetErrorBag($component->getStatePath());
                                $livewire->resetErrorBag($component->getName());
                            })
                            ->helperText(
                                fn(Get $get) =>
                                ($get('type') === 'internal'
                                    ? 'Upload foto baru atau kosongkan. '
                                    : 'Upload foto profil. ') . 'Format: JPG, JPEG, PNG. Maksimal: 2MB.'
                            )
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->visible(fn(Get $get) => filled($get('type'))),

                // ✅ STEP 4: Authentication
                Forms\Components\Section::make('Authentication')
                    ->schema([
                        Forms\Components\DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At')
                            ->native(false)
                            ->visible(fn(Get $get) => $get('type') === 'eksternal'),

                        Forms\Components\DateTimePicker::make('password_changed_at')
                            ->label('Password Terakhir Diubah')
                            ->native(false)
                            ->helperText('Dapat diubah secara manual oleh Admin/Super Admin untuk keperluan testing/reset.')
                            ->visible(fn(Get $get) => filled($get('type'))),

                        Forms\Components\Toggle::make('force_password_change')
                            ->label('Paksa Ganti Password Pada Login Berikutnya')
                            ->helperText('Jika diaktifkan, user akan dipaksa mengganti password saat login berikutnya.')
                            ->visible(fn(Get $get) => filled($get('type')))
                            ->inline(false),

                        // ✅ Password - HANYA untuk Eksternal
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn(?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn(?string $state): bool => filled($state))
                            ->required(
                                fn($livewire, Get $get): bool =>
                                $livewire instanceof CreateRecord && $get('type') === 'eksternal'
                            )
                            ->rules(fn ($livewire) => [
                                $livewire instanceof CreateRecord ? 'min:16' : 'min:12',
                                'regex:/[a-z]/',
                                'regex:/[A-Z]/',
                                'regex:/[0-9]/',
                                'regex:/[^A-Za-z0-9]/',
                            ])
                            ->validationMessages([
                                'min' => fn ($livewire) => $livewire instanceof CreateRecord ? 'Password minimal 16 karakter.' : 'Password minimal 12 karakter.',
                                'regex' => 'Password harus terdiri dari kombinasi huruf besar, huruf kecil, angka, dan simbol.',
                            ])
                            ->maxLength(255)
                            ->revealable()
                            ->helperText(
                                fn ($livewire) =>
                                $livewire instanceof CreateRecord
                                    ? 'Minimal 16 karakter dengan kombinasi huruf besar, kecil, angka, dan simbol.'
                                    : 'Kosongkan jika tidak ingin mengubah. Jika diubah, minimal 12 karakter dengan kombinasi huruf besar, kecil, angka, dan simbol.'
                            )
                            ->visible(fn(Get $get) => $get('type') === 'eksternal'),

                        Forms\Components\Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload()
                            ->searchable()
                            ->required()
                            ->live()
                            ->helperText('Pilih role untuk user ini'),
                    ])
                    ->columns(2)
                    ->visible(fn(Get $get) => filled($get('type'))),

                // ✅ STEP 5: Scope Koleksi (untuk Data Entry, Kurator & Verifikator)
                Forms\Components\Section::make('Scope Koleksi')
                    ->description('Tentukan kelompok dan/atau jenis koleksi yang bisa diakses oleh user ini.')
                    ->schema([
                        Forms\Components\Placeholder::make('scope_info')
                            ->label('')
                            ->content(
                                '📌 Aturan scope:
  • Pilih Kelompok Koleksi saja → mencakup semua jenis dalam kelompok itu
  • Pilih Jenis Koleksi saja → khusus jenis tersebut saja
  • Pilih keduanya → jenis tersebut dalam kelompok tersebut
  • Bisa tambah lebih dari satu baris scope'
                            )
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('collectionScopes')
                            ->label('Daftar Scope Koleksi')
                            ->relationship('collectionScopes')
                            ->schema([
                                Forms\Components\Select::make('role_name')
                                    ->label('Peran / Role Scope')
                                    ->options(function (Get $get) {
                                        $selectedRoles = (array) $get('../../roles');
                                        if (empty($selectedRoles)) {
                                            return [
                                                'Data Entry' => 'Data Entry',
                                                'Kurator' => 'Kurator',
                                                'Verifikator' => 'Verifikator',
                                            ];
                                        }

                                        $scopedRoleNames = ['Data Entry', 'Petugas Data Entry', 'Kurator', 'Verifikator'];
                                        $scopedRoles = \Spatie\Permission\Models\Role::whereIn('name', $scopedRoleNames)->get();
                                        $idToNameMap = $scopedRoles->pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->toArray();

                                        $availableRoleNames = [];
                                        foreach ($selectedRoles as $val) {
                                            $valStr = (string) $val;
                                            if (isset($idToNameMap[$valStr])) {
                                                $roleName = $idToNameMap[$valStr];
                                                $availableRoleNames[$roleName] = $roleName;
                                            } elseif (in_array($valStr, $scopedRoleNames)) {
                                                $availableRoleNames[$valStr] = $valStr;
                                            }
                                        }

                                        if (empty($availableRoleNames)) {
                                            return [
                                                'Data Entry' => 'Data Entry',
                                                'Kurator' => 'Kurator',
                                                'Verifikator' => 'Verifikator',
                                            ];
                                        }

                                        return $availableRoleNames;
                                    })
                                    ->placeholder('Semua Peran (Umum)')
                                    ->helperText('Pilih role spesifik'),

                                Forms\Components\Select::make('kelompok_koleksi_id')
                                    ->label('Kelompok Koleksi')
                                    ->options(KelompokKoleksi::pluck('name', 'id'))
                                    ->searchable()
                                    ->live()
                                    ->placeholder('Semua kelompok (opsional)')
                                    ->afterStateUpdated(fn (\Filament\Forms\Set $set) => $set('jenis_koleksi_id', null)),

                                Forms\Components\Select::make('jenis_koleksi_id')
                                    ->label('Jenis Koleksi')
                                    ->options(fn (Get $get) =>
                                        $get('kelompok_koleksi_id')
                                            ? JenisKoleksi::where('kelompok_koleksi_id', $get('kelompok_koleksi_id'))->pluck('nama_jenis_koleksi', 'id')
                                            : JenisKoleksi::pluck('nama_jenis_koleksi', 'id')
                                    )
                                    ->searchable()
                                    ->placeholder('Semua jenis (opsional)'),
                            ])
                            ->columns(3)
                            ->addActionLabel('+ Tambah Scope')
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->rule(function () {
                                return function ($attribute, $value, $fail) {
                                    foreach ($value as $item) {
                                        if (empty($item['kelompok_koleksi_id']) && empty($item['jenis_koleksi_id'])) {
                                            $fail('Setiap baris scope harus memiliki minimal Kelompok Koleksi atau Jenis Koleksi.');
                                        }
                                    }
                                };
                            })
                            ->helperText('Minimal satu baris. Setiap baris harus isi Kelompok dan/atau Jenis Koleksi.')
                            ->columnSpanFull(),
                    ])
                    ->visible(function (Get $get) {
                        $selectedRoles = (array) $get('roles');
                        if (empty($selectedRoles)) {
                            return false;
                        }

                        $scopedRoleNames = ['Data Entry', 'Petugas Data Entry', 'Kurator', 'Verifikator'];
                        $scopedRoles = \Spatie\Permission\Models\Role::whereIn('name', $scopedRoleNames)->get();
                        $scopedIds = $scopedRoles->pluck('id')->map(fn ($id) => (string) $id)->toArray();
                        $scopedNames = $scopedRoles->pluck('name')->toArray();

                        $selectedStrings = array_map('strval', array_values($selectedRoles));

                        return !empty(array_intersect($selectedStrings, $scopedIds))
                            || !empty(array_intersect($selectedStrings, $scopedNames));
                    })
                    ->columnSpanFull(),

                // ✅ Info Banner
                Forms\Components\Placeholder::make('info_banner')
                    ->label('')
                    ->content(fn(Get $get) => match ($get('type')) {
                        'internal' => '✅ User Internal: Login via SSO ESDM (tidak perlu password)',
                        'eksternal' => '🔐 User Eksternal: Login dengan email & password',
                        default => '⚠️ Pilih tipe user terlebih dahulu'
                    })
                    ->visible(fn(Get $get) => filled($get('type')))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('foto')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23ccc"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->icon('heroicon-m-envelope')
                    ->iconColor('primary')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tipe')
                    ->colors([
                        'success' => 'internal',
                        'gray' => 'eksternal',
                    ])
                    ->icons([
                        'heroicon-o-building-office' => 'internal',
                        'heroicon-o-user' => 'eksternal',
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(','),

                Tables\Columns\TextColumn::make('scope_kelompok')
                    ->label('Scope Kelompok Koleksi')
                    ->badge()
                    ->color('info')
                    ->getStateUsing(function (User $record) {
                        $names = $record->collectionScopes
                            ->map(fn ($s) => $s->kelompokKoleksi?->name)
                            ->filter()
                            ->unique();
                        return $names->isNotEmpty() ? $names->toArray() : null;
                    })
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('scope_jenis')
                    ->label('Scope Jenis Koleksi')
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(function (User $record) {
                        $names = $record->collectionScopes
                            ->map(fn ($s) => $s->jenisKoleksi?->nama_jenis_koleksi)
                            ->filter()
                            ->unique();
                        return $names->isNotEmpty() ? $names->toArray() : null;
                    })
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('last_login_at')
                    ->label('Login Terakhir')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('Belum pernah'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diupdate')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipe User')
                    ->options([
                        'internal' => 'Internal',
                        'eksternal' => 'Eksternal',
                    ]),

                Tables\Filters\SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->label('Role')
                    ->multiple()
                    ->preload(),

                Tables\Filters\TernaryFilter::make('email_verified_at')
                    ->label('Email Verified')
                    ->nullable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->hidden(fn ($record) => $record->email_verified_at !== null)
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update(['email_verified_at' => now()]);
                        
                        \Filament\Notifications\Notification::make()
                            ->title('User Berhasil Diverifikasi')
                            ->body("Akun {$record->name} telah berhasil diverifikasi.")
                            ->success()
                            ->send();
                    }),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(UserExporter::class)
                    ->label('Export CSV')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->button()
                    ->color('primary'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->label('Export CSV')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->button()
                        ->exporter(UserExporter::class),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * Helper method untuk generate email
     */
    private static function generateEmail($employee): string
    {
        $nama = $employee['nama'] ?? $employee['nama_full'] ?? '';

        if (empty($nama)) {
            return '';
        }

        $nameParts = explode(' ', trim($nama));
        $nameParts = array_filter($nameParts, function ($part) {
            return !preg_match('/^(S\.|M\.|Dr\.|Ir\.|Prof\.|Ph\.D)/i', $part) && !empty(trim($part, '.,'));
        });

        $nameParts = array_slice(array_values($nameParts), 0, 2);
        $emailName = strtolower(implode('.', $nameParts));
        $emailName = preg_replace('/[^a-z.]/', '', $emailName);

        return $emailName ? "{$emailName}@esdm.go.id" : '';
    }
}
