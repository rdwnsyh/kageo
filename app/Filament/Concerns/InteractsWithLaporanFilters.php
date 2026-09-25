<?php

namespace App\Filament\Concerns;

use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\User;
use App\Models\WorkflowHistory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Logika filter bersama halaman Laporan Input Koleksi dan widget-widgetnya.
 *
 * Komponen pemakai wajib punya properti `$filters` (halaman: HasFiltersForm,
 * widget: InteractsWithPageFilters) dengan kunci:
 * startDate, endDate, kelompokKoleksiId, userId.
 */
trait InteractsWithLaporanFilters
{
    /**
     * Tahapan workflow yang ditampilkan di laporan. Status pengembalian
     * dihitung pada tahap tempat datanya berada sekarang.
     *
     * @return array<string, array{label: string, color: string, statuses: array<string>}>
     */
    public static function laporanStages(): array
    {
        return [
            'draft' => [
                'label' => 'Draft',
                'color' => '#94A3B8',
                'statuses' => [DataKoleksi::WORKFLOW_DRAFT],
            ],
            'kurator' => [
                'label' => 'Kurator',
                'color' => '#F59E0B',
                'statuses' => [DataKoleksi::WORKFLOW_KURATOR, DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR],
            ],
            'verifikator' => [
                'label' => 'Verifikator',
                'color' => '#3B82F6',
                'statuses' => [DataKoleksi::WORKFLOW_VERIFIKATOR, DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR],
            ],
            'registrar' => [
                'label' => 'Registrar',
                'color' => '#8B5CF6',
                'statuses' => [DataKoleksi::WORKFLOW_REGISTRAR],
            ],
            'selesai' => [
                'label' => 'Selesai',
                'color' => '#22C55E',
                'statuses' => [DataKoleksi::WORKFLOW_SELESAI],
            ],
        ];
    }

    /**
     * Peta status workflow → kunci tahapan laporan.
     *
     * @return array<string, string>
     */
    public static function laporanStageOfStatus(): array
    {
        $map = [];

        foreach (static::laporanStages() as $key => $stage) {
            foreach ($stage['statuses'] as $status) {
                $map[$status] = $key;
            }
        }

        return $map;
    }

    protected function laporanStartDate(): Carbon
    {
        $value = $this->filters['startDate'] ?? null;

        return $value
            ? Carbon::parse($value)->startOfDay()
            : now()->startOfMonth()->startOfDay();
    }

    protected function laporanEndDate(): Carbon
    {
        $value = $this->filters['endDate'] ?? null;

        $end = $value ? Carbon::parse($value)->endOfDay() : now()->endOfDay();

        // Rentang terbalik tidak menghasilkan apa-apa — samakan dengan tanggal mulai.
        return $end->lt($this->laporanStartDate())
            ? $this->laporanStartDate()->copy()->endOfDay()
            : $end;
    }

    /**
     * Filter kelompok & petugas berisi UUID (tampil di URL), diterjemahkan ke ID
     * internal. UUID yang tidak dikenal menghasilkan 0 agar filter tetap berlaku
     * (tidak ada data), bukan diam-diam menampilkan semua data.
     */
    protected function laporanKelompokId(): ?int
    {
        $value = $this->filters['kelompokKoleksiId'] ?? null;

        return filled($value) ? (KelompokKoleksi::idForUuid($value) ?? 0) : null;
    }

    protected function laporanUserId(): ?int
    {
        $value = $this->filters['userId'] ?? null;

        return filled($value) ? (User::idForUuid($value) ?? 0) : null;
    }

    /**
     * Data koleksi yang dibuat (di-entry) dalam rentang filter.
     */
    protected function laporanKoleksiQuery(): Builder
    {
        $query = DataKoleksi::query()
            ->whereBetween('created_at', [$this->laporanStartDate(), $this->laporanEndDate()]);

        if ($user = auth()->user()) {
            $user->applyRoleScopeToDataKoleksiQuery($query);
        }

        if (($kelompokId = $this->laporanKelompokId()) !== null) {
            $query->where('kelompok_koleksi_id', $kelompokId);
        }

        if (($userId = $this->laporanUserId()) !== null) {
            $query->where('created_by', $userId);
        }

        return $query;
    }

    /**
     * Seluruh data koleksi (tanpa batas tanggal) — tetap mengikuti filter
     * kelompok koleksi & petugas. Dipakai untuk angka kumulatif seperti
     * jumlah data teregistrasi dan penetapan NUP BMN.
     */
    protected function laporanKoleksiSemuaQuery(): Builder
    {
        $query = DataKoleksi::query();

        if ($user = auth()->user()) {
            $user->applyRoleScopeToDataKoleksiQuery($query);
        }

        if (($kelompokId = $this->laporanKelompokId()) !== null) {
            $query->where('kelompok_koleksi_id', $kelompokId);
        }

        if (($userId = $this->laporanUserId()) !== null) {
            $query->where('created_by', $userId);
        }

        return $query;
    }

    /**
     * Data yang sudah punya nomor registrasi (diterbitkan Registrar).
     */
    protected function laporanTeregistrasiQuery(): Builder
    {
        return $this->laporanKoleksiSemuaQuery()
            ->whereNotNull('no_registrasi')
            ->where('no_registrasi', '!=', '');
    }

    /**
     * Data teregistrasi yang NUP BMN-nya sudah terisi.
     */
    protected function laporanSudahNupQuery(): Builder
    {
        return $this->laporanTeregistrasiQuery()
            ->whereNotNull('nup_bmn')
            ->where('nup_bmn', '!=', '');
    }

    /**
     * Data teregistrasi yang NUP BMN-nya belum terisi.
     */
    protected function laporanBelumNupQuery(): Builder
    {
        return $this->laporanTeregistrasiQuery()
            ->where(fn (Builder $q) => $q->whereNull('nup_bmn')->orWhere('nup_bmn', ''));
    }

    /**
     * Perpindahan status workflow yang terjadi dalam rentang filter.
     * Entri pembuatan data (from_status = null) tidak dihitung sebagai aksi.
     */
    protected function laporanWorkflowQuery(): Builder
    {
        $query = WorkflowHistory::query()
            ->whereNotNull('from_status')
            ->whereBetween('created_at', [$this->laporanStartDate(), $this->laporanEndDate()]);

        if (($kelompokId = $this->laporanKelompokId()) !== null) {
            $query->whereHas('data_koleksi', fn (Builder $q) => $q->where('kelompok_koleksi_id', $kelompokId));
        }

        if (($userId = $this->laporanUserId()) !== null) {
            $query->where('user_id', $userId);
        }

        return $query;
    }

    protected function laporanPeriodeLabel(): string
    {
        return $this->laporanStartDate()->translatedFormat('d M Y')
            .' — '
            .$this->laporanEndDate()->translatedFormat('d M Y');
    }
}
