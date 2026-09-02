<?php

namespace App\Filament\Resources\PenetapanNupBmnResource\Pages;

use App\Filament\Resources\PenetapanNupBmnResource;
use App\Models\DataKoleksi;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPenetapanNupBmn extends ListRecords
{
    protected static string $resource = PenetapanNupBmnResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'belum_ditetapkan';
    }

    public function getTabs(): array
    {
        $baseQuery = fn () => DataKoleksi::query()
            ->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)
            ->whereNotNull('no_registrasi');

        $countBelum = (clone $baseQuery())
            ->where(fn (Builder $q) => $q->whereNull('nup_bmn')->orWhere('nup_bmn', ''))
            ->count();

        $countSudah = (clone $baseQuery())
            ->whereNotNull('nup_bmn')
            ->where('nup_bmn', '!=', '')
            ->count();

        return [
            'belum_ditetapkan' => Tab::make('Belum Ditetapkan NUP')
                ->badge($countBelum > 0 ? (string) $countBelum : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('nup_bmn')->orWhere('nup_bmn', ''))),

            'sudah_ditetapkan' => Tab::make('Sudah Ditetapkan NUP')
                ->badge($countSudah > 0 ? (string) $countSudah : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('nup_bmn')->where('nup_bmn', '!=', '')),

            'semua' => Tab::make('Semua'),
        ];
    }
}
