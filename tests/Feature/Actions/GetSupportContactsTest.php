<?php

use App\Actions\GetSupportContacts;
use App\Enums\SupportContactType;
use App\Models\SupportContact;

/*
 * Daftar kontak Pusat Dukungan untuk halaman Pusat Dukungan dan kartu dukungan di halaman hasil
 * (FR-18, FR-19, FR-24). Kontrak: docs/api-mapping.md bagian 3.7.
 */

test('mengembalikan kontak konseling kampus lebih dulu lalu menurut urutan tampil', function () {
    SupportContact::factory()->create(['type' => SupportContactType::Emergency, 'sort_order' => 0, 'name' => 'Darurat']);
    SupportContact::factory()->create(['type' => SupportContactType::CampusCounseling, 'sort_order' => 2, 'name' => 'Konseling B']);
    SupportContact::factory()->create(['type' => SupportContactType::CampusCounseling, 'sort_order' => 1, 'name' => 'Konseling A']);

    $contacts = app(GetSupportContacts::class)->handle();

    expect($contacts->pluck('name')->all())->toBe(['Konseling A', 'Konseling B', 'Darurat'])
        ->and($contacts->first())->toBeInstanceOf(SupportContact::class);
});

test('mengembalikan koleksi kosong bila belum ada kontak', function () {
    expect(app(GetSupportContacts::class)->handle())->toBeEmpty();
});

test('kontak yang belum terverifikasi tetap dikembalikan dengan verified_at kosong', function () {
    SupportContact::factory()->create(['verified_at' => null]);

    expect(app(GetSupportContacts::class)->handle()->first()?->verified_at)->toBeNull();
});
