<?php

namespace App\Filament\Resources\LoanResource\Pages;

use App\Filament\Resources\LoanResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLoan extends CreateRecord
{
    protected static string $resource = LoanResource::class;

    /*protected function afterCreate(): void
    {
        DataKoleksi::updated([
            'status_koleksi' => 'Dipinjam',
        ]);
    }*/
}
