<?php

use App\Enums\RegistrationConsent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

/*
 * Halaman awal, masuk, dan daftar (PB01, FR-01, FR-03, NFR-02): teks berbahasa Indonesia, registrasi
 * dua langkah sesuai Figma 01–02, dan pesan error yang hangat, termasuk pesan bawaan Fortify.
 */

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function newAccountInput(array $overrides = []): array
{
    return [
        'name' => 'Raka',
        'email' => 'raka@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'consent_data' => '1',
        'consent_ai_processing' => '1',
        'consent_not_diagnosis' => '1',
        ...$overrides,
    ];
}

test('halaman daftar berisi langkah kenalan dan langkah persetujuan', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSeeText('Halo, kenalan dulu yuk!')
        ->assertSeeText('Nama panggilan')
        ->assertSeeText('Ulangi kata sandi')
        ->assertSeeText('Sebelum mulai')
        ->assertSeeText('Isi jurnal dianalisis oleh layanan AI pihak ketiga')
        ->assertSeeText('Setuju & buat akun')
        ->assertSeeText('Versi persetujuan '.RegistrationConsent::VERSION);

    foreach (RegistrationConsent::cases() as $consent) {
        $response->assertSeeText($consent->label());
    }
});

test('email yang sudah terdaftar ditolak dengan pesan yang hangat', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    User::factory()->create(['email' => 'raka@example.com']);

    $this->from(route('register'))
        ->followingRedirects()
        ->post(route('register.store'), newAccountInput())
        ->assertOk()
        ->assertSeeText('Email ini sudah terdaftar. Coba masuk, atau pakai email lain.')
        ->assertSeeText('Demi keamanan, isi lagi kata sandimu, ya.');

    expect(User::count())->toBe(1);
    $this->assertGuest();
});

test('kata sandi yang berbeda dengan ulangannya ditolak', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    $this->post(route('register.store'), newAccountInput(['password_confirmation' => 'sandi-lain']))
        ->assertSessionHasErrors(['password' => 'Ulangan kata sandi belum sama. Coba ketik ulang, ya.']);

    $this->assertGuest();
});

test('halaman masuk memakai bahasa Indonesia', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSeeText('Senang ketemu lagi!')
        ->assertSeeText('Lupa kata sandi?')
        ->assertSeeText('Belum punya akun?');
});

test('login dengan kata sandi salah menampilkan pesan yang hangat', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'sandi-salah'])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandinya belum cocok. Coba cek lagi, ya.']);

    $this->assertGuest();
});

test('permintaan atur ulang kata sandi dijawab dan dikirim dalam bahasa Indonesia', function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
    Notification::fake();
    $user = User::factory()->create();

    $this->from(route('password.request'))
        ->followingRedirects()
        ->post(route('password.email'), ['email' => $user->email])
        ->assertOk()
        ->assertSeeText('Tautan untuk atur ulang kata sandi sudah dikirim ke emailmu.');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        return $notification->toMail($user)->subject === 'Atur ulang kata sandi TandaRasa';
    });
});

test('halaman awal mengajak tamu mendaftar atau masuk', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSeeText('bukan alat diagnosis')
        ->assertSee('href="'.route('register').'"', escape: false)
        ->assertSee('href="'.route('login').'"', escape: false)
        ->assertDontSee('href="'.route('dashboard').'"', escape: false);
});

test('halaman awal mengarahkan pengguna yang sudah masuk ke Beranda', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSeeText('Buka Beranda')
        ->assertSee('href="'.route('dashboard').'"', escape: false)
        ->assertDontSee('href="'.route('register').'"', escape: false);
});
