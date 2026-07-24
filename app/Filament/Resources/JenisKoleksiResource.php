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
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_jenis_koleksi')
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
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading(function (JenisKoleksi $record) {
                        if ($record->dataKoleksi()->exists() || $record->sub_jenis_koleksis()->exists()) {
                            return 'Soft Delete Data';
                        }
                        return 'Hapus Jenis Koleksi';
                    })
                    ->modalDescription(function (JenisKoleksi $record) {
                        if ($record->dataKoleksi()->exists() || $record->sub_jenis_koleksis()->exists()) {
                            return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                        }
                        return 'Apakah Anda yakin ingin menghapus data ini?';
                    })
                    ->modalSubmitActionLabel(function (JenisKoleksi $record) {
                        if ($record->dataKoleksi()->exists() || $record->sub_jenis_koleksis()->exists()) {
                            return 'Soft Delete';
                        }
                        return 'Hapus';
                    })
                    ->action(function (Tables\Actions\DeleteAction $action, JenisKoleksi $record) {
                        $record->delete();

                        \Filament\Notifications\Notification::make()
                            ->title('Berhasil Menghapus')
                            ->body('Data Jenis Koleksi telah disembunyikan dari list.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ForceDeleteAction::make()
                    ->before(function (Tables\Actions\ForceDeleteAction $action, JenisKoleksi $record) {
                        if ($record->dataKoleksi()->exists() || $record->sub_jenis_koleksis()->exists()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal Menghapus Permanen')
                                ->body('Data Jenis Koleksi tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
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
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (Tables\Actions\DeleteBulkAction $action, \Illuminate\Support\Collection $records) {
                            foreach ($records as $record) {
                                $record->delete();
                            }
                            
                            \Filament\Notifications\Notification::make()
                                ->title("Berhasil Menghapus")
                                ->body("Berhasil menyembunyikan " . count($records) . " data Jenis Koleksi dari list.")
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->action(function (Tables\Actions\ForceDeleteBulkAction $action, \Illuminate\Support\Collection $records) {
                            $deletedCount = 0;
                            $skippedCount = 0;
                            
                            foreach ($records as $record) {
                                if ($record->dataKoleksi()->exists() || $record->sub_jenis_koleksis()->exists()) {
                                    $skippedCount++;
                                } else {
                                    $record->forceDelete();
                                    $deletedCount++;
                                }
                            }
                            
                            if ($skippedCount > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title("Penghapusan Sebagian")
                                    ->body("Berhasil menghapus permanen {$deletedCount} data. {$skippedCount} data Jenis Koleksi lainnya dilewati karena sedang digunakan pada data lain.")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            } else if ($deletedCount > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title("Berhasil Menghapus")
                                    ->body("Berhasil menghapus permanen {$deletedCount} data Jenis Koleksi.")
                                    ->success()
                                    ->send();
                            }
                        }),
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
