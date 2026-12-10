<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat check-in (FR-22): dicocokkan dengan reminder_time tiap menit, zona Asia/Jakarta.
Schedule::command('tandarasa:send-reminders')->everyMinute()->withoutOverlapping();

// Backup database harian (NFR09), di jam sepi.
Schedule::command('tandarasa:backup-database')->dailyAt('02:00')->timezone('Asia/Jakarta')->withoutOverlapping();

// Worker antrean untuk shared hosting tanpa supervisor (docs/deployment.md). Didaftarkan paling akhir
// supaya pengingat yang baru diantrekan di atas langsung dikirim pada menit yang sama.
if (config('deployment.queue_via_scheduler')) {
    Schedule::command('queue:work database --stop-when-empty --max-time=50 --tries=3')
        ->everyMinute()
        ->withoutOverlapping();
}
