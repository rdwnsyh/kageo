<?php

namespace App\Filament\Resources\JenisKoleksiResource\Pages;

use App\Filament\Resources\JenisKoleksiResource;
use App\Models\JenisKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditJenisKoleksi extends EditRecord
{
    protected static string $resource = JenisKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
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
                ->action(function (Actions\DeleteAction $action, JenisKoleksi $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Jenis Koleksi telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    $action->success();
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, JenisKoleksi $record) {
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
            Actions\RestoreAction::make(),
        ];
    }
}
