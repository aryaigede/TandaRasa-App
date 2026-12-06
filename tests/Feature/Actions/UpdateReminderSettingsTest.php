<?php

use App\Actions\UpdateReminderSettings;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/*
 * Preferensi pengingat check-in (FR-05, FR-22, PB11). Kontrak: docs/api-mapping.md bagian 3.10.
 */

/**
 * @return array<string, list<string>>
 */
function reminderErrors(Closure $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

test('mengaktifkan pengingat menyimpan status dan jamnya', function () {
    $user = User::factory()->create();

    app(UpdateReminderSettings::class)->handle($user, true, '20:30');

    $user->refresh();
    expect($user->reminder_enabled)->toBeTrue()
        ->and($user->reminder_time)->toBe('20:30:00');
});

test('mematikan pengingat tetap menyimpan jam yang dikirim', function () {
    $user = User::factory()->create();
    app(UpdateReminderSettings::class)->handle($user, true, '07:00');

    app(UpdateReminderSettings::class)->handle($user, false, '07:00');

    $user->refresh();
    expect($user->reminder_enabled)->toBeFalse()
        ->and($user->reminder_time)->toBe('07:00:00');
});

test('mematikan pengingat tanpa jam diperbolehkan', function () {
    $user = User::factory()->create();

    app(UpdateReminderSettings::class)->handle($user, false, null);

    $user->refresh();
    expect($user->reminder_enabled)->toBeFalse()
        ->and($user->reminder_time)->toBeNull();
});

test('mengaktifkan pengingat tanpa jam ditolak', function (?string $time) {
    $user = User::factory()->create();

    $errors = reminderErrors(fn () => app(UpdateReminderSettings::class)->handle($user, true, $time));

    expect($errors)->toBe(['reminder_time' => ['Pilih jam pengingat dulu, ya.']])
        ->and($user->refresh()->reminder_enabled)->toBeFalse();
})->with([
    'null' => [null],
    'kosong' => [''],
]);

test('jam pengingat harus berformat JJ:MM', function (string $time) {
    $user = User::factory()->create();

    $errors = reminderErrors(fn () => app(UpdateReminderSettings::class)->handle($user, true, $time));

    expect($errors)->toBe(['reminder_time' => ['Format jam pengingat harus JJ:MM, misalnya 20:00.']])
        ->and($user->refresh()->reminder_time)->toBeNull();
})->with(['8:00', '24:00', '08:60', '08:00:00', 'jam delapan', '20.00']);

test('pengaturan hanya mengubah akun yang login', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    app(UpdateReminderSettings::class)->handle($user, true, '21:00');

    $other->refresh();
    expect($other->reminder_enabled)->toBeFalse()
        ->and($other->reminder_time)->toBeNull();
});
