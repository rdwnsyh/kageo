<?php

namespace App\Filament\Widgets\Laporan;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use App\Models\KelompokKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Progres data koleksi per kelompok koleksi, dipecah per tahapan workflow.
 */
class LaporanPerKelompokChart extends ChartWidget
{
    use HasWidgetShield;
    use InteractsWithLaporanFilters;
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Progres per Kelompok Koleksi';

    protected static ?string $pollingInterval = null;

    /**
     * Dirender langsung bersama halaman — query laporan ringan, sehingga tidak
     * perlu skeleton lazy-load yang baru mengisi angka saat elemen ter-scroll.
     */
    protected static bool $isLazy = false;


    protected static ?string $maxHeight = '360px';

    public function getDescription(): ?string
    {
        return 'Jumlah data per tahapan workflow — periode '.$this->laporanPeriodeLabel();
    }

    protected function getData(): array
    {
        $rows = $this->laporanKoleksiQuery()
            ->reorder()
            ->selectRaw('kelompok_koleksi_id, workflow_status, COUNT(*) as jumlah')
            ->groupBy('kelompok_koleksi_id', 'workflow_status')
            ->get();

        if ($rows->isEmpty()) {
            return ['datasets' => [], 'labels' => []];
        }

        $stageOfStatus = static::laporanStageOfStatus();

        // [kelompok_id => [stage => jumlah]]
        $perKelompok = [];

        foreach ($rows as $row) {
            $stage = $stageOfStatus[$row->workflow_status] ?? 'draft';
            $key = $row->kelompok_koleksi_id ?? 0;

            $perKelompok[$key][$stage] = ($perKelompok[$key][$stage] ?? 0) + (int) $row->jumlah;
        }

        $totals = collect($perKelompok)
            ->map(fn (array $stages) => array_sum($stages))
            ->sortDesc();

        $names = KelompokKoleksi::query()
            ->whereIn('id', $totals->keys()->filter())
            ->pluck('name', 'id');

        $labels = $totals->keys()
            ->map(fn ($id) => $id ? ($names[$id] ?? 'Kelompok #'.$id) : 'Tanpa Kelompok')
            ->all();

        $datasets = [];

        foreach (static::laporanStages() as $key => $stage) {
            $datasets[] = [
                'label' => $stage['label'],
                'data' => $totals->keys()->map(fn ($id) => $perKelompok[$id][$key] ?? 0)->all(),
                'backgroundColor' => $stage['color'],
                'borderRadius' => 3,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
            'scales' => [
                'x' => ['stacked' => true],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
