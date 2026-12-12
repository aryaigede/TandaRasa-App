<?php

use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Riwayat entri (PB06, FR-13): semua entri milik pengguna, dari yang terbaru, 10 per halaman.
 * Jumat, 11 Desember 2026 dipakai sebagai hari ini.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(20, 5));
});

function historyPage(User $user): Testable
{
    return Livewire::actingAs($user)->test('pages::history');
}

test('tamu dialihkan ke halaman login', function () {
    $response = $this->get(route('history'));

    $response->assertRedirect(route('login'));
});

test('pengguna baru melihat tampilan kosong dan ajakan check-in', function () {
    $page = historyPage(User::factory()->create());

    $page->assertSeeText('Belum ada catatan')
        ->assertSeeText('Riwayatmu muncul di sini setelah check-in pertama.')
        ->assertSeeHtml('href="'.route('check-in').'"');
});

test('entri tampil dari yang terbaru dengan mood, cuplikan jurnal, dan hasilnya', function () {
    $user = User::factory()->create();
    $older = Entry::factory()->for($user)->withJournal('Presentasi kelompok berantakan.')->create([
        'entry_date' => '2026-12-07',
        'mood_score' => 1,
    ]);
    AnalysisResult::factory()->for($older)->done(RiskSignal::Sedang, Tier::Kuning)->create();
    $newer = Entry::factory()->for($user)->create(['entry_date' => '2026-12-09', 'mood_score' => 2]);
    AnalysisResult::factory()->for($newer)->create();

    $page = historyPage($user);

    $page->assertSeeTextInOrder([
        'Desember 2026',
        'Rabu, 9 Desember 2026',
        'Kurang baik · 2',
        'Tanpa jurnal',
        'Sedang dibaca…',
        'Senin, 7 Desember 2026',
        'Berat banget · 1',
        'Presentasi kelompok berantakan.',
        Tier::Kuning->label(),
    ])
        ->assertSeeHtml('href="'.route('entry-result', ['entryId' => $newer->id]).'"')
        ->assertSeeHtml('href="'.route('entry-result', ['entryId' => $older->id]).'"');
});

test('entri akun lain tidak ikut tampil', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->withJournal('Catatanku sendiri.')->create(['entry_date' => '2026-12-10']);
    Entry::factory()->withJournal('Catatan akun lain.')->create(['entry_date' => '2026-12-10']);

    $page = historyPage($user);

    $page->assertSeeText('Catatanku sendiri.')
        ->assertDontSeeText('Catatan akun lain.');
});

test('riwayat dibagi per halaman berisi 10 entri', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->count(11)
        ->state(new Sequence(fn (Sequence $sequence): array => [
            'entry_date' => sprintf('2026-12-%02d', $sequence->index + 1),
        ]))
        ->create();

    $page = historyPage($user);

    $page->assertSeeText('Jumat, 11 Desember 2026')
        ->assertDontSeeText('Selasa, 1 Desember 2026')
        ->assertSeeText('Halaman 1 dari 2');

    $page->call('nextPage');

    $page->assertSeeText('Selasa, 1 Desember 2026')
        ->assertDontSeeText('Jumat, 11 Desember 2026')
        ->assertSeeText('Halaman 2 dari 2');
});

test('entri yang sedang dianalisis tampil sedang dibaca dan riwayat dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-12-11']);
    AnalysisResult::factory()->for($entry)->create(['status' => AnalysisStatus::Processing]);

    historyPage($user)
        ->assertSeeText('Sedang dibaca…')
        ->assertDontSeeText('Analisis tertunda')
        ->assertDontSeeText('Hasil belum ada')
        ->assertSeeHtml('wire:poll.3s');
});

test('entri yang menunggu lewat 10 detik tampil tertunda dan riwayat tetap dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-12-11']);
    AnalysisResult::factory()->for($entry)->create();
    $page = historyPage($user);

    $this->travel(11)->seconds();
    $page->call('$refresh');

    $page->assertSeeText('Analisis tertunda')
        ->assertDontSeeText('Sedang dibaca…')
        ->assertSeeHtml('wire:poll.3s');
});

test('analisis yang gagal langsung tampil tertunda tanpa pemantauan', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-12-11']);
    AnalysisResult::factory()->for($entry)->failed()->create();

    historyPage($user)
        ->assertSeeText('Analisis tertunda')
        ->assertDontSeeText('Sedang dibaca…')
        ->assertDontSeeHtml('wire:poll');
});

test('pemantauan berhenti setelah analisis selesai dan tier tampil', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-12-11']);
    $analysis = AnalysisResult::factory()->for($entry)->create();
    $page = historyPage($user)->assertSeeHtml('wire:poll.3s');

    $analysis->update(['status' => AnalysisStatus::Done, 'risk_signal' => RiskSignal::Sedang, 'tier' => Tier::Kuning]);
    $page->call('$refresh');

    $page->assertSeeText(Tier::Kuning->label())
        ->assertDontSeeText('Sedang dibaca…')
        ->assertDontSeeHtml('wire:poll');
});
