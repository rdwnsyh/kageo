<?php

namespace App\Filament\Widgets;

use App\Models\DataKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class KoleksiPerStatusChartWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Koleksi per Status';

    protected function getData(): array
    {
        $query = DataKoleksi::query();
        if ($user = auth()->user()) {
            $user->applyRoleScopeToDataKoleksiQuery($query);
        }

        $data = $query
            ->select('status_koleksi', DB::raw('COUNT(*) as count'))
            ->groupBy('status_koleksi')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            $labels[] = $item->status_koleksi ?: 'Tidak Diketahui';
            $counts[] = $item->count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Koleksi',
                    'data' => $counts,
                    'backgroundColor' => [
                        '#4CAF50', // Disimpan (Hijau)
                        '#FFC107', // Dipinjam (Kuning)
                        '#2196F3', // Dikonservasi (Biru)
                        '#F44336', // Dihapus (Merah)
                        '#9E9E9E', // Lainnya
                    ],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
