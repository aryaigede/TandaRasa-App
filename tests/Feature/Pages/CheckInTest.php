<?php

use App\Actions\SaveDailyEntry;
use App\Enums\AnalysisStatus;
use App\Jobs\AnalyzeEntry;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Halaman check-in (PB02, FR-06, FR-07, FR-08, NFR-01). Satu ketukan mood langsung menyimpan entri
 * hari ini, jurnal opsional disimpan lewat tombol, dan entri hari ini bisa diubah sampai akhir hari.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(8, 12));
    // Job analisis diantrekan, tidak dijalankan di sini (alurnya dites di tests/Feature/Analysis).
    Queue::fake([AnalyzeEntry::class]);
});

function checkInPage(User $user): Testable
{
    return Livewire::actingAs($user)->test('pages::check-in');
}

test('tamu dialihkan ke halaman login', function () {
    $response = $this->get(route('check-in'));

    $response->assertRedirect(route('login'));
});

test('pengguna yang belum check-in melihat lima pilihan mood berlabel', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('check-in'));

    $response->assertOk()
        ->assertSeeText('Gimana perasaanmu hari ini')
        ->assertSeeTextInOrder(['Senang banget', 'Cukup baik', 'Biasa aja', 'Kurang baik', 'Berat banget']);
});

test('memilih mood langsung menyimpan entri hari ini dan menampilkan konfirmasi', function () {
    $user = User::factory()->create();

    $page = checkInPage($user)->call('chooseMood', 2);

    $page->assertHasNoErrors()
        ->assertSeeText('Tersimpan! Makasih udah check-in.')
        ->assertSeeText('Mood 2 · Kurang baik · 08.12');
    $entry = $user->entries()->sole();
    expect($entry->entry_date->toDateString())->toBe('2026-12-11')
        ->and($entry->mood_score)->toBe(2)
        ->and($entry->journal)->toBeNull()
        ->and($entry->analysis->status)->toBe(AnalysisStatus::Pending);
});

test('pengguna yang sudah check-in hari ini langsung masuk mode edit dengan isian terisi', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->today()->withJournal('Tidur cuma 4 jam.')->create(['mood_score' => 3]);

    $page = checkInPage($user);

    $page->assertSeeText('Mood 3 · Biasa aja')
        ->assertSeeText('Ubah jurnal')
        ->assertSet('moodScore', 3)
        ->assertSet('journal', 'Tidur cuma 4 jam.');
});

test('entri kemarin tidak membuat halaman masuk mode edit', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->create(['entry_date' => '2026-12-10', 'mood_score' => 1]);

    $page = checkInPage($user);

    $page->assertSeeText('Gimana perasaanmu hari ini')
        ->assertSet('moodScore', null);
});

test('entri akun lain di hari yang sama tidak ikut tampil', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Entry::factory()->for($other)->today()->withJournal('Catatan orang lain.')->create(['mood_score' => 1]);

    $page = checkInPage($user);

    $page->assertSeeText('Gimana perasaanmu hari ini')
        ->assertSet('moodScore', null)
        ->assertSet('journal', '')
        ->assertDontSeeText('Catatan orang lain.');
});

test('menyimpan jurnal menyimpan isinya ke entri hari ini lalu membuka halaman hasil', function () {
    $user = User::factory()->create();

    $page = checkInPage($user)
        ->call('chooseMood', 2)
        ->call('openJournal')
        ->set('journal', 'Tiga deadline numpuk minggu ini.')
        ->call('saveJournal');

    $entry = $user->entries()->sole();
    $page->assertHasNoErrors()->assertRedirect(route('entry-result', ['entryId' => $entry->id]));
    expect($entry->mood_score)->toBe(2)
        ->and($entry->journal)->toBe('Tiga deadline numpuk minggu ini.');
});

test('mengganti mood mengubah entri yang sama tanpa ikut menyimpan draf jurnal', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->today()->withJournal('Jurnal tersimpan.')->create(['mood_score' => 2]);

    $page = checkInPage($user)
        ->call('openJournal')
        ->set('journal', 'Draf yang belum disimpan.')
        ->call('changeMood')
        ->call('chooseMood', 4);

    $page->assertHasNoErrors();
    $entry = $user->entries()->sole();
    expect($entry->mood_score)->toBe(4)
        ->and($entry->journal)->toBe('Jurnal tersimpan.');
});

test('jurnal lebih dari 2000 karakter ditolak dan isiannya tetap', function () {
    $user = User::factory()->create();
    Entry::factory()->for($user)->today()->withJournal('Jurnal lama.')->create(['mood_score' => 3]);
    $tooLong = str_repeat('a', 2001);

    $page = checkInPage($user)
        ->call('openJournal')
        ->set('journal', $tooLong)
        ->call('saveJournal');

    $page->assertHasErrors('journal')
        ->assertNoRedirect()
        ->assertSeeText('Jurnalnya maksimal 2000 karakter.')
        ->assertSet('journal', $tooLong);
    expect($user->entries()->sole()->journal)->toBe('Jurnal lama.');
});

test('skor di luar 1 sampai 5 ditolak tanpa membuat entri', function () {
    $user = User::factory()->create();

    $page = checkInPage($user)->call('chooseMood', 9);

    $page->assertHasErrors('mood_score')
        ->assertSeeText('Pilih skor mood dari 1 sampai 5, ya.');
    expect($user->entries()->exists())->toBeFalse();
});

test('kegagalan menyimpan menampilkan pesan yang ramah dan dilaporkan', function () {
    Exceptions::fake();
    $user = User::factory()->create();
    $this->mock(SaveDailyEntry::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('Koneksi basis data terputus.'));

    $page = checkInPage($user)->call('chooseMood', 3);

    $page->assertSeeText('Entrimu belum tersimpan. Coba lagi sebentar, ya.')
        ->assertDontSeeText('Koneksi basis data terputus.')
        ->assertSet('moodScore', null);
    Exceptions::assertReported(RuntimeException::class);
});
