<?php

use App\Enums\SupportContactType;
use App\Models\SupportContact;
use Database\Seeders\SupportContactSeeder;

/*
 * Pusat Dukungan (FR-18, FR-19, FR-24): kontak tidak boleh dikarang. Setiap kontak di seeder
 * berasal dari halaman resmi, dengan sumber dan tanggal pengecekan.
 */

test('seeder membuat satu kontak layanan kampus dan satu layanan darurat', function () {
    $this->seed(SupportContactSeeder::class);

    expect(SupportContact::where('type', SupportContactType::CampusCounseling)->count())->toBe(1)
        ->and(SupportContact::where('type', SupportContactType::Emergency)->count())->toBe(1);
});

test('setiap kontak punya nomor, sumber resmi, dan tanggal pengecekan', function () {
    $this->seed(SupportContactSeeder::class);

    $campus = SupportContact::where('type', SupportContactType::CampusCounseling)->sole();
    $emergency = SupportContact::where('type', SupportContactType::Emergency)->sole();

    expect($campus->phone)->toBe('+62 895-1642-6433')
        ->and($campus->source)->toContain('kemahasiswaan.unair.ac.id')
        ->and($campus->verified_at?->toDateString())->toBe('2026-12-13')
        ->and($emergency->phone)->toBe('119')
        ->and($emergency->hours)->toBe('24 jam')
        ->and($emergency->source)->toContain('kemkes.go.id')
        ->and($emergency->verified_at?->toDateString())->toBe('2026-12-13');
});

test('placeholder lama dihapus saat seeder dijalankan', function () {
    SupportContact::factory()->create(['type' => SupportContactType::CampusCounseling, 'name' => '[Placeholder] Layanan konseling kampus']);
    SupportContact::factory()->create(['type' => SupportContactType::Emergency, 'name' => '[Placeholder] Layanan darurat']);

    $this->seed(SupportContactSeeder::class);

    expect(SupportContact::where('name', 'like', '[Placeholder]%')->exists())->toBeFalse()
        ->and(SupportContact::count())->toBe(2);
});

test('seeder aman dijalankan berulang kali', function () {
    $this->seed(SupportContactSeeder::class);
    $this->seed(SupportContactSeeder::class);

    expect(SupportContact::count())->toBe(2);
});

test('kontak terurut konseling kampus dulu lalu urutan tampil', function () {
    SupportContact::factory()->create(['type' => SupportContactType::Emergency, 'sort_order' => 0, 'name' => 'Darurat']);
    SupportContact::factory()->create(['type' => SupportContactType::CampusCounseling, 'sort_order' => 2, 'name' => 'Konseling B']);
    SupportContact::factory()->create(['type' => SupportContactType::CampusCounseling, 'sort_order' => 1, 'name' => 'Konseling A']);

    expect(SupportContact::query()->ordered()->pluck('name')->all())
        ->toBe(['Konseling A', 'Konseling B', 'Darurat']);
});
