<?php

namespace App\Filament\Resources\UmurGeologiResource\Pages;

use App\Filament\Resources\UmurGeologiResource;
use App\Models\UmurGeologi;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUmurGeologi extends EditRecord
{
    protected static string $resource = UmurGeologiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->modalHeading(function (UmurGeologi $record) {
                    if ($record->dataKoleksiBawah()->exists() || $record->dataKoleksiAtas()->exists()) {
                        return 'Soft Delete Data';
                    }
                    return 'Hapus Umur Geologi';
                })
                ->modalDescription(function (UmurGeologi $record) {
                    if ($record->dataKoleksiBawah()->exists() || $record->dataKoleksiAtas()->exists()) {
                        return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                    }
                    return 'Apakah Anda yakin ingin menghapus data ini?';
                })
                ->modalSubmitActionLabel(function (UmurGeologi $record) {
                    if ($record->dataKoleksiBawah()->exists() || $record->dataKoleksiAtas()->exists()) {
                        return 'Soft Delete';
                    }
                    return 'Hapus';
                })
                ->action(function (Actions\DeleteAction $action, UmurGeologi $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Umur Geologi telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, UmurGeologi $record) {
                    if ($record->dataKoleksiBawah()->exists() || $record->dataKoleksiAtas()->exists()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Gagal Menghapus Permanen')
                            ->body('Data Umur Geologi tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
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
