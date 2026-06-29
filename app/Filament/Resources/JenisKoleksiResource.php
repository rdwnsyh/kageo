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
                Forms\Components\Select::make('kelompok_koleksi_id')
                    ->relationship('kelompok_koleksi', 'name')
                    ->required(),
                Forms\Components\TextInput::make('nama_jenis_koleksi')
                    ->required()
                    ->maxLength(25),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kelompok_koleksi.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_jenis_koleksi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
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
