<?php

namespace App\Filament\Resources;

use App\Filament\Exports\UserExporter;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Actions\ExportBulkAction;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Users';
    protected static ?string $navigationGroup = 'User Management';
    protected static ?string $pluralModelLabel = 'Data User';
    protected static ?int $navigationSort = 4;
    protected static ?string $slug = 'data-users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Section: Cari Karyawan dari SIPEG
                Forms\Components\Section::make('Cari Karyawan dari SIPEG')
                    ->description('Cari dan pilih karyawan dari database SIPEG untuk mengisi data otomatis')
                    ->schema([
                        Forms\Components\Select::make('sipeg_employee')
                            ->label('Cari Nama Karyawan')
                            ->placeholder('Ketik minimal 3 huruf untuk mencari...')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) {
                                if (strlen($search) < 3) {
                                    return [];
                                }

                                try {
                                    $response = \Illuminate\Support\Facades\Http::withHeaders([
                                        'APIKey' => 'SIPEG',
                                        'client-id' => config('services.sipeg.client_id'),
                                        'client-secret' => config('services.sipeg.client_secret'),
                                    ])
                                        ->withOptions(['verify' => false])
                                        ->timeout(10)
                                        ->get(config('services.sipeg.base_url') . '/sipeg/employee-all', [
                                            'nama' => $search
                                        ]);

                                    if ($response->successful()) {
                                        $employees = $response->json()['data'] ?? $response->json();

                                        return collect($employees)
                                            ->take(50)
                                            ->mapWithKeys(fn($emp) => [
                                                $emp['nip'] => sprintf(
                                                    '%s - %s (%s)',
                                                    $emp['nama_full'] ?? $emp['nama'] ?? '',
                                                    $emp['nip'] ?? '',
                                                    $emp['jabatan'] ?? ''
                                                )
                                            ])
                                            ->toArray();
                                    }
                                } catch (\Exception $e) {
                                    \Illuminate\Support\Facades\Log::error('SIPEG Search Error: ' . $e->getMessage());
                                }

                                return [];
                            })
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if (!$state) return;

                                try {
                                    // Get employee detail by NIP
                                    $response = \Illuminate\Support\Facades\Http::withHeaders([
                                        'APIKey' => 'SIPEG',
                                        'client-id' => config('services.sipeg.client_id'),
                                        'client-secret' => config('services.sipeg.client_secret'),
                                    ])
                                        ->withOptions(['verify' => false])
                                        ->timeout(10)
                                        ->get(config('services.sipeg.base_url') . '/sipeg/employee-by-nip', [
                                            'nip' => $state
                                        ]);

                                    if ($response->successful()) {
                                        $data = $response->json()['data'] ?? $response->json();
                                        $employee = is_array($data) && isset($data[0]) ? $data[0] : $data;

                                        // Auto-fill form fields sesuai tabel users
                                        $set('name', $employee['nama_full'] ?? $employee['nama'] ?? '');
                                        $set('nip', $employee['nip'] ?? '');
                                        $set('email', $employee['email'] ?? self::generateEmail($employee));
                                        $set('jabatan', $employee['jabatan'] ?? '');

                                        // Set type = internal untuk pegawai dari SIPEG
                                        $set('type', 'internal');

                                        // person_id dari SIPEG
                                        $set('person_id', $employee['person_id'] ?? $employee['employee_id'] ?? null);

                                        // unit_kerja_id dari kode_org
                                        $set(
                                            'unit_kerja_id',
                                            $employee['kode_org']
                                                ?? $employee['organization_id']
                                                ?? $employee['unit_id']
                                                ?? null
                                        );

                                        // foto dari SIPEG (URL atau filename)
                                        $set('foto', $employee['foto'] ?? null);

                                        \Filament\Notifications\Notification::make()
                                            ->title('Data karyawan berhasil dimuat dari SIPEG')
                                            ->success()
                                            ->send();
                                    }
                                } catch (\Exception $e) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Gagal mengambil data karyawan')
                                        ->body($e->getMessage())
                                        ->danger()
                                        ->send();
                                }
                            })
                            ->helperText('Ketik minimal 3 huruf untuk mencari karyawan dari SIPEG')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(false)
                    ->visible(fn($livewire) => $livewire instanceof CreateRecord),

                // Section: Data User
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

                        Forms\Components\TextInput::make('nik')
                            ->label('NIK')
                            ->maxLength(16)
                            ->placeholder('16 digit NIK')
                            ->numeric()
                            ->rules(['nullable', 'digits:16'])
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('nip')
                            ->label('NIP')
                            ->maxLength(18)
                            ->placeholder('18 digit NIP')
                            ->numeric()
                            ->rules(['nullable', 'digits:18'])
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('jabatan')
                            ->label('Jabatan')
                            ->maxLength(255),

                        Forms\Components\Select::make('type')
                            ->label('Tipe User')
                            ->options([
                                'internal' => 'Internal (Pegawai ESDM)',
                                'eksternal' => 'Eksternal (Non-Pegawai)',
                            ])
                            ->default('eksternal')
                            ->required()
                            ->native(false)
                            ->helperText('Internal: pegawai ESDM dari SIPEG | Eksternal: user luar'),

                        Forms\Components\TextInput::make('person_id')
                            ->label('Person ID (SIPEG)')
                            ->numeric()
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Otomatis terisi dari SIPEG'),

                        Forms\Components\TextInput::make('unit_kerja_id')
                            ->label('Unit Kerja ID')
                            ->maxLength(50)
                            ->helperText('Kode organisasi dari SIPEG (contoh: 07.01.05)'),

                        Forms\Components\TextInput::make('kontak')
                            ->label('Kontak/No. HP')
                            ->tel()
                            ->maxLength(255)
                            ->placeholder('+62 xxx xxxx xxxx'),

                        Forms\Components\FileUpload::make('foto')
                            ->label('Foto Profil')
                            ->image()
                            ->directory('user-photos')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->imageEditor()
                            ->circleCropper()
                            ->helperText('Upload foto atau akan diambil dari SIPEG (max 2MB)'),
                    ])
                    ->columns(2),

                // Section: Authentication
                Forms\Components\Section::make('Authentication')
                    ->schema([
                        Forms\Components\DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At')
                            ->native(false),

                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn(?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn(?string $state): bool => filled($state))
                            ->required(fn($livewire): bool => $livewire instanceof CreateRecord)
                            ->maxLength(255)
                            ->revealable()
                            ->helperText('Minimal 8 karakter. Kosongkan jika tidak ingin mengubah password.'),

                        Forms\Components\Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload()
                            ->searchable()
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('foto')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(url('/images/default-avatar.png')),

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
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('jabatan')
                    ->label('Jabatan')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
                            return null;
                        }
                        return $state;
                    })
                    ->toggleable(),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tipe')
                    ->colors([
                        'success' => 'internal',
                        'gray' => 'eksternal',
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('unit_kerja_id')
                    ->label('Unit Kerja')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('kontak')
                    ->label('Kontak')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(','),

                Tables\Columns\TextColumn::make('email_verified_at')
                    ->label('Email Verified')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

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

        // Clean nama: ambil nama depan dan belakang saja
        $nameParts = explode(' ', trim($nama));
        $nameParts = array_filter($nameParts, function ($part) {
            // Filter gelar (S.E., M.M., Ir., dll)
            return !preg_match('/^(S\.|M\.|Dr\.|Ir\.|Prof\.|Ph\.D)/i', $part) && !empty(trim($part, '.,'));
        });

        // Ambil max 2 kata pertama
        $nameParts = array_slice(array_values($nameParts), 0, 2);

        // Generate email: nama.nama@esdm.go.id
        $emailName = strtolower(implode('.', $nameParts));
        $emailName = preg_replace('/[^a-z.]/', '', $emailName);

        return $emailName ? "{$emailName}@esdm.go.id" : '';
    }
}
