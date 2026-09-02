<?php

namespace App\Filament\Widgets\Laporan;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use App\Models\User;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Progres input per petugas: batang bertumpuk sesuai tahapan workflow
 * tempat data yang dia input sekarang berada.
 */
class LaporanPerPetugasChart extends ChartWidget
{
    use HasWidgetShield;
    use InteractsWithLaporanFilters;
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Progres Input per Petugas';

    protected static ?string $pollingInterval = null;

    /**
     * Dirender langsung bersama halaman — query laporan ringan, sehingga tidak
     * perlu skeleton lazy-load yang baru mengisi angka saat elemen ter-scroll.
     */
    protected static bool $isLazy = false;


    protected static ?string $maxHeight = '360px';

    /** Jumlah petugas teratas yang ditampilkan pada grafik. */
    protected const MAX_PETUGAS = 12;

    public function getDescription(): ?string
    {
        return 'Maksimal '.self::MAX_PETUGAS.' petugas dengan input terbanyak — periode '.$this->laporanPeriodeLabel();
    }

    protected function getData(): array
    {
        $rows = $this->laporanKoleksiQuery()
            ->reorder()
            ->whereNotNull('created_by')
            ->selectRaw('created_by, workflow_status, COUNT(*) as jumlah')
            ->groupBy('created_by', 'workflow_status')
            ->get();

        if ($rows->isEmpty()) {
            return ['datasets' => [], 'labels' => []];
        }

        $stageOfStatus = static::laporanStageOfStatus();

        // [user_id => [stage => jumlah]]
        $perPetugas = [];

        foreach ($rows as $row) {
            $stage = $stageOfStatus[$row->workflow_status] ?? 'draft';
            $perPetugas[$row->created_by][$stage] = ($perPetugas[$row->created_by][$stage] ?? 0) + (int) $row->jumlah;
        }

        $totals = collect($perPetugas)
            ->map(fn (array $stages) => array_sum($stages))
            ->sortDesc()
            ->take(self::MAX_PETUGAS);

        $names = User::query()
            ->whereIn('id', $totals->keys())
            ->pluck('name', 'id');

        $labels = $totals->keys()
            ->map(fn ($id) => $names[$id] ?? 'Pengguna #'.$id)
            ->all();

        $datasets = [];

        foreach (static::laporanStages() as $key => $stage) {
            $datasets[] = [
                'label' => $stage['label'],
                'data' => $totals->keys()->map(fn ($id) => $perPetugas[$id][$key] ?? 0)->all(),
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
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
                'y' => ['stacked' => true],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
