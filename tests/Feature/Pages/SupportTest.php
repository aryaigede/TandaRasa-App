<?php

use App\Enums\SupportContactType;
use App\Models\SupportContact;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Pusat Dukungan (PB09, FR-18, FR-19, FR-24). Semua kontak berasal dari tabel support_contacts;
 * nomor yang belum diverifikasi tidak boleh menjadi tautan telepon.
 */

function supportPage(): Testable
{
    return Livewire::actingAs(User::factory()->create())->test('pages::support');
}

test('tamu dialihkan ke halaman login', function () {
    $response = $this->get(route('support'));

    $response->assertRedirect(route('login'));
});

test('pengguna baru bisa membuka Pusat Dukungan kapan saja', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('support'));

    $response->assertOk()
        ->assertSeeText('Pusat Dukungan')
        ->assertSeeText('Kamu yang memutuskan mau menghubungi atau nggak.')
        ->assertSeeText('TandaRasa tidak mengirim jurnal atau hasilmu ke konselor.');
});

test('kontak terverifikasi bisa langsung dihubungi dan menampilkan sumbernya', function () {
    SupportContact::factory()->create([
        'name' => 'Konseling kampus contoh',
        'phone' => '(000) 000-0001',
        'hours' => 'Senin–Jumat 08.00–15.00',
        'url' => 'https://example.org/konseling',
        'source' => 'Situs resmi kampus',
        'verified_at' => '2026-11-01',
    ]);

    $page = supportPage();

    $page->assertSeeText('Konseling kampus contoh')
        ->assertSeeText('Senin–Jumat 08.00–15.00')
        ->assertSeeHtml('href="tel:0000000001"')
        ->assertSeeHtml('href="https://example.org/konseling"')
        ->assertSeeText('Sumber: Situs resmi kampus · dicek 1 November 2026')
        ->assertDontSeeText('Data belum diverifikasi');
});

test('kontak yang belum diverifikasi diberi label dan nomornya tidak bisa ditelepon', function () {
    SupportContact::factory()->create([
        'name' => 'Konseling kampus belum dicek',
        'phone' => '(000) 000-0002',
    ]);
    SupportContact::factory()->create([
        'type' => SupportContactType::Emergency,
        'name' => 'Layanan darurat belum dicek',
        'phone' => '000',
    ]);

    $page = supportPage();

    $page->assertSeeText('(000) 000-0002')
        ->assertSeeText('Data belum diverifikasi')
        ->assertDontSeeHtml('tel:');
});

test('kontak konseling tampil lebih dulu, kontak darurat di bagian bantuan segera', function () {
    SupportContact::factory()->create([
        'type' => SupportContactType::Emergency,
        'name' => 'Layanan darurat contoh',
        'sort_order' => 1,
    ]);
    SupportContact::factory()->create([
        'name' => 'Konseling kampus contoh',
        'sort_order' => 2,
    ]);

    $page = supportPage();

    $page->assertSeeTextInOrder([
        'Layanan konseling kampus',
        'Konseling kampus contoh',
        'Butuh bantuan segera?',
        'Layanan darurat contoh',
    ]);
});

test('tabel kosong menampilkan keterangan bahwa kontak sedang disiapkan', function () {
    $page = supportPage();

    $page->assertSeeTextInOrder([
        'Layanan konseling kampus',
        'Kontak layanan sedang disiapkan tim.',
        'Butuh bantuan segera?',
        'Kontak layanan sedang disiapkan tim.',
    ])->assertDontSeeHtml('tel:');
});
