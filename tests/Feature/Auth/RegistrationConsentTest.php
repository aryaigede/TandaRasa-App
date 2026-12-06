<?php

use App\Enums\RegistrationConsent;
use App\Models\User;
use Laravel\Fortify\Features;

/*
 * Persetujuan saat registrasi (FR-03): penggunaan data, pemrosesan jurnal oleh penyedia AI pihak
 * ketiga, dan pernyataan bukan diagnosis. Server menolak registrasi tanpa ketiganya, lalu menyimpan
 * versi dan waktu persetujuan. Kontrak: docs/api-mapping.md bagian 3.8.
 */

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(9, 30));
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function registrationInput(array $overrides = []): array
{
    return [
        'name' => 'Sari Mahasiswa',
        'email' => 'sari@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'consent_data' => '1',
        'consent_ai_processing' => '1',
        'consent_not_diagnosis' => '1',
        ...$overrides,
    ];
}

test('nama field persetujuan sesuai kontrak dengan frontend', function () {
    expect(array_map(fn (RegistrationConsent $consent) => $consent->value, RegistrationConsent::cases()))
        ->toBe(['consent_data', 'consent_ai_processing', 'consent_not_diagnosis']);
});

test('setiap pernyataan persetujuan punya teks untuk ditampilkan', function (RegistrationConsent $consent) {
    expect($consent->label())->toBeString()->not->toBeEmpty();
})->with(RegistrationConsent::cases());

test('pernyataan bukan diagnosis menyebut hasil sebagai indikasi awal', function () {
    expect(RegistrationConsent::NotDiagnosis->label())
        ->toContain('indikasi awal')
        ->toContain('bukan diagnosis');
});

test('form registrasi menampilkan ketiga checkbox persetujuan', function () {
    $response = $this->get(route('register'))->assertOk();

    foreach (RegistrationConsent::cases() as $consent) {
        $response->assertSee('name="'.$consent->value.'"', escape: false)
            ->assertSee($consent->label());
    }
});

test('pesan error persetujuan tampil di form', function () {
    $input = registrationInput();
    unset($input['consent_not_diagnosis']);

    $html = $this->from(route('register'))
        ->followingRedirects()
        ->post(route('register.store'), $input)
        ->assertOk()
        ->getContent();

    // Tepat sekali: hanya checkbox yang tidak dicentang yang menampilkan pesan, tanpa duplikat.
    expect(substr_count($html, 'Kamu perlu menyetujui pernyataan ini untuk melanjutkan.'))->toBe(1);
});

test('centang persetujuan tetap terjaga saat registrasi gagal karena field lain', function () {
    $this->from(route('register'))
        ->post(route('register.store'), registrationInput(['email' => 'bukan-email']))
        ->assertSessionHasErrors('email');

    $html = $this->get(route('register'))->getContent();

    foreach (RegistrationConsent::cases() as $consent) {
        preg_match('/<ui-checkbox[^>]*name="'.$consent->value.'"[^>]*>/', $html, $tag);

        expect($tag[0] ?? '')->toMatch('/\schecked[\s>="]/');
    }
});

test('registrasi dengan ketiga persetujuan menyimpan versi dan waktunya', function () {
    $this->post(route('register.store'), registrationInput())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'sari@example.com')->sole();

    expect($user->consent_version)->toBe(RegistrationConsent::VERSION)
        ->and($user->consented_at?->toDateTimeString())->toBe(now()->toDateTimeString());
    $this->assertAuthenticatedAs($user);
});

test('registrasi ditolak bila satu persetujuan tidak dicentang', function (string $field) {
    $input = registrationInput();
    unset($input[$field]);

    $this->post(route('register.store'), $input)
        ->assertSessionHasErrors([$field => 'Kamu perlu menyetujui pernyataan ini untuk melanjutkan.']);

    expect(User::where('email', 'sari@example.com')->exists())->toBeFalse();
    $this->assertGuest();
})->with(['consent_data', 'consent_ai_processing', 'consent_not_diagnosis']);

test('registrasi ditolak bila persetujuan bernilai tidak setuju', function (string $value) {
    $this->post(route('register.store'), registrationInput(['consent_ai_processing' => $value]))
        ->assertSessionHasErrors(['consent_ai_processing' => 'Kamu perlu menyetujui pernyataan ini untuk melanjutkan.']);

    $this->assertGuest();
})->with(['0', 'no', 'off', '']);

test('registrasi tanpa persetujuan sama sekali menandai ketiga field', function () {
    $this->post(route('register.store'), [
        'name' => 'Sari Mahasiswa',
        'email' => 'sari@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['consent_data', 'consent_ai_processing', 'consent_not_diagnosis']);

    $this->assertGuest();
});

test('persetujuan tidak bisa diisi lewat input versi atau waktu buatan', function () {
    $this->post(route('register.store'), registrationInput([
        'consent_version' => 'v0-palsu',
        'consented_at' => '2020-01-01 00:00:00',
    ]))->assertSessionHasNoErrors();

    $user = User::where('email', 'sari@example.com')->sole();

    expect($user->consent_version)->toBe(RegistrationConsent::VERSION)
        ->and($user->consented_at?->toDateTimeString())->toBe(now()->toDateTimeString());
});
