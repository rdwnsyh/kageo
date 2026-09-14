<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDataKoleksis extends ListRecords
{
    protected static string $resource = DataKoleksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        $user = auth()->user();

        if ($user?->isDataEntry()) {
            return 'draft';
        }

        if ($user?->isKurator()) {
            return 'menunggu_kurator';
        }

        if ($user?->isVerifikator()) {
            return 'menunggu_verifikasi';
        }

        if ($user?->isRegistrar()) {
            return 'menunggu_registrar';
        }

        return null;
    }

    public function getTabs(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        // ─── TABS UNTUK SUPER ADMIN / ADMINISTRATOR / MANAJEMEN ──────────────
        if ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Administrator2', 'Admin Koleksi']) || $user->isManajemen()) {
            $tabs = [
                'all' => Tab::make('Semua'),
            ];

            $allLabels = DataKoleksi::workflowStatusLabels();
            foreach ($allLabels as $statusKey => $label) {
                $count = DataKoleksi::where('workflow_status', $statusKey)->count();
                $color = DataKoleksi::workflowStatusColor($statusKey);

                $tabs[$statusKey] = Tab::make($label)
                    ->badge($count > 0 ? (string) $count : null)
                    ->badgeColor($color)
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', $statusKey));
            }

            return $tabs;
        }

        $tabs = [];
        $baseRoleQuery = fn () => $user->applyRoleScopeToDataKoleksiQuery(DataKoleksi::query());

        // ─── TABS UNTUK PETUGAS DATA ENTRY ────────────────────────────────────
        if ($user->isDataEntry()) {
            $countDraft = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_DRAFT)->count();
            $countProses = (clone $baseRoleQuery())->where('workflow_status', '!=', DataKoleksi::WORKFLOW_DRAFT)->count();

            $tabs['draft'] = Tab::make('Draft')
                ->badge($countDraft > 0 ? (string) $countDraft : null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_DRAFT));

            $tabs['dalam_proses'] = Tab::make('Terkirim / Dalam Proses')
                ->badge($countProses > 0 ? (string) $countProses : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', '!=', DataKoleksi::WORKFLOW_DRAFT));
        }

        // ─── TABS UNTUK KURATOR ──────────────────────────────────────────────
        if ($user->isKurator()) {
            $countMenunggu = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KURATOR)->count();
            $countDikembalikan = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)->count();
            $countTerkirim = (clone $baseRoleQuery())->whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_VERIFIKATOR,
                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
            ])->count();

            $tabs['menunggu_kurator'] = Tab::make('Menunggu Kurator')
                ->badge($countMenunggu > 0 ? (string) $countMenunggu : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KURATOR));

            $tabs['terkirim_ke_verifikator'] = Tab::make('Terkirim ke Verifikator')
                ->badge($countTerkirim > 0 ? (string) $countTerkirim : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', [
                    DataKoleksi::WORKFLOW_VERIFIKATOR,
                    DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                ]));

            $tabs['dikembalikan_ke_kurator'] = Tab::make('Dikembalikan ke Kurator')
                ->badge($countDikembalikan > 0 ? (string) $countDikembalikan : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR));
        }

        // ─── TABS UNTUK VERIFIKATOR ──────────────────────────────────────────
        if ($user->isVerifikator()) {
            $countMenungguVerif = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_VERIFIKATOR)->count();
            $countDikembalikanKeVerif = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR)->count();

            $countTerkirimRegistrar = (clone $baseRoleQuery())->whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_REGISTRAR,
                DataKoleksi::WORKFLOW_SELESAI,
            ])->count();

            $tabs['menunggu_verifikasi'] = Tab::make('Menunggu Verifikasi')
                ->badge($countMenungguVerif > 0 ? (string) $countMenungguVerif : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_VERIFIKATOR));

            $tabs['dikembalikan_ke_verifikator'] = Tab::make('Dikembalikan ke Verifikator')
                ->badge($countDikembalikanKeVerif > 0 ? (string) $countDikembalikanKeVerif : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR));

            $tabs['terkirim_ke_registrar'] = Tab::make('Terkirim ke Registrar')
                ->badge($countTerkirimRegistrar > 0 ? (string) $countTerkirimRegistrar : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', [
                    DataKoleksi::WORKFLOW_REGISTRAR,
                    DataKoleksi::WORKFLOW_SELESAI,
                ]));

            if (! isset($tabs['dikembalikan_ke_kurator'])) {
                $countDikembalikanKeKurator = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)->count();

                $tabs['dikembalikan_ke_kurator'] = Tab::make('Dikembalikan ke Kurator')
                    ->badge($countDikembalikanKeKurator > 0 ? (string) $countDikembalikanKeKurator : null)
                    ->badgeColor('danger')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR));
            }
        }

        // ─── TABS UNTUK REGISTRAR ─────────────────────────────────────────────
        if ($user->isRegistrar()) {
            $countMenungguRegistrar = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_REGISTRAR)->count();
            $countSelesai = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)->count();
            $countDikembalikanVerif = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR)->count();

            $tabs['menunggu_registrar'] = Tab::make('Menunggu Registrar')
                ->badge($countMenungguRegistrar > 0 ? (string) $countMenungguRegistrar : null)
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_REGISTRAR));

            $tabs['selesai'] = Tab::make('Selesai')
                ->badge($countSelesai > 0 ? (string) $countSelesai : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI));

            $tabs['dikembalikan_ke_verifikator'] = Tab::make('Dikembalikan ke Verifikator')
                ->badge($countDikembalikanVerif > 0 ? (string) $countDikembalikanVerif : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR));
        }

        // ─── TABS UNTUK ADMIN BMN ─────────────────────────────────────────────
        if ($user->isAdminBmn()) {
            $countSelesaiBmn = (clone $baseRoleQuery())->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)->count();
            $countPenetapanNup = (clone $baseRoleQuery())->where('workflow_status', 'PENETAPAN_NUP')->count();

            $tabs['bmn_selesai'] = Tab::make('Selesai (Siap NUP BMN)')
                ->badge($countSelesaiBmn > 0 ? (string) $countSelesaiBmn : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI));

            $tabs['penetapan_nup'] = Tab::make('Penetapan NUP BMN')
                ->badge($countPenetapanNup > 0 ? (string) $countPenetapanNup : null)
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', 'PENETAPAN_NUP'));
        }

        if (empty($tabs)) {
            $tabs['all'] = Tab::make('Semua');
        }

        return $tabs;
    }
}
