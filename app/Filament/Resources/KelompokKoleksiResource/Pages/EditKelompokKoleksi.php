<?php

namespace App\Filament\Resources\KelompokKoleksiResource\Pages;

use App\Filament\Resources\KelompokKoleksiResource;
use App\Models\KelompokKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKelompokKoleksi extends EditRecord
{
    protected static string $resource = KelompokKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->modalHeading(function (KelompokKoleksi $record) {
                    if ($record->dataKoleksi()->exists() || $record->jenisKoleksi()->exists() || $record->subJenisKoleksi()->exists()) {
                        return 'Soft Delete Data';
                    }
                    return 'Hapus Kelompok Koleksi';
                })
                ->modalDescription(function (KelompokKoleksi $record) {
                    if ($record->dataKoleksi()->exists() || $record->jenisKoleksi()->exists() || $record->subJenisKoleksi()->exists()) {
                        return 'Data ini sedang digunakan pada data lain. Apakah Anda yakin ingin melakukan Soft Delete untuk menyembunyikan data ini dari list?';
                    }
                    return 'Apakah Anda yakin ingin menghapus data ini?';
                })
                ->modalSubmitActionLabel(function (KelompokKoleksi $record) {
                    if ($record->dataKoleksi()->exists() || $record->jenisKoleksi()->exists() || $record->subJenisKoleksi()->exists()) {
                        return 'Soft Delete';
                    }
                    return 'Hapus';
                })
                ->action(function (Actions\DeleteAction $action, KelompokKoleksi $record) {
                    $record->delete();

                    \Filament\Notifications\Notification::make()
                        ->title('Berhasil Menghapus')
                        ->body('Data Kelompok Koleksi telah disembunyikan dari list.')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                }),
            Actions\ForceDeleteAction::make()
                ->before(function (Actions\ForceDeleteAction $action, KelompokKoleksi $record) {
                    if ($record->dataKoleksi()->exists() || $record->jenisKoleksi()->exists() || $record->subJenisKoleksi()->exists()) {
                        \Filament\Notifications\Notification::make()
                            ->title('Gagal Menghapus Permanen')
                            ->body('Data Kelompok Koleksi tidak dapat dihapus permanen karena sedang digunakan pada data lain.')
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
