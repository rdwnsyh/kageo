<?php

namespace App\Filament\Actions;

use App\Models\DataKoleksi;
use Filament\Actions\Action as PageAction;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables\Actions\Action as TableAction;

/**
 * Tombol "Timeline" untuk melihat progres alur kerja sebuah koleksi
 * (draft → kurator → verifikator → registrar → selesai).
 * Bisa dilihat semua role, tanpa mengubah data apa pun.
 */
class WorkflowTimelineAction
{
    public static function table(string $name = 'workflow_timeline'): TableAction
    {
        return static::configure(TableAction::make($name));
    }

    public static function page(string $name = 'workflow_timeline'): PageAction
    {
        return static::configure(PageAction::make($name));
    }

    /**
     * @template T of TableAction|PageAction
     *
     * @param  T  $action
     * @return T
     */
    protected static function configure(TableAction|PageAction $action): TableAction|PageAction
    {
        return $action
            ->label('Timeline')
            ->icon('heroicon-o-clock')
            ->color('gray')
            ->tooltip('Lihat timeline progres data ini')
            ->modalHeading('Timeline Progres Koleksi')
            ->modalWidth(MaxWidth::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(fn (DataKoleksi $record) => view(
                'filament.data-koleksi.workflow-timeline',
                [
                    'record'   => $record,
                    'timeline' => $record->workflowTimeline(),
                ],
            ));
    }
}
