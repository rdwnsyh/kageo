<?php

namespace App\Filament\Resources\PenetapanNupBmnResource\Pages;

use App\Filament\Resources\PenetapanNupBmnResource;
use App\Models\DataKoleksi;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

class ListPenetapanNupBmn extends ListRecords
{
    protected static string $resource = PenetapanNupBmnResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * Dipanggil dari tombol Simpan pada edit inline kolom NUP BMN.
     * Mengembalikan true bila tersimpan agar input di baris ditutup.
     */
    public function simpanNupBmn(string $recordKey, ?string $nup): bool
    {
        $record = $this->getTableRecord($recordKey);

        if (! $record || ! PenetapanNupBmnResource::canEdit($record)) {
            Notification::make()->danger()->title('Tidak diizinkan mengubah NUP BMN')->send();

            return false;
        }

        $nup = filled($nup) ? trim($nup) : null;

        $validator = Validator::make(['nup_bmn' => $nup], ['nup_bmn' => ['nullable', 'string', 'max:50']]);

        if ($validator->fails()) {
            Notification::make()->danger()->title('NUP BMN tidak valid')->body($validator->errors()->first('nup_bmn'))->send();

            return false;
        }

        $record->update(['nup_bmn' => $nup]);

        Notification::make()
            ->success()
            ->title('NUP BMN Berhasil Diperbarui')
            ->body("Data: {$record->nama_koleksi} | NUP BMN: ".($nup ?? '-'))
            ->send();

        return true;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'belum_ditetapkan';
    }

    public function getTabs(): array
    {
        $baseQuery = fn () => DataKoleksi::query()
            ->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)
            ->whereNotNull('no_registrasi');

        $countBelum = (clone $baseQuery())
            ->where(fn (Builder $q) => $q->whereNull('nup_bmn')->orWhere('nup_bmn', ''))
            ->count();

        $countSudah = (clone $baseQuery())
            ->whereNotNull('nup_bmn')
            ->where('nup_bmn', '!=', '')
            ->count();

        return [
            'belum_ditetapkan' => Tab::make('Belum Ditetapkan NUP')
                ->badge($countBelum > 0 ? (string) $countBelum : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('nup_bmn')->orWhere('nup_bmn', ''))),

            'sudah_ditetapkan' => Tab::make('Sudah Ditetapkan NUP')
                ->badge($countSudah > 0 ? (string) $countSudah : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('nup_bmn')->where('nup_bmn', '!=', '')),

            'semua' => Tab::make('Semua'),
        ];
    }
}
