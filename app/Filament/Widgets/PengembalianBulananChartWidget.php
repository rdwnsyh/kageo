<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Pengembalian;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;

class PengembalianBulananChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Grafik Pengembalian per Bulan';

    protected function getData(): array
    {
        $returnData = Pengembalian::query()
            ->selectRaw('EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy(DB::raw('EXTRACT(MONTH FROM created_at)'))
            ->orderBy('month')
            ->get();

        $monthlyReturnData = array_fill(1, 12, 0);
        foreach ($returnData as $item) {
            $monthlyReturnData[(int)$item->month] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Pengembalian',
                    'data' => array_values($monthlyReturnData),
                    'backgroundColor' => 'rgba(76, 175, 80, 0.8)',
                    'borderColor' => '#4CAF50',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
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
                        'text' => 'Bulan',
                        'font' => [
                            'weight' => 'bold',
                        ],
                    ],
                ],
                'y' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Pengembalian',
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
