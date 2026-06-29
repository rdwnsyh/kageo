<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    public static function getLabel(): string
    {
        return 'Statistik Ringkasan';
    }

    protected function getStats(): array
    {
        $startDate = ! is_null($this->filters['startDate'] ?? null) ?
            Carbon::parse($this->filters['startDate']) :
            null;

        $endDate = ! is_null($this->filters['endDate'] ?? null) ?
            Carbon::parse($this->filters['endDate']) :
            now();
        $stats = [];

        // Hitung total koleksi
        $totalKoleksi = DataKoleksi::count();
        $stats[] = Stat::make('Total Koleksi', $totalKoleksi)
            ->description('Jumlah Koleksi')
            ->descriptionIcon('heroicon-m-arrow-trending-up')
            ->chart([7, 2, 10, 3, 15, 4, 17])
            ->color('primary');

        // Ambil semua jenis koleksi dan hitung jumlahnya
        $kelompokKoleksi = KelompokKoleksi::withCount(['dataKoleksi'])->get();

        foreach ($kelompokKoleksi as $kelompok) {
            $stats[] = Stat::make($kelompok->name, $kelompok->data_koleksi_count)
                ->description($kelompok->name)
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart([10, 7, 13, 9, 12, 8, 17])
                ->color('success');
        }

        return $stats;
    }
}
