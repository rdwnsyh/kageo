<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LantaiResource\Pages;
use App\Filament\Resources\LantaiResource\RelationManagers;
use App\Models\Lantai;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LantaiResource extends Resource
{
    protected static ?string $model = Lantai::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';
    protected static ?string $navigationLabel = 'Lantai';
    protected static ?string $navigationGroup = 'Storage Location';
    protected static ?string $pluralModelLabel = 'Data Lantai';
    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'data-lantai';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('storage_id')
                    ->relationship(name: 'storage', titleAttribute: 'nama')
                    ->required(),
                Forms\Components\TextInput::make('nama')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('storage.nama')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama')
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
            ->defaultSort('nama', 'asc')
            ->defaultSort('storage.nama', 'asc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading(function (\App\Models\Lantai $record) {
                        if ($record->dataKoleksi()->exists()) {
                            return 'Soft Delete Data';
                        }
                        return 'Hapus Lantai';
                    })
                    ->modalDescription(function (\App\Models\Lantai $record) {
                        if ($record->dataKoleksi()->exists()) {
                            return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                        }
                        return 'Apakah Anda yakin ingin menghapus data ini?';
                    })
                    ->modalSubmitActionLabel(function (\App\Models\Lantai $record) {
                        if ($record->dataKoleksi()->exists()) {
                            return 'Soft Delete';
                        }
                        return 'Hapus';
                    })
                    ->action(function (Tables\Actions\DeleteAction $action, \App\Models\Lantai $record) {
                        $record->delete();

                        \Filament\Notifications\Notification::make()
                            ->title('Berhasil Menghapus')
                            ->body('Data Lantai telah disembunyikan dari list.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ForceDeleteAction::make()
                    ->before(function (Tables\Actions\ForceDeleteAction $action, \App\Models\Lantai $record) {
                        if ($record->dataKoleksi()->exists()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal Menghapus Permanen')
                                ->body('Data Lantai tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
                                ->warning()
                                ->persistent()
                                ->send();

                            $action->cancel();
                        }
                    }),
                Tables\Actions\RestoreAction::make(),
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
            'index' => Pages\ListLantais::route('/'),
            'create' => Pages\CreateLantai::route('/create'),
            'view' => Pages\ViewLantai::route('/{record}'),
            'edit' => Pages\EditLantai::route('/{record}/edit'),
        ];
    }
}
