<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Form hanya membaca tabel wilayahs; API Wilayah ESDM cukup ditarik berkala.
Schedule::command('wilayah:sync')->weeklyOn(0, '02:00')->withoutOverlapping();
