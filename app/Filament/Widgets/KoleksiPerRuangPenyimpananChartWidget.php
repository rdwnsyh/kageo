<?php

namespace App\Filament\Widgets;

use App\Models\DataKoleksi;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class KoleksiPerRuangPenyimpananChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Koleksi per Ruang Penyimpanan';

    protected function getData(): array
    {
        $data = DataKoleksi::query()
            ->select('ruang_penyimpanan', DB::raw('COUNT(*) as count'))
            ->groupBy('ruang_penyimpanan')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            $labels[] = $item->ruang_penyimpanan ?: 'Tidak Diketahui';
            $counts[] = $item->count;
        }

        $colors = [
            '#36A2EB', // Biru
            '#FFCE56', // Kuning
            '#4CAF50', // Hijau
            '#F44336', // Merah
            '#9966FF', // Ungu
        ];

        $datasets = [];
        foreach ($labels as $index => $label) {
            $datasetData = array_fill(0, count($labels), 0);
            $datasetData[$index] = $counts[$index];
            
            $color = $colors[$index % count($colors)];
            
            $datasets[] = [
                'label' => $label,
                'data' => $datasetData,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'borderWidth' => 1,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => [
                    'stacked' => true,
                ],
                'y' => [
                    'stacked' => true,
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
