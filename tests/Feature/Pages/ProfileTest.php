<?php

use App\Enums\RegistrationConsent;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Profil & pengaturan (PB11, PB14, FR-03, FR-05, FR-22): data akun, pengingat check-in,
 * persetujuan data, keluar, dan pintu masuk hapus akun.
 */

function profilePage(User $user): Testable
{
    return Livewire::actingAs($user)->test('pages::profile');
}

/**
 * @param  array<string, mixed>  $attributes
 */
function userWithReminder(bool $enabled, ?string $time, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->forceFill(['reminder_enabled' => $enabled, 'reminder_time' => $time])->save();

    return $user;
}

test('tamu dialihkan ke halaman login', function () {
    $response = $this->get(route('profile'));

    $response->assertRedirect(route('login'));
});

test('profil menampilkan data akun, persetujuan, dan pintu ke pengaturan lain', function () {
    $user = User::factory()->create(['name' => 'Raka Pratama', 'email' => 'raka@example.com']);
    $user->forceFill(['consent_version' => 'v1', 'consented_at' => '2026-12-09 10:15:00'])->save();

    $page = profilePage($user);

    $page->assertSeeText('Raka Pratama')
        ->assertSeeText('raka@example.com')
        ->assertSeeText('RP')
        ->assertSeeHtml('href="'.route('profile.edit').'"')
        ->assertSeeText('Ubah kata sandi')
        ->assertSeeHtml('href="'.route('security.edit').'"')
        ->assertSeeText('Versi v1 · disetujui 9 Des 2026')
        ->assertSeeHtml('action="'.route('logout').'"')
        ->assertSeeText('Hapus akun & semua data');

    foreach (RegistrationConsent::cases() as $consent) {
        $page->assertSeeText($consent->label());
    }
});

test('akun tanpa catatan persetujuan diberi keterangan', function () {
    $page = profilePage(User::factory()->create());

    $page->assertSeeText('Belum ada catatan persetujuan');
});

test('pengingat yang dinyalakan tanpa jam memakai jam 20.00', function () {
    $user = userWithReminder(false, null);

    $page = profilePage($user)->assertSeeText('Mati');
    $page->set('reminderEnabled', true);

    $page->assertHasNoErrors()
        ->assertSeeText('Setiap hari, 20.00')
        ->assertSeeText('Tersimpan');
    expect($user->fresh())
        ->reminder_enabled->toBeTrue()
        ->reminder_time->toBe('20:00:00');
});

test('jam pengingat yang diubah langsung tersimpan', function () {
    $user = userWithReminder(true, '20:00:00');

    $page = profilePage($user)->set('reminderTime', '06:30');

    $page->assertHasNoErrors()->assertSeeText('Setiap hari, 06.30');
    expect($user->fresh()->reminder_time)->toBe('06:30:00');
});

test('pengingat yang dimatikan tetap mengingat jamnya', function () {
    $user = userWithReminder(true, '21:15:00');

    $page = profilePage($user)->set('reminderEnabled', false);

    $page->assertHasNoErrors()->assertSeeText('Mati');
    expect($user->fresh())
        ->reminder_enabled->toBeFalse()
        ->reminder_time->toBe('21:15:00');
});

test('jam pengingat yang dikosongkan ditolak dengan pesan yang ramah', function () {
    $user = userWithReminder(true, '20:00:00');

    $page = profilePage($user)->set('reminderTime', '');

    $page->assertHasErrors('reminder_time')
        ->assertSeeText('Pilih jam pengingat dulu, ya.')
        ->assertDontSeeText('Tersimpan');
    expect($user->fresh()->reminder_time)->toBe('20:00:00');
});

test('menu avatar membuka halaman Profil', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('href="'.route('profile').'"', false)
        ->assertSeeText('Profil');
});

test('halaman akun terhapus bisa dibuka tanpa login', function () {
    $response = $this->get(route('account-deleted'));

    $response->assertOk()
        ->assertSeeText('Akun dan datamu sudah dihapus')
        ->assertSeeText('Kembali ke halaman awal')
        ->assertSee('href="'.route('home').'"', false);
});
