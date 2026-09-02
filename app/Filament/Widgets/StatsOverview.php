<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    use HasWidgetShield;

    protected ?string $heading = 'Statistik Ringkasan';

    public function getHeading(): ?string
    {
        return 'Statistik Ringkasan';
    }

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

        $user = auth()->user();

        // Hitung total koleksi
        $totalKoleksiQuery = DataKoleksi::query();
        if ($user) {
            $user->applyRoleScopeToDataKoleksiQuery($totalKoleksiQuery);
        }
        $totalKoleksi = $totalKoleksiQuery->count();
        $stats[] = Stat::make('Total Koleksi', $totalKoleksi);

        // Ambil semua jenis koleksi dan hitung jumlahnya
        $kelompokKoleksi = KelompokKoleksi::withCount(['dataKoleksi' => function ($q) use ($user) {
            if ($user) {
                $user->applyRoleScopeToDataKoleksiQuery($q);
            }
        }])->get();

        foreach ($kelompokKoleksi as $kelompok) {
            $stats[] = Stat::make($kelompok->name, $kelompok->data_koleksi_count);
        }

        return $stats;
    }
}
