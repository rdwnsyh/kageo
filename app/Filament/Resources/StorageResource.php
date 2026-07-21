<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StorageResource\Pages;
use App\Filament\Resources\StorageResource\RelationManagers;
use App\Models\Storage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StorageResource extends Resource
{
    protected static ?string $model = Storage::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?string $navigationGroup = 'Storage Location';
    protected static ?string $pluralModelLabel = 'Data Storage';
    protected static ?int $navigationSort = 7;
    protected static ?string $slug = 'data-storages';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama')
                    ->required()
                    ->maxLength(10),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    // ->defaultSort('nama', 'asc')
                    ->sortable(),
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
            ->defaultSort('id', 'asc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading(function (\App\Models\Storage $record) {
                        if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                            return 'Soft Delete Data';
                        }
                        return 'Hapus Storage';
                    })
                    ->modalDescription(function (\App\Models\Storage $record) {
                        if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                            return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                        }
                        return 'Apakah Anda yakin ingin menghapus data ini?';
                    })
                    ->modalSubmitActionLabel(function (\App\Models\Storage $record) {
                        if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                            return 'Soft Delete';
                        }
                        return 'Hapus';
                    })
                    ->action(function (Tables\Actions\DeleteAction $action, \App\Models\Storage $record) {
                        $record->delete();

                        \Filament\Notifications\Notification::make()
                            ->title('Berhasil Menghapus')
                            ->body('Data Storage telah disembunyikan dari list.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ForceDeleteAction::make()
                    ->before(function (Tables\Actions\ForceDeleteAction $action, \App\Models\Storage $record) {
                        if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal Menghapus Permanen')
                                ->body('Data Storage tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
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
            'index' => Pages\ListStorages::route('/'),
            'create' => Pages\CreateStorage::route('/create'),
            'view' => Pages\ViewStorage::route('/{record}'),
            'edit' => Pages\EditStorage::route('/{record}/edit'),
        ];
    }
}
