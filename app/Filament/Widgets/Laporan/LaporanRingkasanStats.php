<?php

namespace App\Filament\Widgets\Laporan;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use App\Models\DataKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Ringkasan angka utama laporan input koleksi pada rentang tanggal terpilih.
 */
class LaporanRingkasanStats extends BaseWidget
{
    use HasWidgetShield;
    use InteractsWithLaporanFilters;
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = null;

    /**
     * Dirender langsung bersama halaman — query laporan ringan, sehingga tidak
     * perlu skeleton lazy-load yang baru mengisi angka saat elemen ter-scroll.
     */
    protected static bool $isLazy = false;


    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Ringkasan Periode Terpilih';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $perStatus = $this->laporanKoleksiQuery()
            ->selectRaw('workflow_status, COUNT(*) as jumlah')
            ->groupBy('workflow_status')
            ->pluck('jumlah', 'workflow_status');

        $countOf = fn (array $statuses) => collect($statuses)
            ->sum(fn (string $status) => (int) ($perStatus[$status] ?? 0));

        $total = (int) $perStatus->sum();

        $selesai = $countOf([DataKoleksi::WORKFLOW_SELESAI]);
        $draft = $countOf([DataKoleksi::WORKFLOW_DRAFT]);
        $proses = $countOf([
            DataKoleksi::WORKFLOW_KURATOR,
            DataKoleksi::WORKFLOW_VERIFIKATOR,
            DataKoleksi::WORKFLOW_REGISTRAR,
        ]);
        $dikembalikan = $countOf([
            DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
            DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
        ]);

        $petugasInput = (int) $this->laporanKoleksiQuery()
            ->whereNotNull('created_by')
            ->distinct()
            ->count('created_by');

        $aksiWorkflow = (int) $this->laporanWorkflowQuery()->count();

        $persen = fn (int $jumlah) => $total > 0
            ? round($jumlah / $total * 100, 1).'% dari total input'
            : 'Belum ada data pada periode ini';

        return [
            Stat::make('Total Data Diinput', number_format($total, 0, ',', '.'))
                ->description($this->laporanPeriodeLabel())
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('Selesai (Nomor Terbit)', number_format($selesai, 0, ',', '.'))
                ->description($persen($selesai))
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('Masih Diproses', number_format($proses, 0, ',', '.'))
                ->description('Antrian Kurator, Verifikator & Registrar')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),

            Stat::make('Draft', number_format($draft, 0, ',', '.'))
                ->description('Belum dikirim ke Kurator')
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color('gray'),

            Stat::make('Dikembalikan', number_format($dikembalikan, 0, ',', '.'))
                ->description('Perlu perbaikan tahap sebelumnya')
                ->descriptionIcon('heroicon-m-arrow-uturn-left')
                ->color($dikembalikan > 0 ? 'danger' : 'gray'),

            Stat::make('Petugas Menginput', number_format($petugasInput, 0, ',', '.'))
                ->description('Jumlah petugas yang menambah data')
                ->descriptionIcon('heroicon-m-users')
                ->color('warning'),

            Stat::make('Aksi Workflow', number_format($aksiWorkflow, 0, ',', '.'))
                ->description('Perpindahan status oleh seluruh petugas')
                ->descriptionIcon('heroicon-m-arrow-right-circle')
                ->color('primary'),

            Stat::make('Rata-rata Input / Hari', number_format(
                $total > 0
                    ? $total / max(1, $this->laporanStartDate()->diffInDays($this->laporanEndDate()) + 1)
                    : 0,
                1,
                ',',
                '.'
            ))
                ->description('Selama periode terpilih')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info'),
        ];
    }
}
