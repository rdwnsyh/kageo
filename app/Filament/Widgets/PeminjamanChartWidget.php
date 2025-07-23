<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Loan;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class PeminjamanChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Peminjaman';

    protected function getData(): array
    {
        // Menggunakan syntax PostgreSQL yang benar
        $data = Loan::query()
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
                    'label' => 'Jumlah Peminjaman',
                    'data' => array_values($monthlyData),
                    'borderColor' => '#FF5722',
                    'backgroundColor' => 'rgba(255, 87, 34, 0.2)',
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
