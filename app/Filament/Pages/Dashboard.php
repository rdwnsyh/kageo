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
    public function mount(): void
    {
        $user = auth()->user();

        if ($user) {
            if ($user->can('page_Dashboard')) {
                return;
            }

            if ($user->isManajemen()) {
                redirect(LaporanKoleksi::getUrl());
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
}
