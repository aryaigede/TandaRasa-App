<?php

use App\Enums\RegistrationConsent;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\Rules\Password;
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

/**
 * Membuka form yang membuat kata sandi baru: daftar, atur ulang kata sandi, atau ubah kata sandi di Pengaturan.
 */
function openNewPasswordForm(string $form): TestResponse
{
    return match ($form) {
        'daftar' => tap(test(), fn ($test) => $test->skipUnlessFortifyHas(Features::registration()))
            ->get(route('register')),
        'atur ulang' => tap(test(), fn ($test) => $test->skipUnlessFortifyHas(Features::resetPasswords()))
            ->get(route('password.reset', ['token' => 'token-contoh', 'email' => 'raka@example.com'])),
        'pengaturan' => test()->actingAs(User::factory()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit')),
    };
}

test('syarat kata sandi tampil sebelum dikirim, sesuai aturan bawaan', function (string $form) {
    $response = openNewPasswordForm($form);

    $response->assertOk()
        ->assertSeeText('Kata sandimu perlu:')
        ->assertSeeText('Minimal 8 karakter')
        ->assertSeeText('Kedua kata sandi sudah sama')
        ->assertSee('aria-describedby="password-requirements"', escape: false)
        ->assertDontSeeText('Ada simbol')
        ->assertDontSeeText('belum pernah bocor');
})->with(['daftar', 'atur ulang', 'pengaturan']);

test('syarat kata sandi ikut aturan ketat yang dipakai server production', function (string $form) {
    Password::defaults(fn (): Password => Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised());

    openNewPasswordForm($form)
        ->assertOk()
        ->assertSeeText('Minimal 12 karakter')
        ->assertSeeText('Ada huruf besar dan huruf kecil')
        ->assertSeeText('Ada angka')
        ->assertSeeText('Ada simbol, misalnya ! atau #')
        ->assertSeeText('Kami juga memastikan kata sandi ini belum pernah bocor di internet.');
})->with(['daftar', 'atur ulang', 'pengaturan']);

test('syarat huruf tampil tanpa syarat huruf besar bila server hanya meminta huruf', function () {
    Password::defaults(fn (): Password => Password::min(10)->letters());

    openNewPasswordForm('daftar')
        ->assertOk()
        ->assertSeeText('Minimal 10 karakter')
        ->assertSeeText('Ada huruf')
        ->assertDontSeeText('huruf besar')
        ->assertDontSeeText('Ada angka');
});
