<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Pengembalian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PengembalianChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Pengembalian';

    protected function getData(): array
    {
        // Menggunakan syntax PostgreSQL yang benar
        $data = Pengembalian::query()
            ->selectRaw('EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy(DB::raw('EXTRACT(MONTH FROM created_at)'))
            ->orderBy('month')
            ->get();

        // Inisialisasi data bulanan dengan nilai default (0)
        $monthlyData = array_fill(1, 12, 0);

        foreach ($data as $item) {
            $monthlyData[(int)$item->month] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Pengembalian',
                    'data' => array_values($monthlyData),
                    'borderColor' => '#4CAF50',
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                    'tension' => 0.4,
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ];
    }

    protected function getType(): string
    {
        return 'line'; // Jenis chart
    }
}
