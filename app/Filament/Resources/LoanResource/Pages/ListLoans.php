<?php

namespace App\Filament\Resources\LoanResource\Pages;

use App\Enums\LoanStatusEnum;
use App\Filament\Resources\LoanResource;
use App\Models\Loan;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLoans extends ListRecords
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New')
                ->recordTitle('Peminjaman'),
        ];
    }

    public function getTabs(): array
    {
        $counts = Loan::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tabs = [
            'all' => Tab::make('Semua')
                ->badge($counts->sum() ?: null),
        ];

        foreach (LoanStatusEnum::cases() as $status) {
            $count = (int) ($counts[$status->value] ?? 0);

            $tabs[strtolower($status->value)] = Tab::make($status->value)
                ->badge($count > 0 ? (string) $count : null)
                ->badgeColor(LoanStatusEnum::color($status->value))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        }

        return $tabs;
    }
}
