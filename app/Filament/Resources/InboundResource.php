<?php

namespace App\Filament\Resources;

use App\Enums\InboundAsalKoleksiEnum;
use App\Filament\Resources\InboundResource\Pages;
use App\Filament\Resources\InboundResource\RelationManagers;
use App\Models\DataKoleksi;
use App\Models\Inbound;
use App\Models\OutboundItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;
use Illuminate\Support\Collection;

class InboundResource extends Resource
{
    protected static ?string $model = Inbound::class;
    protected static ?string $navigationIcon = 'letsicon-in';
    protected static ?string $navigationGroup = 'Transaksi';
    protected static ?string $pluralModelLabel = 'Data Inbound';
    protected static ?int $navigationSort = 4;
    protected static ?string $slug = 'data-inbounds';
    protected static bool $shouldRegisterNavigation = false;
    

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Inbound Details')
                        ->schema([
                            Forms\Components\TextInput::make('number')
                                ->label('Nomor Inbound')
                                ->default('IB-' . random_int(100000, 9999999))
                                ->disabled()
                                ->dehydrated()
                                ->unique(ignoreRecord: true)
                                ->required(),
                            Forms\Components\Select::make('user_id')
                                ->label('Kolektor/Peminjam')
                                ->relationship('user', 'name')
                                ->searchable()
                                ->selectablePlaceholder(false)
                                ->required(),
                            Forms\Components\DatePicker::make('tanggal_inbound')
                                ->label('Tanggal Inbound')
                                ->default(now()),
                            Forms\Components\Textarea::make('notes')
                                ->required()
                                ->columnSpanFull(),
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
                                ->disk('public')
                                ->columnSpanFull()
                                ->required()
                                ->maxSize(2048)
                                ->helperText('Format: PDF. Maksimal: 2MB.'),
                            Forms\Components\Select::make('asal_koleksi')
                                ->options([
                                    'pembelian' => InboundAsalKoleksiEnum::pembelian->value,
                                    'pembuatan' => InboundAsalKoleksiEnum::pembuatan->value,
                                    'hibah' => InboundAsalKoleksiEnum::hibah->value,
                                    'barter' => InboundAsalKoleksiEnum::barter->value,
                                    'penyelidikan_geologi' => InboundAsalKoleksiEnum::penyelidikan_geologi->value,
                                    'ekskavasi' => InboundAsalKoleksiEnum::ekskavasi->value,
                                    'peminjaman' => InboundAsalKoleksiEnum::peminjaman->value,
                                ])->required()
                                ->reactive(),

                            /*Forms\Components\Fieldset::make('Detail Peminjaman')
                                ->label('Detail Peminjaman')
                                ->schema([
                                    Forms\Components\Select::make('peminjaman_id')
                                        ->label('No. Peminjaman')
                                        ->relationship('loanItem', 'id')
                                        ->options(function () {
                                            return OutboundItem::whereHas('outbound', function ($query) {
                                                $query->where('tujuan', 'dipinjam');
                                            })->pluck('id', 'id');
                                        })
                                        ->searchable()
                                        ->required()
                                        ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                            $loanItem = OutboundItem::find($state);
                                            if ($loanItem) {
                                                $set('quantity', $loanItem->quantity);
                                            }
                                        }),
                                    Forms\Components\TextInput::make('quantity')
                                        ->numeric()
                                        ->label('Jumlah Barang')
                                        ->required(),
                                    ->rule(function ($get) {
                                            return function ($attribute, $value, $fail) use ($get) {
                                                $loanItem = OutboundItem::find($get('loan_item_id'));
                                                if ($loanItem && $value > $loanItem->quantity) {
                                                    $fail('Jumlah barang keluar melebihi stok tersedia.');
                                                }
                                            };
                                        }),
                                ])
                                ->visible(fn($get) => $get('asal_koleksi') === 'peminjaman'),*/
                        ])->columns(2),
                    Forms\Components\Wizard\Step::make('Inbound Items')
                        ->schema([
                            Forms\Components\Repeater::make('items')
                                ->relationship()
                                ->schema([
                                    Forms\Components\Select::make('koleksi_id')
                                        ->label('No. Inventaris')
                                        //->options(DataKoleksi::query()->pluck('no_inventaris', 'id'))
                                        ->relationship('koleksi', 'no_inventaris')
                                        //->relationship('user', 'name')
                                        ->searchable()
                                        ->required()
                                        //->reactive()
                                        //->preload()
                                        ->live()
                                        ->afterStateUpdated(fn($state, Forms\Set $set) =>
                                        $set('nama_koleksi', DataKoleksi::find($state)?->nama_koleksi)),
                                    Forms\Components\TextInput::make('jumlah')
                                        ->label('Jumlah Barang')
                                        ->numeric()
                                        ->live()
                                        ->dehydrated()
                                        ->default(1)
                                        ->required(),
                                    Forms\Components\TextInput::make('nama_koleksi')
                                        ->label('Nama Koleksi')
                                        ->readOnly()
                                        ->dehydrated(),
                                    //->readOnly()
                                    //->dehydrated(),
                                ])->columns(3)
                        ])
                ])
                ->submitAction(view('filament.components.wizard-submit'))
                ->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Peminjam')
                    ->searchable(query: fn (\Illuminate\Database\Eloquent\Builder $query, string $search) => 
                        $query->whereHas('user', fn ($q) => 
                            $q->where('name', 'like', "%{$search}%")
                              ->orWhere('nip', 'like', "%{$search}%")
                              ->orWhere('email', 'like', "%{$search}%")
                        )
                    )
                    ->sortable(),
                Tables\Columns\TextColumn::make('number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tanggal_inbound')
                    ->date()
                    ->sortable(),
                //Tables\Columns\TextColumn::make('surat'),
                Tables\Columns\SelectColumn::make('asal_koleksi')
                    ->options([
                        'pembelian' => InboundAsalKoleksiEnum::pembelian->value,
                        'pembuatan' => InboundAsalKoleksiEnum::pembuatan->value,
                        'hibah' => InboundAsalKoleksiEnum::hibah->value,
                        'barter' => InboundAsalKoleksiEnum::barter->value,
                        'penyelidikan_geologi' => InboundAsalKoleksiEnum::penyelidikan_geologi->value,
                        'ekskavasi' => InboundAsalKoleksiEnum::ekskavasi->value,
                        'peminjaman' => InboundAsalKoleksiEnum::peminjaman->value,
                    ]),
                Tables\Columns\TextColumn::make('items.koleksi.nama_koleksi')->label('Nama Koleksi'),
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
            ->modifyQueryUsing(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->with([
                'user:id,name,nip,email',
                'creator:id,name',
                'updater:id,name',
                'items.koleksi:id,nama_koleksi',
            ]))
            ->filters([
                //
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
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInbounds::route('/'),
            'create' => Pages\CreateInbound::route('/create'),
            'view' => Pages\ViewInbound::route('/{record}'),
            'edit' => Pages\EditInbound::route('/{record}/edit'),
        ];
    }
}
