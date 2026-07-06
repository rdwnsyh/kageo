<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UmurGeologiResource\Pages;
use App\Models\UmurGeologi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UmurGeologiResource extends Resource
{
    protected static ?string $model = UmurGeologi::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Umur Geologi';
    protected static ?string $navigationGroup = 'Master Data';
    protected static ?string $modelLabel = 'Umur Geologi';
    protected static ?string $pluralModelLabel = 'Umur Geologi (Kala)';
    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'umur-geologi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('urutan')
                    ->label('Urutan')
                    ->helperText('Urutan dari termuda (1) ke tertua. Menentukan batasan pilihan Batas Atas.')
                    ->required(fn (string $operation): bool => $operation !== 'view')
                    ->numeric()
                    ->minValue(1)
                    ->integer()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('kala')
                    ->label('Kala')
                    ->required(fn (string $operation): bool => $operation !== 'view')
                    ->maxLength(255),
                Forms\Components\TextInput::make('batas_bawah')
                    ->label('Batas Bawah (Mulai)')
                    ->helperText('Juta Tahun Lalu (Jtl). Umur tertua Kala ini — nilai lebih besar.')
                    ->required(fn (string $operation): bool => $operation !== 'view')
                    ->numeric(),
                Forms\Components\TextInput::make('batas_atas')
                    ->label('Batas Atas (Berakhir)')
                    ->helperText('Juta Tahun Lalu (Jtl). Umur termuda Kala ini — nilai lebih kecil.')
                    ->required(fn (string $operation): bool => $operation !== 'view')
                    ->numeric(),
            ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
                Tables\Columns\TextColumn::make('kala')
                    ->label('Kala')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('batas_bawah')
                    ->label('Batas Bawah (Jtl)')
                    ->numeric(decimalPlaces: 4)
                    ->sortable(),
                Tables\Columns\TextColumn::make('batas_atas')
                    ->label('Batas Atas (Jtl)')
                    ->numeric(decimalPlaces: 4)
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('urutan', 'asc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
            'index' => Pages\ListUmurGeologis::route('/'),
            'create' => Pages\CreateUmurGeologi::route('/create'),
            'view' => Pages\ViewUmurGeologi::route('/{record}'),
            'edit' => Pages\EditUmurGeologi::route('/{record}/edit'),
        ];
    }
}
