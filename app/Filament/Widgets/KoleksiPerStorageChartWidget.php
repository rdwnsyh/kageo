<?php

namespace App\Filament\Widgets;

use App\Models\Storage;
use Filament\Widgets\ChartWidget;

class KoleksiPerStorageChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Jumlah Koleksi per Storage';

    protected function getData(): array
    {
        $storages = Storage::withCount('dataKoleksi')->get();
        $labels = $storages->pluck('nama')->toArray();
        
        $colors = [
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 99, 132, 0.7)',
            'rgba(255, 206, 86, 0.7)',
            'rgba(75, 192, 192, 0.7)',
            'rgba(153, 102, 255, 0.7)',
            'rgba(255, 159, 64, 0.7)',
        ];

        $datasets = [];
        foreach ($storages as $index => $storage) {
            $data = array_fill(0, count($storages), 0);
            $data[$index] = $storage->data_koleksi_count;
            
            $color = $colors[$index % count($colors)];
            
            $datasets[] = [
                'label' => $storage->nama,
                'data' => $data,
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
