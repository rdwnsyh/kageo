<?php

namespace App\Filament\Resources\StorageResource\Pages;

use App\Filament\Resources\StorageResource;
use App\Models\Storage;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStorage extends EditRecord
{
    protected static string $resource = StorageResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->modalHeading(function (Storage $record) {
                    if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                        return 'Soft Delete Data';
                    }
                    return 'Hapus Storage';
                })
                ->modalDescription(function (Storage $record) {
                    if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                        return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                    }
                    return 'Apakah Anda yakin ingin menghapus data ini?';
                })
                ->modalSubmitActionLabel(function (Storage $record) {
                    if ($record->dataKoleksi()->exists() || $record->lantai()->exists()) {
                        return 'Soft Delete';
                    }
                    return 'Hapus';
                })
                ->action(function (Actions\DeleteAction $action, Storage $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Storage telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, Storage $record) {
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
            Actions\RestoreAction::make(),
        ];
    }
}
