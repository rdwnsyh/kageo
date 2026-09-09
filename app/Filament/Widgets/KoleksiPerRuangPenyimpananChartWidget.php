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

        $palette = [
            '#36A2EB', '#FFCE56', '#4CAF50', '#F44336', '#9966FF',
            '#FF9F40', '#E91E63', '#00BCD4', '#8BC34A', '#FFEB3B',
        ];

        $bgColors = [];
        foreach ($labels as $index => $label) {
            $bgColors[] = $palette[$index % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Koleksi',
                    'data' => $counts,
                    'backgroundColor' => $bgColors,
                    'borderColor' => $bgColors,
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Ruang Penyimpanan',
                        'font' => [
                            'weight' => 'bold',
                        ],
                    ],
                ],
                'y' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Koleksi',
                        'font' => [
                            'weight' => 'bold',
                        ],
                    ],
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

