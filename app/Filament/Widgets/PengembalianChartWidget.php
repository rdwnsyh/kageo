<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Pengembalian; // Pastikan model Pengembalian digunakan
use Carbon\Carbon;

class PengembalianChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Pengembalian';

    protected function getData(): array
    {
        // Ambil data pengembalian berdasarkan bulan dalam setahun terakhir
        $data = Pengembalian::query()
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
                    'label' => 'Jumlah Pengembalian',
                    'data' => array_values($monthlyData), // Data dari Januari ke Desember
                    
                    'borderColor' => '#4CAF50', // Warna garis
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)', // Warna bayangan
                    'tension' => 0.4, // Membuat garis lebih melengkung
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
