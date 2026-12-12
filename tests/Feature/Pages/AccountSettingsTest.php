<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;
use Livewire\Livewire;

/*
 * Pengaturan akun (PB11, FR-05, NFR-02): ubah nama dan email, serta kata sandi, verifikasi dua
 * langkah, dan passkey. Keduanya dibuka dari halaman Profil dan kembali ke sana.
 */

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
    Features::passkeys(['confirmPassword' => true]);
});

function userWithTwoFactor(): User
{
    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $user;
}

test('tamu dialihkan ke halaman login', function (string $routeName) {
    $response = $this->get(route($routeName));

    $response->assertRedirect(route('login'));
})->with(['profile.edit', 'security.edit']);

test('alamat pengaturan lama mengarah ke Profil', function () {
    $response = $this->actingAs(User::factory()->create())->get('/settings');

    $response->assertRedirect(route('profile'));
});

test('halaman tampilan sudah tidak ada karena aplikasi selalu memakai mode terang', function () {
    $response = $this->actingAs(User::factory()->create())->get('/settings/appearance');

    $response->assertNotFound();
});

test('ubah nama dan email menampilkan data pemilik dan jalan kembali ke Profil', function () {
    $user = User::factory()->create(['name' => 'Raka Pratama', 'email' => 'raka@example.com']);

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertOk()
        ->assertSeeText('Nama dan email')
        ->assertSeeText('Nama panggilan')
        ->assertSee('href="'.route('profile').'"', false)
        ->assertSeeText('Simpan');
    Livewire::actingAs($user)
        ->test('pages::settings.profile')
        ->assertSet('name', 'Raka Pratama')
        ->assertSet('email', 'raka@example.com');
});

test('email yang sudah dipakai akun lain ditolak dengan pesan yang ramah', function () {
    User::factory()->create(['email' => 'dipakai@example.com']);
    $user = User::factory()->create(['email' => 'raka@example.com']);

    $page = Livewire::actingAs($user)
        ->test('pages::settings.profile')
        ->set('email', 'dipakai@example.com')
        ->call('updateProfileInformation');

    $page->assertHasErrors(['email' => 'unique'])
        ->assertSeeText('Email ini sudah dipakai akun lain. Pakai email lain, ya.');
    expect($user->fresh()->email)->toBe('raka@example.com');
});

test('halaman keamanan berbahasa Indonesia saat verifikasi dua langkah belum aktif', function () {
    $response = $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk()
        ->assertSeeText('Kata sandi & keamanan')
        ->assertSee('href="'.route('profile').'"', false)
        ->assertSeeText('Kata sandi saat ini')
        ->assertSeeText('Verifikasi dua langkah')
        ->assertSeeText('Aktifkan verifikasi dua langkah')
        ->assertSeeText('Belum ada passkey');
});

test('halaman keamanan menawarkan kode pemulihan saat verifikasi dua langkah aktif', function () {
    $response = $this->actingAs(userWithTwoFactor())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk()
        ->assertSeeText('Matikan verifikasi dua langkah')
        ->assertSeeText('Kode pemulihan')
        ->assertSeeText('Lihat kode pemulihan')
        ->assertDontSeeText('Aktifkan verifikasi dua langkah');
});

test('kata sandi lama yang salah dijawab dengan pesan yang ramah', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $page = Livewire::actingAs($user)
        ->test('pages::settings.security')
        ->set('current_password', 'salah-sandi')
        ->set('password', 'sandi-baru-123')
        ->set('password_confirmation', 'sandi-baru-123')
        ->call('updatePassword');

    $page->assertHasErrors(['current_password'])
        ->assertSeeText('Kata sandinya belum cocok. Coba lagi, ya.');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('kode verifikasi yang salah dijawab dengan pesan yang ramah', function () {
    $user = User::factory()->create();

    $modal = Livewire::actingAs($user)
        ->test('pages::settings.two-factor-setup-modal', ['requiresConfirmation' => true])
        ->call('startTwoFactorSetup')
        ->assertSeeText('Aktifkan verifikasi dua langkah')
        ->call('showVerificationIfNecessary')
        ->set('code', '000000')
        ->call('confirmTwoFactor');

    $modal->assertHasErrors(['code'])
        ->assertSeeText('Kodenya belum cocok. Coba lagi, ya.');
    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
});
