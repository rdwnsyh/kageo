<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JenisKoleksiResource\Pages;
use App\Filament\Resources\JenisKoleksiResource\RelationManagers;
use App\Models\JenisKoleksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class JenisKoleksiResource extends Resource
{
    protected static ?string $model = JenisKoleksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard';
    protected static ?string $navigationLabel = 'Jenis Koleksi';
    protected static ?string $navigationGroup = 'Jenis Koleksi Geologi';
    protected static ?string $pluralModelLabel = 'Data Jenis Koleksi';
    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'data-jenis-koleksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama')
                    ->required()
                    ->maxLength(25),
                Forms\Components\TextInput::make('kategori_bmn')
                    ->required()
                    ->maxLength(14),
                Forms\Components\FileUpload::make('gambar')
                    ->image()
                    ->openable()
                    ->downloadable()
                    ->directory('jenis')
                    ->disk('public'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kategori_bmn')
                    ->label('Kategori BMN')
                    ->sortable(),
                Tables\Columns\ImageColumn::make('gambar')
                    ->circular(),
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
            'index' => Pages\ListJenisKoleksis::route('/'),
            'create' => Pages\CreateJenisKoleksi::route('/create'),
            'view' => Pages\ViewJenisKoleksi::route('/{record}'),
            'edit' => Pages\EditJenisKoleksi::route('/{record}/edit'),
        ];
    }
}
