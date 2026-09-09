<?php

namespace App\Filament\Resources\LoanResource\Pages;

use App\Models\Loan;
use App\Filament\Resources\LoanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLoan extends EditRecord
{
    protected static string $resource = LoanResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        if (in_array($this->getRecord()->status, ['Diproses', 'Disetujui', 'Dikembalikan'])) {
            \Filament\Notifications\Notification::make()
                ->warning()
                ->title('Tidak Dapat Mengedit Data')
                ->body('Data peminjaman yang sudah diproses tidak dapat diedit untuk menjaga riwayat peminjaman (nirsangkal).')
                ->send();

            $this->redirect($this->getResource()::getUrl('index'));
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->hidden(fn (Loan $record): bool => in_array($record->status, ['Diproses', 'Disetujui', 'Dikembalikan'])),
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
}
