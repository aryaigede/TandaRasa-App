<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat check-in (FR-22): dicocokkan dengan reminder_time tiap menit, zona Asia/Jakarta.
Schedule::command('tandarasa:send-reminders')->everyMinute()->withoutOverlapping();
