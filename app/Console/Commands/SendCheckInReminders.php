<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\CheckInReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dijalankan scheduler tiap menit (routes/console.php). Mengirim pengingat ke pengguna yang
 * reminder_time-nya sama dengan menit sekarang (Asia/Jakarta) dan belum check-in hari ini (FR-22).
 */
#[Signature('tandarasa:send-reminders')]
#[Description('Kirim email pengingat check-in ke pengguna yang belum check-in hari ini')]
class SendCheckInReminders extends Command
{
    public function handle(): int
    {
        $now = now();
        $today = $now->toDateString();
        $sent = 0;

        $users = User::query()
            ->where('reminder_enabled', true)
            ->where('reminder_time', $now->format('H:i:00'))
            // whereDate, bukan where biasa: SQLite menyimpan kolom date sebagai "Y-m-d 00:00:00".
            ->whereDoesntHave('entries', fn (Builder $query) => $query->whereDate('entry_date', $today))
            ->lazyById();

        foreach ($users as $user) {
            $user->notify(new CheckInReminder($user->id, $today));
            $sent++;
        }

        // Hanya jumlah yang dicatat, tanpa email atau data pengguna.
        $this->info("Pengingat check-in dikirim ke {$sent} pengguna.");

        return self::SUCCESS;
    }
}
