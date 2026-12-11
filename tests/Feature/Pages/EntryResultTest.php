<?php

use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Enums\SupportContactType;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\SupportContact;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Halaman hasil entri (PB05, FR-11, FR-12, FR-16, FR-17, FR-18, FR-24). Status tunggu dengan polling,
 * hasil per tier, kartu dukungan, dan keterangan bukan diagnosis di setiap status.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(20, 5));
});

function resultPage(User $user, Entry $entry): Testable
{
    return Livewire::actingAs($user)->test('pages::entry-result', ['entryId' => $entry->id]);
}

/**
 * Entri hari ini milik `$user` yang analisisnya sudah selesai dengan tier tertentu.
 *
 * @param  array<string, mixed>  $analysis
 */
function analyzedEntry(User $user, Tier $tier, array $analysis = []): Entry
{
    $signal = match ($tier) {
        Tier::Hijau => RiskSignal::Rendah,
        Tier::Kuning => RiskSignal::Sedang,
        Tier::Merah => RiskSignal::Tinggi,
    };

    $entry = Entry::factory()->for($user)->today()->create(['mood_score' => 2]);
    AnalysisResult::factory()->for($entry)->done($signal, $tier)->create($analysis);

    return $entry;
}

test('tamu dialihkan ke halaman login', function () {
    $response = $this->get(route('entry-result', ['entryId' => 1]));

    $response->assertRedirect(route('login'));
});

test('entri milik akun lain menghasilkan 404', function () {
    $entry = Entry::factory()->create();
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('entry-result', ['entryId' => $entry->id]));

    $response->assertNotFound();
});

test('alamat dengan id yang bukan angka menghasilkan 404', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get('/entries/abc');

    $response->assertNotFound();
});

test('entri yang belum dianalisis menampilkan status tunggu dan terus dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->create();
    $this->actingAs($user);

    $response = $this->get(route('entry-result', ['entryId' => $entry->id]));

    $response->assertOk()
        ->assertSeeText('Sedang membaca entrimu…')
        ->assertSeeText('Hasil ini indikasi awal, bukan diagnosis.')
        ->assertSee('wire:poll.3s', false);
});

test('analisis yang lewat 10 detik dinyatakan tertunda dan tetap dipantau', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->create();
    $page = resultPage($user, $entry);

    $this->travel(11)->seconds();
    $page->call('$refresh');

    $page->assertSeeText('Analisis tertunda. Entrimu sudah tersimpan.')
        ->assertDontSeeText('Sedang membaca entrimu…')
        ->assertSeeHtml('wire:poll.3s');
});

test('analisis yang gagal langsung dinyatakan tertunda', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->create();
    AnalysisResult::factory()->for($entry)->failed()->create();

    $page = resultPage($user, $entry);

    $page->assertSeeText('Analisis tertunda. Entrimu sudah tersimpan.')
        ->assertSeeText('Hasil ini indikasi awal, bukan diagnosis.');
});

test('hasil yang selesai menggantikan status tunggu dan polling berhenti', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->create();
    $analysis = AnalysisResult::factory()->for($entry)->create();
    $page = resultPage($user, $entry)->assertSeeText('Sedang membaca entrimu…');

    $analysis->update([
        'status' => AnalysisStatus::Done,
        'risk_signal' => RiskSignal::Rendah,
        'tier' => Tier::Hijau,
        'reason' => 'Mood hari ini 4 dan catatan minggu ini cenderung tenang.',
    ]);
    $page->call('$refresh');

    $page->assertSeeText(Tier::Hijau->label())
        ->assertSeeText('Mood hari ini 4 dan catatan minggu ini cenderung tenang.')
        ->assertDontSeeText('Sedang membaca entrimu…')
        ->assertDontSeeHtml('wire:poll');
});

test('tier hijau menampilkan label, alasan, ringkasan, dan afirmasi tanpa saran atau kartu dukungan', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Hijau, [
        'reason' => 'Mood hari ini 4 dan catatan minggu ini cenderung tenang.',
        'summary' => 'Kamu sudah check-in enam hari minggu ini.',
    ]);
    SupportContact::factory()->create(['name' => 'Konseling kampus contoh']);

    $page = resultPage($user, $entry);

    $page->assertSeeText(Tier::Hijau->label())
        ->assertSeeText('Kamu lagi di jalur yang stabil')
        ->assertSeeText('Mood hari ini 4 dan catatan minggu ini cenderung tenang.')
        ->assertSeeText('Kamu sudah check-in enam hari minggu ini.')
        ->assertSeeText(config('tandarasa.responses.hijau'))
        ->assertSeeText('Hasil ini indikasi awal, bukan diagnosis.')
        ->assertDontSeeText('Coba salah satu, kurang dari 15 menit')
        ->assertDontSeeText('Konseling kampus contoh');
});

test('tier kuning menampilkan saran singkat dari analisis', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Kuning, [
        'suggestions' => ['Napas kotak selama 3 menit.', 'Pecah satu tugas jadi langkah kecil.'],
    ]);

    $page = resultPage($user, $entry);

    $page->assertSeeText(Tier::Kuning->label())
        ->assertSeeText(config('tandarasa.responses.kuning'))
        ->assertSeeText('Coba salah satu, kurang dari 15 menit')
        ->assertSeeTextInOrder(['Napas kotak selama 3 menit.', 'Pecah satu tugas jadi langkah kecil.']);
});

test('tier merah menampilkan kontak konseling kampus dan hanya nomor terverifikasi yang bisa ditelepon', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Merah);
    SupportContact::factory()->create([
        'name' => 'Konseling kampus terverifikasi',
        'phone' => '(000) 000-0001',
        'hours' => 'Senin–Jumat 08.00–15.00',
        'verified_at' => '2026-11-01',
    ]);
    SupportContact::factory()->create([
        'name' => 'Konseling kampus belum dicek',
        'phone' => '(000) 000-0002',
    ]);
    SupportContact::factory()->create([
        'type' => SupportContactType::Emergency,
        'name' => 'Layanan darurat contoh',
        'verified_at' => '2026-11-01',
    ]);

    $page = resultPage($user, $entry);

    $page->assertSeeText(Tier::Merah->label())
        ->assertSeeText(config('tandarasa.responses.merah'))
        ->assertSeeText('Konseling kampus terverifikasi')
        ->assertSeeText('Senin–Jumat 08.00–15.00')
        ->assertSeeHtml('href="tel:0000000001"')
        ->assertSeeText('Konseling kampus belum dicek')
        ->assertSeeText('(000) 000-0002')
        ->assertSeeText('Data belum diverifikasi')
        ->assertDontSeeHtml('href="tel:0000000002"')
        ->assertDontSeeText('Layanan darurat contoh')
        ->assertSeeHtml('href="'.route('support').'"');
});

test('tier merah tanpa kontak di tabel menampilkan tampilan kosong', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Merah);

    $page = resultPage($user, $entry);

    $page->assertSeeText('Kontak layanan sedang disiapkan tim.');
});

test('indikasi keselamatan menampilkan pesan dan kontak darurat tanpa mengubah tier', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Hijau, ['safety_flag' => true]);
    SupportContact::factory()->create([
        'type' => SupportContactType::Emergency,
        'name' => 'Layanan darurat contoh',
        'phone' => '000',
        'verified_at' => '2026-11-01',
    ]);

    $page = resultPage($user, $entry);

    $page->assertSeeText(Tier::Hijau->label())
        ->assertSeeText('Kamu nggak sendirian')
        ->assertSeeText(config('tandarasa.responses.safety'))
        ->assertSeeText('Layanan darurat contoh')
        ->assertSeeHtml('href="tel:000"')
        ->assertDontSeeText(config('tandarasa.responses.hijau'));
});

test('entri hari ini bisa diubah dari halaman hasil', function () {
    $user = User::factory()->create();
    $entry = analyzedEntry($user, Tier::Hijau);

    $page = resultPage($user, $entry);

    $page->assertSeeText('Hasil hari ini')
        ->assertSeeText('Ubah entri')
        ->assertSeeHtml('href="'.route('check-in').'"')
        ->assertSeeText('Kembali ke Beranda')
        ->assertDontSeeText('Mood hari itu');
});

test('entri tanggal sebelumnya menampilkan mood, jurnal, dan kembali ke riwayat', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->withJournal('Main futsal sama anak kos, seru.')->create([
        'entry_date' => '2026-12-09',
        'mood_score' => 4,
    ]);
    AnalysisResult::factory()->for($entry)->done()->create();

    $page = resultPage($user, $entry);

    $page->assertSeeText('Hasil 9 Desember')
        ->assertSeeTextInOrder(['Mood hari itu', 'Cukup baik · 4', 'Jurnal', 'Main futsal sama anak kos, seru.'])
        ->assertSeeText('Catatan hari sebelumnya tidak bisa diubah.')
        ->assertSeeText(Tier::Hijau->label())
        ->assertDontSeeText('Ubah entri')
        ->assertSeeText('Kembali ke Riwayat')
        ->assertSeeHtml('href="'.route('history').'"');
});
