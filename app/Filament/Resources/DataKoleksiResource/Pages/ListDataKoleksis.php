<?php

namespace App\Filament\Resources\DataKoleksiResource\Pages;

use App\Filament\Resources\DataKoleksiResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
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

    public function getDefaultActiveTab(): string|int|null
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

        // ─── TABS UNTUK DATA ENTRY / KURATOR / VERIFIKATOR / REGISTRAR ────────
        // Kelompok status sama persis dengan filter "Status Workflow".
        foreach (DataKoleksiResource::workflowStatusGroups($user) as $key => $group) {
            $count = (clone $baseRoleQuery())->whereIn('workflow_status', $group['statuses'])->count();

            $tabs[$key] = Tab::make($group['label'])
                ->badge($count > 0 ? (string) $count : null)
                ->badgeColor($group['color'])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', $group['statuses']));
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
