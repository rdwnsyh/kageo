<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Widgets\ChartWidget;
use App\Models\Peminjaman;  // Pastikan Anda memiliki model Peminjaman yang sesuai
use App\Models\Pengembalian;  // Pastikan Anda memiliki model Pengembalian yang sesuai

class LoanReturnChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Peminjaman dan Pengembalian';

    protected function getData(): array
    {
        // Ambil data jumlah peminjaman dan pengembalian
        $loanCount = Loan::count();  // Menghitung jumlah peminjaman
        $returnCount = Pengembalian::count();  // Menghitung jumlah pengembalian

        return [
            'datasets' => [
                [
                    'data' => [$loanCount, $returnCount],  // Data jumlah peminjaman dan pengembalian
                    'backgroundColor' => ['#FF9800', '#2b961f'],  // Warna untuk peminjaman dan pengembalian
                    'hoverBackgroundColor' => ['#ff8c00', '#2b961f'],  // Warna saat hover
                ],
            ],
            'labels' => ['Peminjaman', 'Pengembalian'],  // Label untuk chart
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';  // Tipe chart adalah doughnut
    }
}
