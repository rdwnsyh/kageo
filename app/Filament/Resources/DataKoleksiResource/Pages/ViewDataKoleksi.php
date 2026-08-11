<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewDataKoleksi extends ViewRecord
{
    protected static string $resource = DataKoleksiResource::class;

    public ?string $approvedNoRegistrasi = null;
    public ?string $approvedNoInventaris = null;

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
            // Modal Sukses Hasil Penerbitan Nomor
            Actions\Action::make('showApprovalSuccessModal')
                ->label('Penerbitan Nomor Berhasil')
                ->modalHeading('🎉 Data Berhasil Disetujui!')
                ->modalDescription('Nomor Registrasi dan Nomor Inventaris telah berhasil diterbitkan dan disimpan ke database:')
                ->modalSubmitActionLabel('Tutup')
                ->modalCancelAction(false)
                ->form(fn () => [
                    \Filament\Forms\Components\TextInput::make('no_registrasi_result')
                        ->label('No. Registrasi')
                        ->default($this->approvedNoRegistrasi)
                        ->readOnly(),
                    \Filament\Forms\Components\TextInput::make('no_inventaris_result')
                        ->label('No. Inventaris')
                        ->default($this->approvedNoInventaris ?? '-')
                        ->readOnly(),
                ])
                ->action(function () {
                    $this->redirect(static::getResource()::getUrl('index'));
                }),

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
                ->modalHeading('Approve & Terbitkan Nomor?')
                ->modalDescription('Nomor Registrasi dan Nomor Inventaris akan diterbitkan secara otomatis oleh sistem.')
                ->modalSubmitActionLabel('Approve & Simpan')
                ->modalCancelActionLabel('Batal')
                ->action(function ($record) {
                    $noReg = DataKoleksi::generateNextNoRegistrasi();
                    $noInv = DataKoleksi::generateNextNoInventaris($record->kode_koleksi);

                    $record->update([
                        'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                        'no_registrasi'  => $noReg,
                        'no_inventaris'  => $noInv,
                        'catatan_return' => null,
                    ]);

                    $this->approvedNoRegistrasi = $noReg;
                    $this->approvedNoInventaris = $noInv;

                    $this->mountAction('showApprovalSuccessModal');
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
