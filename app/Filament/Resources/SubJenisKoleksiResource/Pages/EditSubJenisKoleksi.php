<?php

namespace App\Filament\Resources\SubJenisKoleksiResource\Pages;

use App\Filament\Resources\SubJenisKoleksiResource;
use App\Models\SubJenisKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubJenisKoleksi extends EditRecord
{
    protected static string $resource = SubJenisKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->modalHeading(function (SubJenisKoleksi $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Soft Delete Data';
                    }
                    return 'Hapus Sub Jenis Koleksi';
                })
                ->modalDescription(function (SubJenisKoleksi $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                    }
                    return 'Apakah Anda yakin ingin menghapus data ini?';
                })
                ->modalSubmitActionLabel(function (SubJenisKoleksi $record) {
                    if ($record->dataKoleksi()->exists()) {
                        return 'Soft Delete';
                    }
                    return 'Hapus';
                })
                ->action(function (Actions\DeleteAction $action, SubJenisKoleksi $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Sub Jenis Koleksi telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, SubJenisKoleksi $record) {
                    if ($record->dataKoleksi()->exists()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Gagal Menghapus Permanen')
                            ->body('Data Sub Jenis Koleksi tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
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
