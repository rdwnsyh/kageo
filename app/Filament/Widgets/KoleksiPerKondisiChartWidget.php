<?php

namespace App\Filament\Widgets;

use App\Models\DataKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class KoleksiPerKondisiChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Koleksi per Kondisi';

    protected function getData(): array
    {
        $query = DataKoleksi::query();
        if ($user = auth()->user()) {
            $user->applyRoleScopeToDataKoleksiQuery($query);
        }

        $data = $query
            ->select('kondisi', DB::raw('COUNT(*) as count'))
            ->groupBy('kondisi')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            $labels[] = $item->kondisi ?: 'Tidak Diketahui';
            $counts[] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Koleksi',
                    'data' => $counts,
                    'backgroundColor' => [
                        '#4CAF50', // Hijau
                        '#FF9800', // Oranye
                        '#F44336', // Merah
                        '#2196F3', // Biru
                        '#9E9E9E', // Abu-abu
                    ],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
