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

        // ─── TABS UNTUK PETUGAS DATA ENTRY ────────────────────────────────────
        if ($user->isDataEntry()) {
            $baseQuery = fn () => $user->applyRoleScopeToDataKoleksiQuery(DataKoleksi::query());

            $countDraft = (clone $baseQuery())->where('workflow_status', DataKoleksi::WORKFLOW_DRAFT)->count();
            $countProses = (clone $baseQuery())->where('workflow_status', '!=', DataKoleksi::WORKFLOW_DRAFT)->count();

            return [
                'draft' => Tab::make('Draft')
                    ->badge($countDraft > 0 ? (string) $countDraft : null)
                    ->badgeColor('gray')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_DRAFT)),

                'dalam_proses' => Tab::make('Terkirim / Dalam Proses')
                    ->badge($countProses > 0 ? (string) $countProses : null)
                    ->badgeColor('info')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', '!=', DataKoleksi::WORKFLOW_DRAFT)),

                'semua' => Tab::make('Semua'),
            ];
        }

        // ─── TABS UNTUK KURATOR ──────────────────────────────────────────────
        if ($user->isKurator()) {
            $baseQuery = fn () => $user->applyCollectionScopeToQuery(DataKoleksi::query());

            $countMenunggu = (clone $baseQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KURATOR)->count();
            $countDikembalikan = (clone $baseQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)->count();
            $countTerkirim = (clone $baseQuery())->whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_VERIFIKATOR,
                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                DataKoleksi::WORKFLOW_REGISTRAR,
                DataKoleksi::WORKFLOW_SELESAI,
            ])->count();

            return [
                'menunggu_kurator' => Tab::make('Menunggu Kurator')
                    ->badge($countMenunggu > 0 ? (string) $countMenunggu : null)
                    ->badgeColor('warning')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KURATOR)),

                'terkirim_ke_verifikator' => Tab::make('Terkirim ke Verifikator')
                    ->badge($countTerkirim > 0 ? (string) $countTerkirim : null)
                    ->badgeColor('info')
                    ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', [
                        DataKoleksi::WORKFLOW_VERIFIKATOR,
                        DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                        DataKoleksi::WORKFLOW_REGISTRAR,
                        DataKoleksi::WORKFLOW_SELESAI,
                    ])),

                'dikembalikan_ke_kurator' => Tab::make('Dikembalikan ke Kurator')
                    ->badge($countDikembalikan > 0 ? (string) $countDikembalikan : null)
                    ->badgeColor('danger')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)),
            ];
        }

        // ─── TABS UNTUK VERIFIKATOR ──────────────────────────────────────────
        if ($user->isVerifikator()) {
            $baseQuery = fn () => $user->applyCollectionScopeToQuery(DataKoleksi::query());

            $countMenunggu = (clone $baseQuery())->whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_VERIFIKATOR,
                DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
            ])->count();

            $countDikembalikanKeKurator = (clone $baseQuery())->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)->count();

            $countTerkirim = (clone $baseQuery())->whereIn('workflow_status', [
                DataKoleksi::WORKFLOW_REGISTRAR,
                DataKoleksi::WORKFLOW_SELESAI,
            ])->count();

            return [
                'menunggu_verifikasi' => Tab::make('Menunggu Verifikasi')
                    ->badge($countMenunggu > 0 ? (string) $countMenunggu : null)
                    ->badgeColor('info')
                    ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', [
                        DataKoleksi::WORKFLOW_VERIFIKATOR,
                        DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                    ])),

                'terkirim_ke_registrar' => Tab::make('Terkirim ke Registrar')
                    ->badge($countTerkirim > 0 ? (string) $countTerkirim : null)
                    ->badgeColor('success')
                    ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('workflow_status', [
                        DataKoleksi::WORKFLOW_REGISTRAR,
                        DataKoleksi::WORKFLOW_SELESAI,
                    ])),

                'dikembalikan_ke_kurator' => Tab::make('Dikembalikan ke Kurator')
                    ->badge($countDikembalikanKeKurator > 0 ? (string) $countDikembalikanKeKurator : null)
                    ->badgeColor('danger')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR)),
            ];
        }

        // ─── TABS UNTUK REGISTRAR ─────────────────────────────────────────────
        if ($user->isRegistrar()) {
            $countMenunggu = DataKoleksi::where('workflow_status', DataKoleksi::WORKFLOW_REGISTRAR)->count();
            $countSelesai = DataKoleksi::where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)->count();
            $countDikembalikan = DataKoleksi::where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR)->count();

            return [
                'menunggu_registrar' => Tab::make('Menunggu Registrar')
                    ->badge($countMenunggu > 0 ? (string) $countMenunggu : null)
                    ->badgeColor('primary')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_REGISTRAR)),

                'selesai' => Tab::make('Selesai')
                    ->badge($countSelesai > 0 ? (string) $countSelesai : null)
                    ->badgeColor('success')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)),

                'dikembalikan_ke_verifikator' => Tab::make('Dikembalikan ke Verifikator')
                    ->badge($countDikembalikan > 0 ? (string) $countDikembalikan : null)
                    ->badgeColor('danger')
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('workflow_status', DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR)),
            ];
        }

        // ─── TABS UNTUK SUPER ADMIN / ADMINISTRATOR ──────────────────────────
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
}
