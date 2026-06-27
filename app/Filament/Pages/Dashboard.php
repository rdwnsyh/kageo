<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Filament\Forms\Form;

class Dashboard extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user) {
            if ($user->hasAnyRole(['super_admin', 'Administrator'])) {
                return;
            }

            if ($user->hasRole('Auditor')) {
                redirect('/admin/activitylogs');
                return;
            }

            if ($user->hasAnyRole(['Admin Koleksi', 'Data Entry'])) {
                redirect('/admin/data-koleksi');
                return;
            }
        }
    }

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                /*->schema([
                        DatePicker::make('startDate')
                            ->maxDate(fn (Get $get) => $get('endDate') ?: now()),
                        DatePicker::make('endDate')
                            ->minDate(fn (Get $get) => $get('startDate') ?: now())
                            ->maxDate(now()),
                    ])
                    ->columns(2),*/
            ]);
    }

    public function getFilters(): array
    {
        return [
            'startDate' => $this->getFilter('startDate'),
            'endDate' => $this->getFilter('endDate'),
        ];
    }
}
