<?php

use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Hapus akun beserta datanya (FR-05, PB14, docs/api-mapping.md bagian 3.9). Diuji lewat modal hapus
 * akun yang dipakai halaman pengaturan, bukan lewat model langsung.
 */

function deleteOwnAccount(User $user, string $password = 'password'): Testable
{
    test()->actingAs($user);

    return Livewire::test('pages::settings.delete-user-modal')
        ->set('password', $password)
        ->call('deleteUser');
}

function deviceSession(?int $userId, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Perangkat tes',
        'payload' => '',
        'last_activity' => now()->getTimestamp(),
    ]);
}

test('hapus akun ikut menghapus entri, hasil analisis, dan data persetujuan', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'consent_version' => 'v1',
        'consented_at' => now(),
        'reminder_enabled' => true,
        'reminder_time' => '20:00:00',
    ])->save();
    $entries = Entry::factory()->for($user)->withJournal('Catatan pribadi.')->count(2)->create();
    $entries->each(fn (Entry $entry) => AnalysisResult::factory()->for($entry)->done()->create());

    $other = User::factory()->create();
    $otherEntry = Entry::factory()->for($other)->withJournal('Catatan orang lain.')->create();
    AnalysisResult::factory()->for($otherEntry)->done()->create();

    deleteOwnAccount($user)->assertHasNoErrors()->assertRedirect(route('account-deleted'));

    // Persetujuan dan preferensi pengingat ada di baris users, jadi ikut hilang bersama baris itu.
    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('users', ['email' => $user->email]);
    expect(Entry::query()->whereIn('id', $entries->modelKeys())->exists())->toBeFalse()
        ->and(AnalysisResult::query()->whereIn('entry_id', $entries->modelKeys())->exists())->toBeFalse()
        ->and($otherEntry->fresh())->not->toBeNull()
        ->and($otherEntry->analysis()->exists())->toBeTrue()
        ->and($other->fresh())->not->toBeNull();
});

test('sesi login di semua perangkat ikut dihapus', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    deviceSession($user->id, 'laptop-pengguna');
    deviceSession($user->id, 'hp-pengguna');
    deviceSession($other->id, 'hp-orang-lain');
    deviceSession(null, 'tamu');

    deleteOwnAccount($user)->assertHasNoErrors();

    expect(DB::table('sessions')->orderBy('id')->pluck('id')->all())->toBe(['hp-orang-lain', 'tamu']);
});

test('token reset sandi ikut dihapus', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Password::broker()->createToken($user);
    Password::broker()->createToken($other);

    deleteOwnAccount($user)->assertHasNoErrors();

    expect(DB::table('password_reset_tokens')->pluck('email')->all())->toBe([$other->email]);
});

test('sandi salah tidak menghapus akun maupun datanya', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->withJournal('Catatan pribadi.')->create();
    AnalysisResult::factory()->for($entry)->done()->create();
    deviceSession($user->id, 'hp-pengguna');
    Password::broker()->createToken($user);

    deleteOwnAccount($user, 'sandi-salah')
        ->assertHasErrors('password')
        ->assertSeeText('Kata sandinya belum cocok. Coba lagi, ya.');

    expect($user->fresh())->not->toBeNull()
        ->and($entry->fresh())->not->toBeNull()
        ->and($entry->analysis()->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1)
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(1);
});
