<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Loan;
use App\Models\Pengembalian;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;

class PeminjamanPengembalianBulananChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Peminjaman dan Pengembalian per Bulan';

    protected function getData(): array
    {
        // Data Peminjaman per bulan
        $loanData = Loan::query()
            ->selectRaw('EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy(DB::raw('EXTRACT(MONTH FROM created_at)'))
            ->orderBy('month')
            ->get();

        $monthlyLoanData = array_fill(1, 12, 0);
        foreach ($loanData as $item) {
            $monthlyLoanData[(int)$item->month] = $item->count;
        }

        // Data Pengembalian per bulan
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
                    'label' => 'Jumlah Peminjaman',
                    'data' => array_values($monthlyLoanData),
                    'backgroundColor' => 'rgba(255, 87, 34, 0.8)',
                    'borderColor' => '#FF5722',
                    'borderWidth' => 1,
                ],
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
                        'text' => 'Jumlah Transaksi',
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
