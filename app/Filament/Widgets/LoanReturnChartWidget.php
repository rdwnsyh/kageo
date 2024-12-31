<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Loan;
use App\Models\Pengembalian;
use Filament\Widgets\ChartWidget;

class LoanReturnChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Peminjaman dan Pengembalian';
    protected static string $color = 'info';

    protected function getData(): array
    {
        // Ambil tahun ini
        $currentYear = Carbon::now()->year;

        // Inisialisasi data per bulan
        $loanData = array_fill(0, 12, 0); // Data peminjaman
        $returnData = array_fill(0, 12, 0); // Data pengembalian

        // Ambil data peminjaman
        $loans = Loan::whereYear('loan_date', $currentYear)->get();
        foreach ($loans as $loan) {
            $month = Carbon::parse($loan->loan_date)->month - 1; // Bulan dalam indeks array (0-11)
            $loanData[$month]++;
        }

        // Ambil data pengembalian
        $returns = Pengembalian::whereYear('return_date', $currentYear)->get();
        foreach ($returns as $return) {
            $month = Carbon::parse($return->return_date)->month - 1;
            $returnData[$month]++;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Peminjaman',
                    'backgroundColor' => '#f97316', // Warna oranye
                    'data' => $loanData,
                ],
                [
                    'label' => 'Pengembalian',
                    'backgroundColor' => '#10b981', // Warna hijau
                    'data' => $returnData,
                ],
            ],
            'labels' => [
                'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar'; // Menggunakan chart tipe bar
    }
}
