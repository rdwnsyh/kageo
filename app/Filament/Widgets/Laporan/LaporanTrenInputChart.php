<?php

namespace App\Filament\Widgets\Laporan;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use Carbon\Carbon;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Tren jumlah data koleksi yang diinput sepanjang rentang tanggal.
 * Granularitas otomatis: harian untuk rentang pendek, bulanan untuk rentang panjang.
 */
class LaporanTrenInputChart extends ChartWidget
{
    use HasWidgetShield;
    use InteractsWithLaporanFilters;
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Tren Input Data Koleksi';

    protected static ?string $pollingInterval = null;

    /**
     * Dirender langsung bersama halaman — query laporan ringan, sehingga tidak
     * perlu skeleton lazy-load yang baru mengisi angka saat elemen ter-scroll.
     */
    protected static bool $isLazy = false;


    protected static ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public function getDescription(): ?string
    {
        return 'Jumlah data baru per '.($this->useMonthlyGranularity() ? 'bulan' : 'hari')
            .' — periode '.$this->laporanPeriodeLabel();
    }

    protected function useMonthlyGranularity(): bool
    {
        return $this->laporanStartDate()->diffInDays($this->laporanEndDate()) > 92;
    }

    protected function getData(): array
    {
        $monthly = $this->useMonthlyGranularity();

        // Digrup di PHP agar tidak bergantung fungsi tanggal spesifik MySQL/Postgres.
        $counts = $this->laporanKoleksiQuery()
            ->reorder()
            ->pluck('created_at')
            ->groupBy(fn ($date) => Carbon::parse($date)->format($monthly ? 'Y-m' : 'Y-m-d'))
            ->map->count();

        $labels = [];
        $values = [];

        $cursor = $this->laporanStartDate()->copy()->startOfDay();
        $end = $this->laporanEndDate()->copy();

        if ($monthly) {
            $cursor = $cursor->startOfMonth();
        }

        // Batas aman agar rentang ekstrem tidak membuat ribuan titik.
        $maxPoints = 400;

        while ($cursor->lte($end) && count($labels) < $maxPoints) {
            $key = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');

            $labels[] = $monthly
                ? $cursor->translatedFormat('M Y')
                : $cursor->translatedFormat('d M');
            $values[] = (int) ($counts[$key] ?? 0);

            $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Data Diinput',
                    'data' => $values,
                    'borderColor' => '#4F46E5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.15)',
                    'fill' => true,
                    'tension' => 0.3,
                    'pointRadius' => count($values) > 60 ? 0 : 3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
