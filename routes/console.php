<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal backup otomatis database harian pukul 02:00 WIB & full backup mingguan hari Ahad pukul 03:00 WIB.
Schedule::command('simak:backup --type=database')->dailyAt('02:00')->timezone('Asia/Jakarta');
Schedule::command('simak:backup --type=full')->weeklyOn(0, '03:00')->timezone('Asia/Jakarta');
