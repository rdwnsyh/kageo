<?php

namespace App\Filament\Resources;

use App\Enums\OutboundTujuanEnum;
use App\Filament\Resources\OutboundResource\Pages;
use App\Filament\Resources\OutboundResource\RelationManagers;
use App\Models\DataKoleksi;
use App\Models\Outbound;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Support\Enums\IconPosition;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Wizard;

class OutboundResource extends Resource
{
    protected static ?string $model = Outbound::class;
    protected static ?string $navigationIcon = 'letsicon-out';
    protected static ?string $navigationGroup = 'Transaksi';
    protected static ?string $pluralModelLabel = 'Data Outbound';
    protected static ?int $navigationSort = 5;
    protected static ?string $slug = 'data-outbounds';
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Outbound Details')
                        ->schema([
                            Forms\Components\TextInput::make('number')
                                ->label('Nomor Outbound')
                                ->default('OB-' . random_int(100000, 9999999))
                                ->disabled()
                                ->dehydrated()
                                ->unique(ignoreRecord: true)
                                ->required(),
                            Forms\Components\Select::make('user_id')
                                ->label('Peminjam')
                                ->relationship('user', 'name')
                                ->searchable(['name', 'email', 'nip'])
                                ->selectablePlaceholder(false)
                                ->required(),
                            Forms\Components\DatePicker::make('tanggal_outbound')
                                ->label('Tanggal Outbound')
                                ->default(now()),
                            Forms\Components\Textarea::make('notes')
                                ->required()
                                ->columnSpanFull(),
                            /*Forms\Components\FileUpload::make('ktp')
                                ->image()
                                ->directory('ktp')
                                ->disk('public'),*/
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
                            Forms\Components\Select::make('tujuan')
                                ->options([
                                    'dipinjam' => OutboundTujuanEnum::dipinjam->value,
                                    'dipamerkan' => OutboundTujuanEnum::dipamerkan->value,
                                    'observasi' => OutboundTujuanEnum::observasi->value,
                                ])->required(),
                        ])->columns(2),
                    Forms\Components\Wizard\Step::make('Outbound Items')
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
                Tables\Columns\TextColumn::make('tanggal_outbound')
                    ->date(),
                Tables\Columns\TextColumn::make('tujuan')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'dipinjam' => 'success',
                        'dipamerkan' => 'warning',
                        'observasi' => 'danger',
                    }),
                //Tables\Columns\TextColumn::make('surat'),
                Tables\Columns\TextColumn::make('notes'),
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
            ->modifyQueryUsing(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->with([
                'user:id,name,nip,email',
                'creator:id,name',
                'updater:id,name',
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
            'index' => Pages\ListOutbounds::route('/'),
            'create' => Pages\CreateOutbound::route('/create'),
            'view' => Pages\ViewOutbound::route('/{record}'),
            'edit' => Pages\EditOutbound::route('/{record}/edit'),
        ];
    }
}
