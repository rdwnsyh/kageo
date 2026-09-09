<?php

namespace App\Filament\Widgets\Laporan;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Angka kumulatif seluruh koleksi (tanpa batas tanggal): total data,
 * yang sudah teregistrasi, serta penetapan NUP BMN-nya.
 */
class LaporanStatusRegistrasiStats extends BaseWidget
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

    protected ?string $heading = 'Status Seluruh Data Koleksi';

    protected ?string $description = 'Angka kumulatif tanpa batas tanggal (mengikuti filter kelompok koleksi & petugas).';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $total        = (int) $this->laporanKoleksiSemuaQuery()->count();
        $teregistrasi = (int) $this->laporanTeregistrasiQuery()->count();
        $sudahNup     = (int) $this->laporanSudahNupQuery()->count();
        $belumNup     = (int) $this->laporanBelumNupQuery()->count();

        $totalPeriode = (int) $this->laporanKoleksiQuery()->count();

        $angka = fn (int $nilai) => number_format($nilai, 0, ',', '.');
        $persen = fn (int $bagian, int $dari) => $dari > 0
            ? round($bagian / $dari * 100, 1) . '% dari ' . $angka($dari)
            : 'Belum ada data';

        return [
            Stat::make('Total Semua Data Koleksi', $angka($total))
                ->description($angka($totalPeriode) . ' di antaranya diinput pada periode terpilih')
                ->descriptionIcon('heroicon-m-circle-stack')
                ->color('primary'),

            Stat::make('Sudah Teregistrasi', $angka($teregistrasi))
                ->description($persen($teregistrasi, $total) . ' total data — sudah bernomor registrasi')
                ->descriptionIcon('heroicon-m-identification')
                ->color('success'),

            Stat::make('Sudah Ada NUP BMN', $angka($sudahNup))
                ->description($persen($sudahNup, $teregistrasi) . ' data teregistrasi')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Belum Ada NUP BMN', $angka($belumNup))
                ->description($belumNup > 0
                    ? $persen($belumNup, $teregistrasi) . ' — menunggu penetapan Admin BMN'
                    : 'Seluruh data teregistrasi sudah ber-NUP')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($belumNup > 0 ? 'warning' : 'gray'),
        ];
    }
}
