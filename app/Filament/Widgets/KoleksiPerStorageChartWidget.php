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

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Koleksi',
                    'data' => $storages->pluck('data_koleksi_count')->toArray(),
                    'backgroundColor' => [
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)',
                    ],
                    'borderColor' => [
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)',
                    ],
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $storages->pluck('nama')->map(fn($nama) => $nama)->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'pie'; // Bisa juga pie atau doughnut
    }
}
