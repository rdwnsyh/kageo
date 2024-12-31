<?php
 
namespace App\Filament\Widgets;
 
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
 
class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Koleksi', '192.1k'),
            Stat::make('Sumber Daya Geologi', '21%'),
            Stat::make('Batuan & Mineral', '3:12'),
            Stat::make('Fosil', '3:12'),
        ];
    }
}   