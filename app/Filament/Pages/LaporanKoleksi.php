<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\InteractsWithLaporanFilters;
use App\Filament\Widgets\Laporan\LaporanPerKelompokChart;
use App\Filament\Widgets\Laporan\LaporanPerPetugasChart;
use App\Filament\Widgets\Laporan\LaporanRingkasanStats;
use App\Filament\Widgets\Laporan\LaporanStatusRegistrasiStats;
use App\Filament\Widgets\Laporan\LaporanTrenInputChart;
use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\User;
use App\Models\WorkflowHistory;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Widgets\Widget;

/**
 * Laporan input data koleksi untuk role Manajemen (dan admin):
 * progres per petugas dan per kelompok koleksi, dapat difilter per rentang tanggal.
 */
class LaporanKoleksi extends Page
{
    use HasFiltersForm;
    use HasPageShield;
    use InteractsWithLaporanFilters;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Laporan Input Koleksi';

    protected static ?string $title = 'Laporan Input Koleksi';

    protected static ?string $slug = 'laporan-koleksi';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.laporan-koleksi';

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make('Filter Laporan')
                ->description('Pilih rentang tanggal input data, kelompok koleksi, dan petugas.')
                ->icon('heroicon-o-funnel')
                ->schema([
                    DatePicker::make('startDate')
                        ->label('Tanggal Mulai')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->closeOnDateSelection()
                        ->default(now()->startOfMonth())
                        ->maxDate(fn (Get $get) => $get('endDate') ?: now()),

                    DatePicker::make('endDate')
                        ->label('Tanggal Akhir')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->closeOnDateSelection()
                        ->default(now())
                        ->minDate(fn (Get $get) => $get('startDate'))
                        ->maxDate(now()),

                    Select::make('kelompokKoleksiId')
                        ->label('Kelompok Koleksi')
                        ->placeholder('Semua kelompok')
                        ->searchable()
                        ->options(fn () => KelompokKoleksi::query()->orderBy('name')->pluck('name', 'uuid')),

                    Select::make('userId')
                        ->label('Petugas')
                        ->placeholder('Semua petugas')
                        ->searchable()
                        ->options(fn () => User::query()
                            ->where(fn ($query) => $query
                                ->whereIn('id', DataKoleksi::query()->select('created_by')->whereNotNull('created_by'))
                                ->orWhereIn('id', WorkflowHistory::query()->select('user_id')->whereNotNull('user_id')))
                            ->orderBy('name')
                            ->pluck('name', 'uuid')),
                ])
                ->columns([
                    'sm' => 2,
                    'xl' => 4,
                ]),
        ]);
    }

    /**
     * Aksi pintas untuk rentang tanggal yang sering dipakai.
     */
    public function terapkanPeriode(string $periode): void
    {
        [$start, $end] = match ($periode) {
            'hari_ini' => [now()->startOfDay(), now()],
            'minggu_ini' => [now()->startOfWeek(), now()],
            'bulan_ini' => [now()->startOfMonth(), now()],
            'bulan_lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'tahun_ini' => [now()->startOfYear(), now()],
            default => [now()->startOfMonth(), now()],
        };

        $this->filters = array_merge($this->filters ?? [], [
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
        ]);

        $this->getFiltersForm()->fill($this->filters);
        $this->updatedFilters();
    }

    /**
     * @return array<string, array{label: string, color: string, statuses: array<string>}>
     */
    public function getStages(): array
    {
        return static::laporanStages();
    }

    public function getPeriodeLabel(): string
    {
        return $this->laporanPeriodeLabel();
    }

    /**
     * Rincian progres per petugas: data yang dia input (dipecah per tahapan),
     * jumlah aksi workflow yang dia lakukan, dan waktu aktivitas terakhir.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRingkasanPetugas(): array
    {
        $stageOfStatus = static::laporanStageOfStatus();
        $stageKeys = array_keys(static::laporanStages());
        $kosong = array_fill_keys($stageKeys, 0);

        $baris = [];

        $inputRows = $this->laporanKoleksiQuery()
            ->reorder()
            ->whereNotNull('created_by')
            ->selectRaw('created_by, workflow_status, COUNT(*) as jumlah, MAX(created_at) as terakhir')
            ->groupBy('created_by', 'workflow_status')
            ->get();

        foreach ($inputRows as $row) {
            $id = (int) $row->created_by;
            $stage = $stageOfStatus[$row->workflow_status] ?? 'draft';

            $baris[$id] ??= [
                'user_id' => $id,
                'stages' => $kosong,
                'total' => 0,
                'aksi' => 0,
                'terakhir' => null,
            ];

            $baris[$id]['stages'][$stage] += (int) $row->jumlah;
            $baris[$id]['total'] += (int) $row->jumlah;
            $baris[$id]['terakhir'] = $this->waktuTerbaru($baris[$id]['terakhir'], $row->terakhir);
        }

        $aksiRows = $this->laporanWorkflowQuery()
            ->reorder()
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as jumlah, MAX(created_at) as terakhir')
            ->groupBy('user_id')
            ->get();

        foreach ($aksiRows as $row) {
            $id = (int) $row->user_id;

            $baris[$id] ??= [
                'user_id' => $id,
                'stages' => $kosong,
                'total' => 0,
                'aksi' => 0,
                'terakhir' => null,
            ];

            $baris[$id]['aksi'] += (int) $row->jumlah;
            $baris[$id]['terakhir'] = $this->waktuTerbaru($baris[$id]['terakhir'], $row->terakhir);
        }

        if ($baris === []) {
            return [];
        }

        $users = User::query()
            ->with('roles')
            ->whereIn('id', array_keys($baris))
            ->get()
            ->keyBy('id');

        return collect($baris)
            ->map(function (array $row) use ($users) {
                $user = $users[$row['user_id']] ?? null;

                return [
                    ...$row,
                    'nama' => $user?->name ?? 'Pengguna #'.$row['user_id'],
                    'peran' => $user
                        ? (implode(', ', $user->roles->pluck('name')->all()) ?: '—')
                        : '—',
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['total'], $row['aksi']])
            ->values()
            ->all();
    }

    /**
     * Rincian progres per kelompok koleksi pada rentang tanggal terpilih.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRingkasanKelompok(): array
    {
        $stageOfStatus = static::laporanStageOfStatus();
        $kosong = array_fill_keys(array_keys(static::laporanStages()), 0);

        $rows = $this->laporanKoleksiQuery()
            ->reorder()
            ->selectRaw('kelompok_koleksi_id, workflow_status, COUNT(*) as jumlah')
            ->groupBy('kelompok_koleksi_id', 'workflow_status')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $baris = [];

        foreach ($rows as $row) {
            $id = (int) ($row->kelompok_koleksi_id ?? 0);
            $stage = $stageOfStatus[$row->workflow_status] ?? 'draft';

            $baris[$id] ??= ['kelompok_id' => $id, 'stages' => $kosong, 'total' => 0];

            $baris[$id]['stages'][$stage] += (int) $row->jumlah;
            $baris[$id]['total'] += (int) $row->jumlah;
        }

        $names = KelompokKoleksi::query()
            ->whereIn('id', array_filter(array_keys($baris)))
            ->pluck('name', 'id');

        return collect($baris)
            ->map(fn (array $row) => [
                ...$row,
                'nama' => $row['kelompok_id']
                    ? ($names[$row['kelompok_id']] ?? 'Kelompok #'.$row['kelompok_id'])
                    : 'Tanpa Kelompok',
                'persen_selesai' => $row['total'] > 0
                    ? round($row['stages']['selesai'] / $row['total'] * 100)
                    : 0,
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * @return array<int, class-string<Widget>>
     */
    public function getLaporanWidgets(): array
    {
        return [
            LaporanStatusRegistrasiStats::class,
            LaporanRingkasanStats::class,
            LaporanTrenInputChart::class,
            LaporanPerPetugasChart::class,
            LaporanPerKelompokChart::class,
        ];
    }

    private function waktuTerbaru(?Carbon $current, mixed $candidate): ?Carbon
    {
        if (blank($candidate)) {
            return $current;
        }

        $candidate = $candidate instanceof Carbon ? $candidate : Carbon::parse($candidate);

        return ($current === null || $candidate->gt($current)) ? $candidate : $current;
    }
}
