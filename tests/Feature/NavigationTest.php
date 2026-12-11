<?php

use App\Models\User;

/*
 * Navigasi utama (FR-19): Beranda, Check-in, Riwayat, dan Pusat Dukungan bisa dibuka dari menu
 * kapan saja.
 */

test('menu Beranda tampil bersama catatan bukan alat diagnosis', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-test="nav-dashboard"', false)
        ->assertSeeText('Beranda')
        ->assertSeeText('Bukan alat diagnosis');
});

test('menu Riwayat membuka halaman Riwayat', function () {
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
