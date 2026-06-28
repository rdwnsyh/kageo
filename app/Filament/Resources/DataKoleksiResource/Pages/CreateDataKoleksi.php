<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateDataKoleksi extends CreateRecord
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['ditemukan'] ?? '') === 'Luar Negeri') {
            $data['pulau'] = $data['pulau_luar'] ?? null;
            $data['propinsi'] = $data['propinsi_luar'] ?? null;
            $data['kota'] = $data['kota_luar'] ?? null;
        }
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
