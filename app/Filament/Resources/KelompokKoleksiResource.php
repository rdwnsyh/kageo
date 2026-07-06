<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KelompokKoleksiResource\Pages;
use App\Filament\Resources\KelompokKoleksiResource\RelationManagers;
use App\Models\KelompokKoleksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class KelompokKoleksiResource extends Resource
{
    protected static ?string $model = KelompokKoleksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'Kelompok Koleksi';
    protected static ?string $navigationGroup = 'Kelompok Koleksi Geologi';
    protected static ?string $pluralModelLabel = 'Data Kelompok Koleksi';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(35),
                Forms\Components\TextInput::make('kategori_bmn')
                    ->required()
                    ->maxLength(14),
                Forms\Components\FileUpload::make('gambar')
                    ->image()
                    ->openable()
                    ->nullable()
                    ->downloadable()
                    ->directory('jenis')
                    ->disk('public')
                    ->maxSize(2048)
                    ->helperText('Format: JPG, JPEG, PNG. Maksimal: 2MB.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')

                    ->searchable(),

                Tables\Columns\TextColumn::make('kategori_bmn')
                    ->label('Kategori BMN')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ImageColumn::make('gambar')
                    ->disk('public')
                    ->circular(),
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
            'index' => Pages\ListKelompokKoleksis::route('/'),
            'create' => Pages\CreateKelompokKoleksi::route('/create'),
            'view' => Pages\ViewKelompokKoleksi::route('/{record}'),
            'edit' => Pages\EditKelompokKoleksi::route('/{record}/edit'),
        ];
    }
}
