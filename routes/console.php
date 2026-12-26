<?php

use App\Models\Jadwal;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('jadwal:tandai-alpa', function () {
    $jumlah = Jadwal::tandaiAlpa();
    $this->info("{$jumlah} jadwal ditandai alpa");
})->purpose('Tandai jadwal yang lewat tanpa check-in sebagai alpa');

Schedule::command('jadwal:tandai-alpa')->everyFifteenMinutes();
