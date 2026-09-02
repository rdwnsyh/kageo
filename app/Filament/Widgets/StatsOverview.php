<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    use HasWidgetShield;

    protected ?string $heading = 'Statistik Ringkasan';

    public function getHeading(): ?string
    {
        return 'Statistik Ringkasan';
    }

    public static function getLabel(): string
    {
        return 'Statistik Ringkasan';
    }

    public function getDescription(): ?string
    {
        $user = auth()->user();
        if ($user && $user->collectionScopes()->exists()) {
            $scopes = $user->collectionScopes()->with(['kelompokKoleksi', 'jenisKoleksi.kelompokKoleksi'])->get();
            $names = collect();
            foreach ($scopes as $scope) {
                if ($scope->kelompokKoleksi) {
                    $names->push($scope->kelompokKoleksi->name);
                } elseif ($scope->jenisKoleksi) {
                    $kName = $scope->jenisKoleksi->kelompokKoleksi?->name;
                    $jName = $scope->jenisKoleksi->nama_jenis_koleksi;
                    $names->push($kName ? "{$kName} ({$jName})" : $jName);
                }
            }
            $names = $names->unique()->filter()->values();
            if ($names->isNotEmpty()) {
                return 'Menampilkan data untuk scope kelompok: ' . $names->implode(', ');
            }
        }

        return 'Menampilkan data untuk seluruh kelompok koleksi';
    }

    protected function getStats(): array
    {
        $startDate = ! is_null($this->filters['startDate'] ?? null) ?
            Carbon::parse($this->filters['startDate']) :
            null;

        $endDate = ! is_null($this->filters['endDate'] ?? null) ?
            Carbon::parse($this->filters['endDate']) :
            now();
        $stats = [];

        $user = auth()->user();

        // Hitung total koleksi
        $totalKoleksiQuery = DataKoleksi::query();
        if ($user) {
            $user->applyRoleScopeToDataKoleksiQuery($totalKoleksiQuery);
        }
        $totalKoleksi = $totalKoleksiQuery->count();

        // Cari nama scope untuk keterangan
        $scopeNames = collect();
        if ($user && $user->collectionScopes()->exists()) {
            $scopes = $user->collectionScopes()->with(['kelompokKoleksi', 'jenisKoleksi.kelompokKoleksi'])->get();
            foreach ($scopes as $scope) {
                if ($scope->kelompokKoleksi) {
                    $scopeNames->push($scope->kelompokKoleksi->name);
                } elseif ($scope->jenisKoleksi) {
                    $kName = $scope->jenisKoleksi->kelompokKoleksi?->name;
                    $jName = $scope->jenisKoleksi->nama_jenis_koleksi;
                    $scopeNames->push($kName ? "{$kName} ({$jName})" : $jName);
                }
            }
        }
        $scopeNames = $scopeNames->unique()->filter()->values();

        $totalStat = Stat::make('Total Koleksi', $totalKoleksi);
        if ($scopeNames->isNotEmpty()) {
            $totalStat->description('Scope: ' . $scopeNames->implode(', '))
                ->descriptionIcon('heroicon-m-funnel')
                ->color('info');
        } else {
            $totalStat->description('Semua Kelompok Koleksi');
        }
        $stats[] = $totalStat;

        // Ambil kelompok koleksi (filter sesuai scope jika user memiliki scope)
        $kelompokKoleksiQuery = KelompokKoleksi::query();

        if ($user && $user->collectionScopes()->exists()) {
            $scopes = $user->collectionScopes()->with('jenisKoleksi')->get();
            $allowedKelompokIds = collect();

            foreach ($scopes as $scope) {
                if ($scope->kelompok_koleksi_id) {
                    $allowedKelompokIds->push($scope->kelompok_koleksi_id);
                }
                if ($scope->jenis_koleksi_id) {
                    $kelompokId = $scope->jenisKoleksi?->kelompok_koleksi_id
                        ?? JenisKoleksi::where('id', $scope->jenis_koleksi_id)->value('kelompok_koleksi_id');
                    if ($kelompokId) {
                        $allowedKelompokIds->push($kelompokId);
                    }
                }
            }

            $allowedKelompokIds = $allowedKelompokIds->unique()->filter()->values();
            if ($allowedKelompokIds->isNotEmpty()) {
                $kelompokKoleksiQuery->whereIn('id', $allowedKelompokIds);
            }
        }

        $kelompokKoleksi = $kelompokKoleksiQuery->withCount(['dataKoleksi' => function ($q) use ($user) {
            if ($user) {
                $user->applyRoleScopeToDataKoleksiQuery($q);
            }
        }])->get();

        foreach ($kelompokKoleksi as $kelompok) {
            $stat = Stat::make($kelompok->name, $kelompok->data_koleksi_count);
            if ($user && $user->collectionScopes()->exists()) {
                $stat->description('Scope Kelompok: ' . $kelompok->name)
                    ->descriptionIcon('heroicon-m-folder')
                    ->color('success');
            }
            $stats[] = $stat;
        }

        return $stats;
    }
}
