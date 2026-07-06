<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubJenisKoleksiResource\Pages;
use App\Filament\Resources\SubJenisKoleksiResource\RelationManagers;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\SubJenisKoleksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use NunoMaduro\Collision\Adapters\Phpunit\State;

class SubJenisKoleksiResource extends Resource
{
    protected static ?string $model = SubJenisKoleksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';
    protected static ?string $navigationLabel = 'Sub Jenis Koleksi';
    protected static ?string $navigationGroup = 'Jenis Koleksi Geologi';
    protected static ?string $pluralModelLabel = 'Data Sub Jenis Koleksi';
    protected static ?int $navigationSort = 6;
    protected static ?string $slug = 'data-sub-jenis-koleksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('kelompok_koleksi_id')
                    ->relationship('kelompok_koleksi', 'name')
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn(Set $set) => $set('jenis_koleksi_id', null))
                    ->required(),
                Forms\Components\Select::make('jenis_koleksi_id')
                ->label('Jenis Koleksi')
                    ->options(fn(Get $get): Collection => JenisKoleksi::query()
                        ->where('kelompok_koleksi_id', $get('kelompok_koleksi_id'))
                        ->pluck('nama_jenis_koleksi', 'id'))
                    ->preload()
                    ->live()
                    ->required(),
                Forms\Components\TextInput::make('nama_subjenis_koleksi')
                    ->required()
                    ->maxLength(25),
                Forms\Components\TextInput::make('kode')
                    ->required()
                    ->maxLength(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kelompok_koleksi.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('jenis_koleksi.nama_jenis_koleksi')
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_subjenis_koleksi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kode')
                    ->searchable(),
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
            'index' => Pages\ListSubJenisKoleksis::route('/'),
            'create' => Pages\CreateSubJenisKoleksi::route('/create'),
            'view' => Pages\ViewSubJenisKoleksi::route('/{record}'),
            'edit' => Pages\EditSubJenisKoleksi::route('/{record}/edit'),
        ];
    }
}
