<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;

/*
 * Jadwal untuk hosting (NFR09, docs/deployment.md): backup harian dan worker antrean lewat cron
 * untuk shared hosting tanpa supervisor.
 */

/**
 * @return Collection<int, Event>
 */
function scheduledEvents(string $command): Collection
{
    return collect(app(Schedule::class)->events())
        ->filter(fn (Event $event) => str_contains((string) $event->command, $command))
        ->values();
}

test('backup database dijadwalkan tiap hari pukul 02.00 WIB tanpa tumpang tindih', function () {
    $events = scheduledEvents('tandarasa:backup-database');

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 2 * * *')
        ->and($events->first()->timezone)->toBe('Asia/Jakarta')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});

test('analisis yang gagal dicoba ulang tiap 15 menit tanpa tumpang tindih', function () {
    $events = scheduledEvents('tandarasa:retry-analyses');

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('*/15 * * * *')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});

test('worker antrean lewat scheduler mati secara bawaan', function () {
    expect(config('deployment.queue_via_scheduler'))->toBeFalse()
        ->and(scheduledEvents('queue:work'))->toBeEmpty();
});

test('worker antrean bisa dijalankan lewat scheduler untuk hosting tanpa supervisor', function () {
    config(['deployment.queue_via_scheduler' => true]);
    require base_path('routes/console.php');

    $events = scheduledEvents('queue:work');
    $event = $events->first();

    expect($events)->toHaveCount(1)
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and((string) $event->command)->toContain('queue:work database')
        ->toContain('--stop-when-empty')
        ->toContain('--max-time=50')
        ->toContain('--tries=3');

    // Didaftarkan paling akhir supaya email pengingat yang baru diantrekan langsung terkirim di menit yang sama.
    $commands = collect(app(Schedule::class)->events())->map(fn (Event $event) => (string) $event->command);
    $lastReminder = $commands->keys()->filter(fn (int $i) => str_contains($commands[$i], 'tandarasa:send-reminders'))->last();

    expect($commands->keys()->last())->toBe($commands->search((string) $event->command))
        ->and($commands->search((string) $event->command))->toBeGreaterThan($lastReminder);
});

test('pengaturan deployment dibaca dari env', function () {
    $_ENV['QUEUE_WORK_VIA_SCHEDULER'] = $_SERVER['QUEUE_WORK_VIA_SCHEDULER'] = 'true';
    $_ENV['BACKUP_KEEP_DAYS'] = $_SERVER['BACKUP_KEEP_DAYS'] = '30';

    try {
        $config = require config_path('deployment.php');
    } finally {
        unset($_ENV['QUEUE_WORK_VIA_SCHEDULER'], $_SERVER['QUEUE_WORK_VIA_SCHEDULER'], $_ENV['BACKUP_KEEP_DAYS'], $_SERVER['BACKUP_KEEP_DAYS']);
    }

    expect($config['queue_via_scheduler'])->toBeTrue()
        ->and($config['backup']['keep_days'])->toBe(30)
        ->and($config['backup']['path'])->toBe(storage_path('app/private/backups'));

    $defaults = require config_path('deployment.php');

    expect($defaults['queue_via_scheduler'])->toBeFalse()
        ->and($defaults['backup']['keep_days'])->toBe(14);
});
