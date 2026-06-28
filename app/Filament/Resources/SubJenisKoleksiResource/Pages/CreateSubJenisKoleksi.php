<?php

namespace App\Filament\Resources\SubJenisKoleksiResource\Pages;

use App\Filament\Resources\SubJenisKoleksiResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSubJenisKoleksi extends CreateRecord
{
    protected static string $resource = SubJenisKoleksiResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
