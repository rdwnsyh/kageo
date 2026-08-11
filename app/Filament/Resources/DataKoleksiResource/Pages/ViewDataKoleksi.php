<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDataKoleksi extends ViewRecord
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        $canEditOrDelete = function ($record): bool {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            if ($user->isSuperAdmin() || $user->hasRole('Administrator')) {
                return true;
            }

            if ($user->isDataEntry()) {
                // Data Entry read-only setelah submit
                return false;
            }

            if ($user->isKurator()) {
                // Kurator hanya bisa edit/delete jika data berada di antrian Kurator
                return in_array($record->workflow_status, [
                    DataKoleksi::WORKFLOW_KURATOR,
                    DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                ]);
            }

            if ($user->isVerifikator()) {
                // Verifikator hanya bisa edit/delete jika data berada di antrian Verifikator
                return in_array($record->workflow_status, [
                    DataKoleksi::WORKFLOW_VERIFIKATOR,
                    DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                ]);
            }

            if ($user->isRegistrar()) {
                return $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR;
            }

            return false;
        };

        return [
            // Registrar: approve & terbitkan nomor
            Actions\Action::make('approve_registrar')
                ->label('Approve & Terbitkan Nomor')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn ($record) =>
                    (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_approve_registrar')) &&
                    $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                )
                ->requiresConfirmation()
                ->modalHeading('Approve & Terbitkan Nomor Registrasi/Inventaris?')
                ->modalDescription('Nomor Registrasi dan Inventaris akan diterbitkan secara otomatis. Tindakan ini tidak dapat dibatalkan.')
                ->action(function ($record) {
                    $noRegistrasi = DataKoleksi::generateNextNoRegistrasi();
                    $noInventaris = DataKoleksi::generateNextNoInventaris($record->kode_koleksi);
                    $record->update([
                        'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                        'no_registrasi'  => $noRegistrasi,
                        'no_inventaris'  => $noInventaris,
                        'catatan_return' => null,
                    ]);
                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title('Data disetujui!')
                        ->body("No. Registrasi: {$noRegistrasi} | No. Inventaris: {$noInventaris}")
                        ->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            // Registrar: kembalikan ke verifikator
            Actions\Action::make('kembalikan_ke_verifikator')
                ->label('Kembalikan ke Verifikator')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn ($record) =>
                    (auth()->user()?->isRegistrar() || auth()->user()?->can('workflow_kembalikan_ke_verifikator')) &&
                    $record->workflow_status === DataKoleksi::WORKFLOW_REGISTRAR
                )
                ->form([
                    \Filament\Forms\Components\Textarea::make('catatan')
                        ->label('Catatan / Alasan Pengembalian ke Verifikator')
                        ->required()
                        ->maxLength(500),
                ])
                ->action(function ($record, array $data) {
                    $record->update([
                        'workflow_status' => DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        'catatan_return'  => $data['catatan'],
                    ]);
                    \Filament\Notifications\Notification::make()
                        ->warning()->title('Data dikembalikan ke Verifikator')->send();
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            Actions\EditAction::make()
                ->visible($canEditOrDelete),
            Actions\DeleteAction::make()
                ->visible($canEditOrDelete),
            Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }
}
