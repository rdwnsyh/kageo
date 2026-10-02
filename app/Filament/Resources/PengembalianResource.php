<?php

namespace App\Filament\Resources;

use App\Enums\KondisiPengembalianEnum;
use App\Filament\Resources\PengembalianResource\Pages;
// use App\Filament\Resources\PengembalianResource\RelationManagers;
use App\Models\DataKoleksi;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Pengembalian;
use App\Support\Uploads;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
// use Illuminate\Database\Eloquent\Builder;
// use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PengembalianResource extends Resource
{
    protected static ?string $model = Pengembalian::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Pengembalian';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $pluralModelLabel = 'Data Pengembalian';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'data-pengembalian';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Detail Pengembalian')
                        ->schema([
                            Forms\Components\TextInput::make('number')
                                ->label('Nomor Pengembalian')
                                ->default('RE-'.random_int(100000, 9999999))
                                ->disabled()
                                ->dehydrated()
                                ->unique(ignoreRecord: true)
                                ->required(),
                            Forms\Components\Select::make('loan_id')
                                ->label('No. Peminjaman')
                                ->options(Loan::where('status', 'Disetujui')->pluck('number', 'id'))
                                ->reactive()
                                ->searchable()
                                ->getOptionLabelUsing(function ($value) {
                                    return Loan::find($value)?->number ?? 'Data Tidak Ditemukan';
                                })
                                ->afterStateUpdated(function ($state, callable $set) {
                                    if ($state) {
                                        $loan = Loan::find($state);
                                        if ($loan) {
                                            // Pastikan nilai end_date di-set dengan benar
                                            $set('user_id', $loan->user_id);
                                            $set('loan_date', $loan->loan_date);
                                            $set('end_date', $loan->end_date); // Mengatur tanggal selesai peminjaman dengan nama field end_date

                                            // Ambil item dari LoanItem berdasarkan loan_id yang dipilih
                                            // Item yang ditolak tidak ikut dikembalikan
                                            $items = LoanItem::where('loan_id', $state)->returnable()->get();
                                            $set('items', $items->map(function ($item) {
                                                return [
                                                    'loan_item_id' => $item->id,
                                                    'koleksi_id' => $item->koleksi_id,
                                                    'jumlah' => $item->jumlah,
                                                    'kondisi' => 'Baik', // Mengatur kondisi default bisa disesuaikan
                                                ];
                                            })->toArray());
                                        }
                                    } else {
                                        // Reset items jika tidak ada loan yang dipilih
                                        $set('items', []);
                                    }
                                })
                                ->required(),

                            Forms\Components\DatePicker::make('end_date')
                                ->label('Tanggal Selesai')
                                ->readOnly()
                                ->dehydrated(false), // Add this line to prevent saving to database
                            Forms\Components\Select::make('user_id')
                                ->label('Nama Peminjam')
                                ->relationship('user', 'name')
                                // ->readOnly()
                                ->disabled()
                                ->dehydrated()
                                ->required(),
                            Forms\Components\DatePicker::make('loan_date')
                                ->label('Tanggal Peminjaman')
                                ->disabled()
                                ->dehydrated()
                                ->required(),
                            Forms\Components\DatePicker::make('return_date')
                                ->label('Tanggal Pengembalian')
                                ->required()
                                ->minDate(fn (Get $get) => $get('loan_date') ?: now()->subYears(10))
                                ->default(now()),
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
                            Forms\Components\Textarea::make('notes')
                                ->columnSpanFull(),
                        ])->columns(2),
                    Forms\Components\Wizard\Step::make('Item Peminjaman')
                        ->schema([
                            Forms\Components\Repeater::make('items')
                                ->relationship('items')
                                ->schema(fn (Get $get): array => [
                                    Forms\Components\Select::make('loan_item_id')
                                        ->label('Nama Koleksi')
                                        ->options(function () use ($get) {
                                            $data = LoanItem::whereIn('id', function ($query) use ($get) {
                                                $query->select('id')
                                                    ->from('loan_items')
                                                    ->where('loan_id', $get('loan_id'));
                                            })
                                                ->pluck('nama_koleksi', 'id');

                                            return $data;
                                        })
                                        ->reactive()
                                        ->disabled()
                                        ->dehydrated()
                                        ->live(),

                                    Forms\Components\TextInput::make('jumlah')
                                        ->label('Jumlah Barang')
                                        ->numeric()
                                        ->live()
                                        // Jumlah hanya bisa diubah kalau barang kembali berkurang
                                        ->readOnly(fn (Get $get): bool => $get('kondisi') !== KondisiPengembalianEnum::Berkurang->value)
                                        ->minValue(fn (Get $get): int => $get('kondisi') === KondisiPengembalianEnum::Hilang->value ? 0 : 1)
                                        ->maxValue(fn (Get $get): ?int => LoanItem::find($get('loan_item_id'))?->jumlah)
                                        ->helperText(fn (Get $get): ?string => $get('kondisi') === KondisiPengembalianEnum::Berkurang->value
                                            ? 'Isi jumlah barang yang dikembalikan (dipinjam: '.(LoanItem::find($get('loan_item_id'))?->jumlah ?? '-').').'
                                            : null)
                                        ->dehydrated()
                                        ->default(1)
                                        ->required(),
                                    Forms\Components\Select::make('koleksi_id')
                                        ->label('No Inventaris')
                                        ->options(fn () => DataKoleksi::query()
                                            ->get(['id', 'no_inventaris'])
                                            ->mapWithKeys(fn ($koleksi) => [
                                                $koleksi->id => $koleksi->no_inventaris ?? '(Tanpa No. Inventaris)',
                                            ]))
                                        // ->numeric()
                                        ->live()
                                        ->disabled()
                                        ->dehydrated()
                                        ->required(),
                                    Forms\Components\Select::make('kondisi')
                                        ->options(collect(KondisiPengembalianEnum::values())->mapWithKeys(fn ($value) => [$value => $value])->all())
                                        ->default('Baik')
                                        ->live()
                                        ->afterStateUpdated(function ($state, Get $get, callable $set) {
                                            // Hilang = tidak ada yang kembali; selain Berkurang, jumlah kembali penuh
                                            $set('jumlah', match ($state) {
                                                KondisiPengembalianEnum::Hilang->value => 0,
                                                KondisiPengembalianEnum::Berkurang->value => $get('jumlah'),
                                                default => LoanItem::find($get('loan_item_id'))?->jumlah ?? $get('jumlah'),
                                            });
                                        })
                                        ->required(),
                                ])
                                ->columns(4)
                                ->addable(false)
                                ->deletable(false),
                        ]),
                ])
                    ->skippable(fn (string $operation): bool => $operation === 'view')
                    ->submitAction(view('filament.components.pengembalian-wizard-submit'))
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => Pengembalian::query()->with(['loan', 'user', 'items']))
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('loan.number')
                    ->label('No. Peminjaman')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Peminjam')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                    )
                    )
                    ->sortable(),
                Tables\Columns\TextColumn::make('loan_date')
                    ->label('Tanggal Peminjaman')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('return_date')
                    ->label('Tanggal Pengembalian')
                    ->date()
                    ->sortable(),
                // Tables\Columns\TextColumn::make('surat'),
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
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    // Pengembalian bersifat final (read-only) — edit & delete dinonaktifkan
                    Tables\Actions\EditAction::make()->hidden(),
                    Tables\Actions\DeleteAction::make()->hidden(),
                ]),
            ])
            ->bulkActions([
                // Tidak ada bulk-delete untuk riwayat pengembalian
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'loan.number', 'user.name'];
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
            'index' => Pages\ListPengembalians::route('/'),
            'create' => Pages\CreatePengembalian::route('/create'),
            'view' => Pages\ViewPengembalian::route('/{record}'),
            'edit' => Pages\EditPengembalian::route('/{record}/edit'),
        ];
    }
}
