<?php

use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Dashboard (PB07, FR-14, FR-15): ajakan check-in atau status hari ini, kondisi terakhir, dan
 * grafik mood 7 hari. Jumat, 11 Desember 2026 dipakai sebagai hari ini.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(8, 12));
});

function dashboardPage(User $user): Testable
{
    return Livewire::actingAs($user)->test('pages::dashboard');
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('pengguna baru melihat ajakan check-in dan tampilan kosong', function () {
    $user = User::factory()->create(['name' => 'Raka Pratama']);

    $page = dashboardPage($user);

    $page->assertSeeText('Jumat, 11 Desember')
        ->assertSeeText('Hai, Raka')
        ->assertSeeText('Gimana rasanya hari ini?')
        ->assertSeeText('Check-in hari ini')
        ->assertSeeHtml('href="'.route('check-in').'"')
        ->assertSeeText('Belum ada catatan')
        ->assertSeeText('Grafik muncul setelah kamu check-in.');
});

test('pengguna yang sudah check-in tanpa jurnal diajak menulis jurnal', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->today()->create(['mood_score' => 2]);

    $page = dashboardPage($user);

    $page->assertSeeText('Hari ini: Kurang baik')
        ->assertSeeText('Tulis jurnal')
        ->assertDontSeeText('Gimana rasanya hari ini?');
});

test('entri hari ini dengan jurnal dan hasil selesai menampilkan tier, alasan, dan tautan ke hasil', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal('Tidur cuma 4 jam.')->create(['mood_score' => 2]);
    AnalysisResult::factory()->for($entry)->done(RiskSignal::Sedang, Tier::Kuning)->create([
        'reason' => 'Jurnalmu menyebut kurang tidur dan tugas numpuk.',
    ]);

    $page = dashboardPage($user);

    $page->assertSeeText('Lihat hasil hari ini')
        ->assertSeeText('Ubah entri')
        ->assertSeeHtml('href="'.route('entry-result', ['entryId' => $entry->id]).'"')
        ->assertSeeText('Kondisi 7 hari terakhir')
        ->assertSeeText(Tier::Kuning->label())
        ->assertSeeText('Jurnalmu menyebut kurang tidur dan tugas numpuk.')
        ->assertSeeText('Hasil ini indikasi awal, bukan diagnosis.')
        ->assertDontSeeText('Buka Pusat Dukungan');
});

test('kondisi terakhir yang butuh dukungan menautkan ke Pusat Dukungan', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal()->create(['mood_score' => 1]);
    AnalysisResult::factory()->for($entry)->done(RiskSignal::Tinggi, Tier::Merah)->create();

    $page = dashboardPage($user);

    $page->assertSeeText(Tier::Merah->label())
        ->assertSeeText('Buka Pusat Dukungan')
        ->assertSeeHtml('href="'.route('support').'"');
});

test('analisis yang sedang berjalan ditampilkan sebagai sedang dibaca dan dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal()->create();
    AnalysisResult::factory()->for($entry)->create();

    $page = dashboardPage($user);

    $page->assertSeeText('Sedang membaca entrimu…')
        ->assertDontSeeText('Analisis tertunda. Entrimu sudah tersimpan.')
        ->assertSeeHtml('wire:poll.3s');
});

test('analisis yang lewat 10 detik dinyatakan tertunda dan tetap dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal()->create();
    AnalysisResult::factory()->for($entry)->create();
    $page = dashboardPage($user);

    $this->travel(11)->seconds();
    $page->call('$refresh');

    $page->assertSeeText('Analisis tertunda. Entrimu sudah tersimpan.')
        ->assertDontSeeText('Sedang membaca entrimu…')
        ->assertSeeHtml('wire:poll.3s');
});

test('analisis yang gagal langsung dinyatakan tertunda', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal()->create();
    AnalysisResult::factory()->for($entry)->failed()->create();

    $page = dashboardPage($user);

    $page->assertSeeText('Analisis tertunda. Entrimu sudah tersimpan.')
        ->assertDontSeeText('Sedang membaca entrimu…');
});

test('hasil yang selesai menggantikan status tunggu dan polling berhenti', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal()->create();
    $analysis = AnalysisResult::factory()->for($entry)->create();
    $page = dashboardPage($user)->assertSeeText('Sedang membaca entrimu…');

    $analysis->update(['status' => AnalysisStatus::Done, 'risk_signal' => RiskSignal::Sedang, 'tier' => Tier::Kuning]);
    $page->call('$refresh');

    $page->assertSeeText(Tier::Kuning->label())
        ->assertDontSeeText('Sedang membaca entrimu…')
        ->assertDontSeeHtml('wire:poll');
});

test('entri terakhir dari kemarin membuat kartu utama kembali mengajak check-in', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-12-10', 'mood_score' => 4]);
    AnalysisResult::factory()->for($entry)->done()->create();

    $page = dashboardPage($user);

    $page->assertSeeText('Gimana rasanya hari ini?')
        ->assertSeeText('Kondisi terakhir (kemarin)')
        ->assertSeeText(Tier::Hijau->label());
});

test('baris tujuh hari menampilkan skor, hari tanpa entri, tier, dan rata-rata', function () {
    $user = User::factory()->create();
    $done = Entry::factory()->for($user)->create(['entry_date' => '2026-12-09', 'mood_score' => 4]);
    AnalysisResult::factory()->for($done)->done()->create();
    Entry::factory()->for($user)->today()->create(['mood_score' => 2]);
    Entry::factory()->for($user)->create(['entry_date' => '2026-12-04', 'mood_score' => 1]);

    $page = dashboardPage($user);

    $page->assertSeeText('5–11 Des')
        ->assertSeeTextInOrder(['Sab', 'Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum'])
        ->assertSeeText('Rabu, 9 Desember: mood 4 (Cukup baik), Stabil')
        ->assertSeeText('Kamis, 10 Desember: tidak ada entri')
        ->assertSeeText('Jumat, 11 Desember: mood 2 (Kurang baik), hasil belum ada')
        ->assertSeeText('Rata-rata mood 3,0 dari 2 hari check-in')
        ->assertDontSeeText('Grafik muncul setelah kamu check-in.');
});

test('entri akun lain tidak ikut tampil', function () {
    $user = User::factory()->create();
    Entry::factory()->for(User::factory())->today()->withJournal('Catatan orang lain.')->create(['mood_score' => 1]);

    $page = dashboardPage($user);

    $page->assertSeeText('Gimana rasanya hari ini?')
        ->assertSeeText('Belum ada catatan')
        ->assertSeeText('Grafik muncul setelah kamu check-in.');
});
