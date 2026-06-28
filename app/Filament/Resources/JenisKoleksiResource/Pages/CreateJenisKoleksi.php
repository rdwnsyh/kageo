<?php

namespace App\Filament\Resources\JenisKoleksiResource\Pages;

use App\Filament\Resources\JenisKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateJenisKoleksi extends CreateRecord
{
    protected static string $resource = JenisKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
