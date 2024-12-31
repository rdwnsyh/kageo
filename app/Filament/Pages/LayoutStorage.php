<?php

namespace App\Filament\Pages;

use App\Models\Lantai;
use App\Models\Storage;
use Filament\Pages\Page;

class LayoutStorage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Layout Storage';
    protected static ?string $navigationGroup = 'Storage Location';
    protected static ?string $pluralModelLabel = 'Data Lantai';
    protected static ?int $navigationSort = 9;

    protected static string $view = 'filament.pages.layout-storage';
    
    public function mount()
    {
        // Ambil data storages dan lantais dari database
        // $this->storages = Storage::all(); // Pastikan Anda memiliki model Storage
        // $this->lantais = Lantai::all();   // Pastikan Anda memiliki model Lantai
    }

    public function getStoragesProperty()
    {
        return $this->storages;
    }

    public function getLantaisProperty()
    {
        return $this->lantais;
    }
}

