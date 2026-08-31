<?php

namespace App\Filament\Widgets;

use App\Models\Storage;
use Filament\Widgets\ChartWidget;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;

class KoleksiPerStorageChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Jumlah Koleksi per Storage';

    protected function getData(): array
    {
        $storages = Storage::withCount('dataKoleksi')->get();
        $labels = $storages->pluck('nama')->toArray();
        $counts = $storages->pluck('data_koleksi_count')->toArray();

        $palette = [
            '#36A2EB', '#FF6384', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
            '#4CAF50', '#E91E63', '#9C27B0', '#00BCD4', '#8BC34A', '#FFEB3B',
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
                        'text' => 'Nama Storage',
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

