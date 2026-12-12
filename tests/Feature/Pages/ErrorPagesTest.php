<?php

use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * Halaman error berbahasa Indonesia (NFR-02, FR-21). Entri milik akun lain tetap 404 dan tidak
 * membocorkan bahwa entri itu ada.
 */

beforeEach(function () {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/uji-error/{status}', function (int $status) {
        if ($status === 500) {
            throw new RuntimeException('uji');
        }

        abort($status);
    });
});

test('alamat yang tidak ada menampilkan 404 berbahasa Indonesia untuk tamu', function () {
    $this->get('/alamat-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halamannya tidak ketemu')
        ->assertSee('Kembali ke halaman awal')
        ->assertSee('href="'.route('home').'"', false)
        ->assertDontSee('Not Found');
});

test('alamat yang tidak ada mengajak pengguna yang masuk kembali ke Beranda', function () {
    $this->actingAs(User::factory()->create())
        ->get('/alamat-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Kembali ke Beranda')
        ->assertSee('href="'.route('dashboard').'"', false);
});

test('alamat yang tidak ada ditangani lewat grup web supaya status login terbaca', function () {
    // Tanpa rute fallback, alamat yang tidak cocok tidak melewati middleware sesi, sehingga
    // pengguna yang sudah masuk diperlakukan seperti tamu di halaman 404.
    $this->get('/alamat-yang-tidak-ada')->assertNotFound();

    expect(request()->route()?->isFallback)->toBeTrue()
        ->and(request()->route()->gatherMiddleware())->toContain('web');
});

test('entri milik akun lain menampilkan 404 yang sama tanpa menyebut pemiliknya', function () {
    $entry = Entry::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('entry-result', $entry->id))
        ->assertNotFound()
        ->assertSee('Halamannya tidak ketemu')
        ->assertSee('Kembali ke Beranda')
        ->assertDontSee('akun lain')
        ->assertDontSee('Not Found');
});

test('setiap kode error punya judul berbahasa Indonesia', function (int $status, string $heading, string $english) {
    $this->get("/uji-error/{$status}")
        ->assertStatus($status)
        ->assertSee($heading)
        ->assertDontSee($english);
})->with([
    'tidak boleh dibuka' => [403, 'Halaman ini tidak bisa dibuka', 'Forbidden'],
    'kedaluwarsa' => [419, 'Halamannya sudah kedaluwarsa', 'Page Expired'],
    'terlalu banyak percobaan' => [429, 'Pelan-pelan dulu, ya', 'Too Many Requests'],
    'kesalahan sistem' => [500, 'Ada yang tidak beres di sistem kami', 'Server Error'],
    'perawatan' => [503, 'TandaRasa sedang dirapikan', 'Service Unavailable'],
]);

test('halaman kesalahan sistem tidak menampilkan detail error', function () {
    $this->get('/uji-error/500')
        ->assertServerError()
        ->assertSee('Ini bukan salahmu')
        ->assertDontSee('RuntimeException')
        ->assertDontSee('uji-error');
});
