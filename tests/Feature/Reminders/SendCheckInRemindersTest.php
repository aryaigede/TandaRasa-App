<?php

use App\Models\Entry;
use App\Models\User;
use App\Notifications\CheckInReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/*
 * Pengingat check-in lewat email (FR-22, PB11): dikirim sesuai reminder_time (Asia/Jakarta) dan
 * tidak dikirim bila pengguna sudah check-in hari itu.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(20, 0));
});

function reminderUser(bool $enabled = true, ?string $time = '20:00:00'): User
{
    $user = User::factory()->create(['name' => 'Sari Mahasiswa']);
    $user->forceFill(['reminder_enabled' => $enabled, 'reminder_time' => $time])->save();

    return $user;
}

test('pengingat dikirim ke pengguna yang jamnya cocok dan belum check-in hari ini', function () {
    Notification::fake();
    $user = reminderUser();

    $this->artisan('tandarasa:send-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $user,
        CheckInReminder::class,
        fn (CheckInReminder $notification) => $notification->userId === $user->id && $notification->date === '2026-12-06',
    );
    Notification::assertCount(1);
});

test('pengingat tidak dikirim bila sudah check-in hari ini', function () {
    Notification::fake();
    $user = reminderUser();
    Entry::factory()->for($user)->today()->create();

    $this->artisan('tandarasa:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

test('entri kemarin tidak dihitung sebagai check-in hari ini', function () {
    Notification::fake();
    $user = reminderUser();
    Entry::factory()->for($user)->create(['entry_date' => '2026-12-05']);

    $this->artisan('tandarasa:send-reminders')->assertSuccessful();

    Notification::assertSentTo($user, CheckInReminder::class);
});

test('pengingat tidak dikirim bila dimatikan atau jamnya berbeda', function (bool $enabled, ?string $time) {
    Notification::fake();
    reminderUser($enabled, $time);

    $this->artisan('tandarasa:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
})->with([
    'dimatikan' => [false, '20:00:00'],
    'jam lain' => [true, '19:59:00'],
    'semenit kemudian' => [true, '20:01:00'],
    'tanpa jam' => [true, null],
]);

test('jam pengingat dibaca dalam zona Asia/Jakarta', function () {
    Notification::fake();
    // 20.00 WIB sama dengan 13.00 UTC: hanya pengguna dengan jam 20.00 yang menerima.
    $jakarta = reminderUser(time: '20:00:00');
    $utc = reminderUser(time: '13:00:00');

    $this->artisan('tandarasa:send-reminders')->assertSuccessful();

    Notification::assertSentTo($jakarta, CheckInReminder::class);
    Notification::assertNotSentTo($utc, CheckInReminder::class);
});

test('hanya pengguna yang memenuhi syarat yang menerima pengingat', function () {
    Notification::fake();
    $first = reminderUser();
    $second = reminderUser();
    $checkedIn = reminderUser();
    Entry::factory()->for($checkedIn)->today()->create();
    reminderUser(enabled: false);

    $this->artisan('tandarasa:send-reminders')
        ->expectsOutput('Pengingat check-in dikirim ke 2 pengguna.')
        ->assertSuccessful();

    Notification::assertSentTo([$first, $second], CheckInReminder::class);
    Notification::assertNotSentTo($checkedIn, CheckInReminder::class);
    Notification::assertCount(2);
});

test('pengingat dikirim lewat antrean dan email', function () {
    $user = reminderUser();
    $notification = new CheckInReminder($user->id, '2026-12-06');

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->via($user))->toBe(['mail']);
});

test('pengingat batal bila pengguna keburu check-in atau mematikan pengingat sebelum email terkirim', function () {
    $user = reminderUser();
    $notification = new CheckInReminder($user->id, '2026-12-06');

    expect($notification->shouldSend($user, 'mail'))->toBeTrue();

    Entry::factory()->for($user)->today()->create();
    expect($notification->shouldSend($user, 'mail'))->toBeFalse();

    $other = reminderUser();
    $other->forceFill(['reminder_enabled' => false])->save();
    expect($notification->shouldSend($other, 'mail'))->toBeFalse();
});

test('email pengingat berbahasa Indonesia, suportif, dan tanpa isi jurnal', function () {
    $user = reminderUser();
    Entry::factory()->for($user)->withJournal('Rahasia: aku capek sekali minggu ini.')->create(['entry_date' => '2026-12-05']);

    $user->notify(new CheckInReminder($user->id, '2026-12-06'));

    /** @var ArrayTransport $transport */
    $transport = Mail::mailer('array')->getSymfonyTransport();
    $messages = $transport->messages();

    expect($messages)->toHaveCount(1);

    $email = $messages->first()->getOriginalMessage();
    $html = $email->getHtmlBody();
    $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES);

    expect($email->getSubject())->toBe('Pengingat check-in TandaRasa')
        ->and($email->getTo()[0]->getAddress())->toBe($user->email)
        ->and($text)->toContain('Halo, Sari Mahasiswa!')
        ->and($text)->toContain('Sudah sempat check-in hari ini?')
        ->and($text)->toContain('Check-in sekarang')
        ->and($text)->toContain('Kalau tombol')
        ->and($text)->toContain('Hak cipta dilindungi.')
        ->and($text)->not->toContain("If you're having trouble")
        ->and($text)->not->toContain('All rights reserved')
        ->and($text)->not->toContain('Rahasia')
        ->and($text)->not->toMatch('/\b(diagnosis|depresi|gangguan|penyakit|klinis|obat|dosis)\b/iu');
});

test('kegagalan kirim email pengingat dicatat di log tanpa alamat email', function () {
    $user = reminderUser();

    // Transport yang selalu gagal, dengan pesan error memuat alamat penerima seperti penolakan SMTP asli.
    Mail::extend('gagal', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            $recipient = $message->getEnvelope()->getRecipients()[0]->getAddress();

            throw new TransportException("550 Mailbox {$recipient} tidak tersedia.");
        }

        public function __toString(): string
        {
            return 'gagal';
        }
    });
    config(['mail.mailers.gagal' => ['transport' => 'gagal'], 'mail.default' => 'gagal']);
    Log::spy();

    // Antrean sync menjalankan alur gagal yang sama dengan worker: job ditandai gagal, lalu failed() dipanggil.
    expect(fn () => $user->notify(new CheckInReminder($user->id, '2026-12-06')))->toThrow(TransportException::class);

    Log::shouldHaveReceived('warning')->once()->with('Pengingat check-in gagal dikirim.', [
        'user_id' => $user->id,
        'date' => '2026-12-06',
        'error' => TransportException::class,
    ]);
});

test('pengingat yang masih antre untuk akun yang sudah dihapus dibuang tanpa dicatat gagal', function () {
    // Penerima notifikasi diantrekan sebagai koleksi, jadi akun yang sudah dihapus cukup tersaring.
    // Jangan simpan model User di properti CheckInReminder: job seperti itu gagal ke failed_jobs.
    config(['queue.default' => 'database']);
    $user = reminderUser();

    $user->notify(new CheckInReminder($user->id, '2026-12-06'));
    expect(DB::table('jobs')->count())->toBe(1);

    $user->delete();
    $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();

    /** @var ArrayTransport $transport */
    $transport = Mail::mailer('array')->getSymfonyTransport();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and($transport->messages())->toHaveCount(0);
});

test('perintah pengingat dijadwalkan tiap menit tanpa tumpang tindih', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'tandarasa:send-reminders'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('* * * * *')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});
