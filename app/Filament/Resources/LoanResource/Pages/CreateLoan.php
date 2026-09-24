<?php

namespace App\Filament\Resources\LoanResource\Pages;

use App\Filament\Resources\LoanResource;
use App\Models\DataKoleksi;
use App\Models\Loan;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLoan extends CreateRecord
{
    protected static string $resource = LoanResource::class;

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
        if (! empty($data['user_id']) && Loan::withTrashed()->where('number', $data['number'] ?? '')->exists()) {
            $data['number'] = Loan::generateLoanNumber($data['user_id']);
        }

        // Field status dikunci bagi role tanpa izin update_loan (tidak ikut terkirim).
        if (! LoanResource::canChangeStatus()) {
            $data['status'] = 'Baru';
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /*protected function afterCreate(): void
    {
        DataKoleksi::updated([
            'status_koleksi' => 'Dipinjam',
        ]);
    }*/
}
