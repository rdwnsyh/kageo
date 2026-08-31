<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDataKoleksi extends EditRecord
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function beforeSave(): void
    {
        $data = $this->data;

        if (($data['ruang_penyimpanan'] ?? '') === 'Non Storage') {
            // Reset storage-related fields
            $this->record->storage_id = null;
            $this->record->lantai_id = null;
            $this->record->no_lajur = null;
            $this->record->no_lemari = null;
            $this->record->no_laci = null;
            $this->record->no_slot = null;
        } elseif (($data['ruang_penyimpanan'] ?? '') === 'Storage') {
            // Reset lokasi field
            $this->record->lokasi = null;
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau'] = $data['pulau_luar'] ?? null;
            $data['propinsi'] = $data['propinsi_luar'] ?? null;
            $data['kota'] = $data['kota_luar'] ?? null;
        }

        unset($data['pulau_luar'], $data['propinsi_luar'], $data['kota_luar']);

        if (($data['ruang_penyimpanan'] ?? '') === 'Non Storage') {
            $data['storage_id'] = null;
            $data['lantai_id'] = null;
            $data['no_lajur'] = null;
            $data['no_lemari'] = null;
            $data['no_laci'] = null;
            $data['no_slot'] = null;
        } elseif (($data['ruang_penyimpanan'] ?? '') === 'Storage') {
            $data['lokasi'] = null;
        }

        $data['umur_geologi'] = \App\Models\DataKoleksi::buildUmurGeologiRingkasan(
            $data['umur_geologi_bawah_id'] ?? null,
            $data['umur_geologi_atas_id'] ?? null,
        );

        return $data;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! in_array($data['ruang_penyimpanan'] ?? null, ['Storage', 'Non Storage'])) {
            if (! empty($data['storage_id'])) {
                $data['ruang_penyimpanan'] = 'Storage';
            } elseif (! empty($data['lokasi'])) {
                $data['ruang_penyimpanan'] = 'Non Storage';
            } else {
                $data['ruang_penyimpanan'] = null;
            }
        }

        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau_luar'] = $data['pulau'] ?? null;
            $data['propinsi_luar'] = $data['propinsi'] ?? null;
            $data['kota_luar'] = $data['kota'] ?? null;
        }

        return $data;
    }
}
