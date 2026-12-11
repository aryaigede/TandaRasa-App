<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * Navigasi utama (FR-19). Menu hanya menampilkan halaman yang route-nya sudah terdaftar, supaya
 * tidak ada tautan mati sebelum layar Riwayat selesai. Pusat Dukungan selalu bisa dibuka dari menu.
 */

test('menu Beranda tampil bersama catatan bukan alat diagnosis', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-test="nav-dashboard"', false)
        ->assertSeeText('Beranda')
        ->assertSeeText('Bukan alat diagnosis');
});

test('menu Riwayat tidak tampil selama halamannya belum ada', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertDontSee('data-test="nav-history"', false)
        ->assertDontSeeText('Riwayat');
});

test('menu muncul begitu route halamannya terdaftar', function () {
    Route::get('riwayat-tes', fn () => '')->name('history');
    Route::getRoutes()->refreshNameLookups();
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-test="nav-history"', false)
        ->assertSee(route('history'));
});

test('menu Dukungan membuka Pusat Dukungan', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-test="nav-support"', false)
        ->assertSee(route('support'));
});
