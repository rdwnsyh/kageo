<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Loan;
use Filament\Widgets\ChartWidget;
use App\Models\Peminjaman; // Pastikan model Peminjaman digunakan

class PeminjamanChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Peminjaman';

    protected function getData(): array
    {
        // Ambil data peminjaman berdasarkan bulan dalam setahun terakhir
        $data = Loan::query()
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year) // Filter tahun berjalan
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Inisialisasi data bulanan dengan nilai default (0)
        $monthlyData = array_fill(1, 12, 0); // Array untuk 12 bulan (Jan - Des)

        // Masukkan data hasil query ke array bulanan
        foreach ($data as $item) {
            $monthlyData[$item->month] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Peminjaman',
                    'data' => array_values($monthlyData), // Data dari Januari ke Desember
                    'borderColor' => '#FF5722', // Warna garis
                    'backgroundColor' => 'rgba(255, 87, 34, 0.2)', // Warna bayangan
                    'tension' => 0.4, // Untuk membuat garis lebih melengkung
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
