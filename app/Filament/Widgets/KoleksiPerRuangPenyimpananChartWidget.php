<?php

namespace App\Filament\Widgets;

use App\Models\DataKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class KoleksiPerRuangPenyimpananChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Koleksi per Ruang Penyimpanan';

    protected function getData(): array
    {
        $query = DataKoleksi::query();
        if ($user = auth()->user()) {
            $user->applyRoleScopeToDataKoleksiQuery($query);
        }

        $data = $query
            ->select('ruang_penyimpanan', DB::raw('COUNT(*) as count'))
            ->groupBy('ruang_penyimpanan')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            $labels[] = $item->ruang_penyimpanan ?: 'Tidak Diketahui';
            $counts[] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Koleksi',
                    'data' => $counts,
                    'backgroundColor' => [
                        '#36A2EB', // Biru
                        '#FFCE56', // Kuning
                        '#4CAF50', // Hijau
                        '#F44336', // Merah
                        '#9966FF', // Ungu
                    ],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
