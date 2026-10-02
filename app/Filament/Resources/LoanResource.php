<?php

namespace App\Filament\Resources;

use App\Enums\LoanItemStatusEnum;
use App\Enums\LoanStatusEnum;
// use App\Filament\Resources\LoanResource\RelationManagers;
use App\Filament\Resources\LoanResource\Pages;
use App\Models\DataKoleksi;
use App\Models\Loan;
use App\Support\Uploads;
use Filament\Forms;
use Filament\Forms\Components\Placeholder;
// use Illuminate\Database\Eloquent\Builder;
// use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
// use App\Models\LoanItem;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class LoanResource extends Resource
{
    protected static ?string $model = Loan::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Peminjaman';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $modelLabel = 'Peminjaman';

    protected static ?string $pluralModelLabel = 'Data Peminjaman';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'data-peminjaman';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Detail Peminjaman')
                        ->schema([
                            Forms\Components\Select::make('user_id')
                                ->label('Peminjam')
                                ->relationship('user', 'name')
                                ->searchable(['name', 'email', 'nip'])
                                ->required()
                                ->selectablePlaceholder(false)
                                ->searchPrompt('Ketik min. 3 karakter (Nama / NIP / Email) untuk mencari')
                                ->helperText('Pilih peminjam terlebih dahulu untuk membuat Nomor Peminjaman.')
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state) {
                                        $set('number', Loan::generateLoanNumber($state));
                                    } else {
                                        $set('number', null);
                                    }
                                }),
                            Forms\Components\TextInput::make('number')
                                ->label('Nomor Peminjaman')
                                ->placeholder('Otomatis terisi setelah memilih peminjam')
                                ->helperText('Nomor peminjaman terisi otomatis.')
                                ->default(null)
                                ->disabled()
                                ->dehydrated()
                                ->unique(ignoreRecord: true)
                                ->validationMessages([
                                    'unique' => 'Nomor Peminjaman sudah ada di sistem. Silakan pilih ulang Peminjam untuk memperbarui nomor lalu submit ulang.',
                                ])
                                ->required(),
                            Forms\Components\DatePicker::make('loan_date')
                                ->label('Tanggal Peminjaman')
                                ->required()
                                ->columnSpan(2)
                                ->disabled()
                                ->dehydrated()
                                ->default(now()),
                            Forms\Components\DatePicker::make('start_date')
                                ->label('Tanggal Mulai')
                                ->required()
                                ->live()
                                ->maxDate(fn (Forms\Get $get) => $get('end_date'))
                                ->default(now()->addDays(7)),
                            Forms\Components\DatePicker::make('end_date')
                                ->label('Tanggal Selesai')
                                ->required()
                                ->live()
                                ->minDate(fn (Forms\Get $get) => $get('start_date'))
                                ->default(now()->addDays(14)),
                            Forms\Components\TextInput::make('lokasi_peminjaman')
                                ->label('Lokasi Peminjaman')
                                ->placeholder('Contoh: Laboratorium Geologi ITB, Bandung')
                                ->helperText('Tempat koleksi akan digunakan selama masa peminjaman.')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Forms\Components\Textarea::make('deskripsi')
                                ->columnSpanFull(),
                            Forms\Components\FileUpload::make('ktp')
                                ->image()
                                ->openable()
                                ->downloadable()
                                ->directory('ktp')
                                ->required()
                                ->disk(Uploads::diskName())
                                ->maxSize(2048)
                                ->rules(['required', 'file', 'mimes:jpeg,jpg,png,webp'])
                                ->live()
                                ->afterStateUpdated(function ($component, $livewire) {
                                    $livewire->resetErrorBag($component->getStatePath());
                                    $livewire->resetErrorBag($component->getName());
                                })
                                ->helperText('Format: JPG, JPEG, PNG. Maksimal: 2MB.'),
                            Forms\Components\FileUpload::make('surat')
                                ->acceptedFileTypes(['application/pdf', '.pdf'])
                                ->rules(['required', 'file', 'mimes:pdf'])
                                ->live()
                                ->afterStateUpdated(function ($component, $livewire) {
                                    $livewire->resetErrorBag($component->getStatePath());
                                    $livewire->resetErrorBag($component->getName());
                                })
                                ->previewable(true)
                                ->openable()
                                ->downloadable()
                                ->directory('surat')
                                ->disk(Uploads::diskName())
                                ->required()
                                ->maxSize(2048)
                                ->helperText('Format: PDF. Maksimal: 2MB.'),
                        ])->columns(2),
                    Forms\Components\Wizard\Step::make('Item Peminjaman')
                        ->schema([
                            Forms\Components\Repeater::make('items')
                                ->relationship()
                                ->schema([
                                    Placeholder::make('preview_gambar')
                                        ->content(function ($get): HtmlString {
                                            $imageUrl = Uploads::url($get('gambar'), Uploads::DEFAULT_IMAGE);

                                            return new HtmlString('<img src="'.e($imageUrl).'" class="h-16 w-16 rounded-md" alt="Gambar Koleksi">');
                                        })
                                        ->columnSpan(3)
                                        ->label('Preview Gambar'),
                                    Forms\Components\Hidden::make('gambar')
                                        ->label('Gambar')
                                        // ->hidden() // Tidak tampil di formulir, tetapi masih terhydrasi
                                        ->dehydrated() // Pastikan nilai disimpan ke database
                                        ->default('default.jpg'), // Nilai default jika tidak ada gambar
                                    Forms\Components\Grid::make(4) // Membagi menjadi 4 kolom
                                        ->schema([
                                            Forms\Components\Select::make('koleksi_id')
                                                ->label('No. Inventaris')
                                                ->relationship('koleksi', 'no_inventaris')
                                                ->searchable()
                                                ->required()
                                                ->selectablePlaceholder(false)
                                                ->reactive()
                                                ->afterStateUpdated(function ($state, Forms\Set $set) {
                                                    $koleksi = DataKoleksi::find($state);
                                                    $set('gambar', $koleksi?->gambar[0] ?? 'default.jpg');
                                                    $set('nama_koleksi', $koleksi?->nama_koleksi ?? 'Tidak Diketahui');
                                                })
                                                ->columnSpan(1), // Memenuhi 2 kolom dari grid

                                            Forms\Components\TextInput::make('jumlah')
                                                ->label('Jumlah Barang')
                                                ->numeric()
                                                ->live()
                                                ->dehydrated()
                                                ->default(1)
                                                ->readOnly() // Ganti disabled() dengan readOnly()
                                                ->required()
                                                ->columnSpan(1),

                                            Forms\Components\TextInput::make('nama_koleksi')
                                                ->label('Nama Koleksi')
                                                ->readOnly()
                                                ->dehydrated()
                                                ->columnSpan(1), // Memenuhi 2 kolom dari grid

                                            Forms\Components\Select::make('status')
                                                ->label('Status Koleksi')
                                                ->options([
                                                    'Diproses' => LoanItemStatusEnum::Diproses->value,
                                                    'Disetujui' => LoanItemStatusEnum::Disetujui->value,
                                                    'Ditolak' => LoanItemStatusEnum::Ditolak->value,
                                                ])
                                                ->default('Diproses')
                                                ->required()
                                                ->selectablePlaceholder(false)
                                                ->columnSpan(1),
                                        ]),
                                ])->columns(4)
                                ->columnSpanFull(),
                            Forms\Components\Select::make('status')
                                ->options([
                                    'Baru' => LoanStatusEnum::Baru->value,
                                    'Diproses' => LoanStatusEnum::Diproses->value,
                                    'Disetujui' => LoanStatusEnum::Disetujui->value,
                                    'Ditolak' => LoanStatusEnum::Ditolak->value,
                                    'Dikembalikan' => LoanStatusEnum::Dikembalikan->value,
                                ])
                                ->default('Baru')
                                ->selectablePlaceholder(false)
                                ->disabled(fn (?Loan $record): bool => ($record?->isStatusLocked() ?? false) || ! static::canChangeStatus($record))
                                ->helperText(fn (?Loan $record): ?string => match (true) {
                                    $record?->isStatusLocked() ?? false => 'Status yang sudah Disetujui/Ditolak tidak dapat diubah.',
                                    ! static::canChangeStatus($record) => 'Anda tidak memiliki akses untuk mengubah status peminjaman.',
                                    default => null,
                                })
                                ->required(),
                            Forms\Components\Textarea::make('notes')
                                ->nullable()
                                ->columnSpanFull(),
                        ])->columns(2),
                ])
                    ->skippable(fn (string $operation): bool => $operation === 'view')
                    ->submitAction(view('filament.components.loan-wizard-submit'))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => Loan::query()->with(['user', 'items']))
            ->columns([
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => LoanStatusEnum::color($state)),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Peminjam')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                    )
                    )
                    ->sortable(),
                Tables\Columns\TextColumn::make('number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('loan_date')
                    ->label('Tanggal Peminjaman')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lokasi_peminjaman')
                    ->label('Lokasi Peminjaman')
                    ->placeholder('—')
                    ->limit(40)
                    ->tooltip(fn (Loan $record): ?string => $record->lokasi_peminjaman)
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\ImageColumn::make('ktp')
                    ->disk(Uploads::diskName())
                    ->circular(),
                // Tables\Columns\IconColumn::make('surat'),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->defaultSort('created_at', 'desc') // Tambahkan ini untuk sorting default descanding
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make()
                        ->hidden(fn (Loan $record): bool => $record->isStatusLocked()),
                    Tables\Actions\DeleteAction::make()
                        ->hidden(fn (Loan $record): bool => in_array($record->status, ['Diproses', 'Disetujui', 'Dikembalikan'])),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (Collection $records) {
                            $cannotDeleteCount = 0;
                            $deletedCount = 0;

                            foreach ($records as $record) {
                                if (in_array($record->status, ['Diproses', 'Disetujui', 'Dikembalikan'])) {
                                    $cannotDeleteCount++;

                                    continue;
                                }

                                $record->delete();
                                $deletedCount++;
                            }

                            if ($cannotDeleteCount > 0 && $deletedCount === 0) {
                                Notification::make()
                                    ->danger()
                                    ->title('Gagal Menghapus Data Peminjaman')
                                    ->body('Data peminjaman yang sudah diproses tidak dapat dihapus untuk menjaga riwayat peminjaman (nirsangkal).')
                                    ->send();
                            } elseif ($cannotDeleteCount > 0 && $deletedCount > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Sebagian Data Berhasil Dihapus')
                                    ->body("{$deletedCount} data berhasil dihapus. {$cannotDeleteCount} data peminjaman yang sudah diproses tidak dapat dihapus.")
                                    ->send();
                            } else {
                                Notification::make()
                                    ->success()
                                    ->title('Berhasil Menghapus Data')
                                    ->body("{$deletedCount} data peminjaman berhasil dihapus.")
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }

    /**
     * Ubah status peminjaman ikut izin "edit" Peminjaman (update_loan).
     */
    public static function canChangeStatus(?Loan $record = null): bool
    {
        return $record ? static::canEdit($record) : (bool) auth()->user()?->can('update_loan');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'user.name'];
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'Baru')->count();
    }

    /*protected static function afterValidate()
    {
        static::created(function ($loan) {
            $loan->refresh();

            foreach ($loan->items as $items) {
                $dataKoleksi = $items->koleksi;
                if ($dataKoleksi) {
                    $dataKoleksi->update(['status_koleksi' => 'Dipinjam']);
                }
            }
        });
    }*/

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLoans::route('/'),
            'create' => Pages\CreateLoan::route('/create'),
            'view' => Pages\ViewLoan::route('/{record}'),
            'edit' => Pages\EditLoan::route('/{record}/edit'),
        ];
    }
}
