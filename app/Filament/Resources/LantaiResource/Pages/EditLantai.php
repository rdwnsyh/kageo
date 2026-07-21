<?php

namespace App\Filament\Resources\LantaiResource\Pages;

use App\Filament\Resources\LantaiResource;
use App\Models\Lantai;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLantai extends EditRecord
{
    protected static string $resource = LantaiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->modalHeading(function (Lantai $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Soft Delete Data';
                    }
                    return 'Hapus Lantai';
                })
                ->modalDescription(function (Lantai $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                    }
                    return 'Apakah Anda yakin ingin menghapus data ini?';
                })
                ->modalSubmitActionLabel(function (Lantai $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Soft Delete';
                    }
                    return 'Hapus';
                })
                ->action(function (Actions\DeleteAction $action, Lantai $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Lantai telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, Lantai $record) {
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
            Actions\RestoreAction::make(),
        ];
    }
}
