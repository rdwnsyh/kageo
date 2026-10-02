<?php

use App\Models\Export;
use App\Models\Import;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Form hanya membaca tabel wilayahs; API Wilayah ESDM cukup ditarik berkala.
Schedule::command('wilayah:sync')->weeklyOn(0, '02:00')->withoutOverlapping();

// Bersihkan riwayat dan berkas file ekspor & impor yang berusia > 7 hari
Schedule::command('model:prune', [
    '--model' => [
        Export::class,
        Import::class,
    ],
])->dailyAt('03:00');

// Bersihkan file unggahan sementara Livewire yang tertinggal > 24 jam
Schedule::call(function () {
    $disk = Storage::disk('local');
    foreach ($disk->allFiles('livewire-tmp') as $file) {
        if ($disk->lastModified($file) < now()->subHours(24)->getTimestamp()) {
            $disk->delete($file);
        }
    }
})->dailyAt('03:30');
