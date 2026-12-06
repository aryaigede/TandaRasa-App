<?php

use App\Actions\GetEntryResult;
use App\Data\EntryResult;
use App\Enums\AnalysisSource;
use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/*
 * Data halaman hasil dan detail riwayat (FR-12, FR-16, FR-17, FR-18, FR-24).
 * Kontrak: docs/api-mapping.md bagian 3.3.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 11, 27)->setTime(10, 0));
});

function entryResult(User $user, Entry $entry): EntryResult
{
    return app(GetEntryResult::class)->handle($user, $entry->id);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function entryWithDoneAnalysis(User $user, Tier $tier, RiskSignal $signal, array $attributes = []): Entry
{
    $entry = Entry::factory()->for($user)->today()->withJournal('Tugas numpuk, tidur cuma 4 jam.')->create();
    AnalysisResult::factory()->for($entry)->done($signal, $tier)->create($attributes);

    return $entry;
}

test('mengembalikan data entri milik pengguna', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal('Hari ini cukup baik.')->create(['mood_score' => 4]);
    AnalysisResult::factory()->for($entry)->create();

    $result = entryResult($user, $entry);

    expect($result->entryId)->toBe($entry->id)
        ->and($result->entryDate->toDateString())->toBe('2026-11-27')
        ->and($result->moodScore)->toBe(4)
        ->and($result->journal)->toBe('Hari ini cukup baik.');
});

test('entri milik akun lain berakhir 404', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $entry = Entry::factory()->for($owner)->today()->withJournal('Rahasia.')->create();

    expect(fn () => entryResult($other, $entry))->toThrow(ModelNotFoundException::class);
});

test('entri yang tidak ada berakhir 404', function () {
    $user = User::factory()->create();

    expect(fn () => app(GetEntryResult::class)->handle($user, 999_999))
        ->toThrow(ModelNotFoundException::class);
});

test('analisis yang belum selesai tidak menampilkan tier maupun respons', function (AnalysisStatus $status) {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal('Lagi capek.')->create();
    AnalysisResult::factory()->for($entry)->create(['status' => $status]);

    $result = entryResult($user, $entry);

    expect($result->status)->toBe($status)
        ->and($result->tier)->toBeNull()
        ->and($result->reason)->toBeNull()
        ->and($result->summary)->toBeNull()
        ->and($result->emotions)->toBe([])
        ->and($result->responseMessage)->toBeNull()
        ->and($result->interventions)->toBe([])
        ->and($result->showSupport)->toBeFalse()
        ->and($result->safetyFlag)->toBeFalse();
})->with([
    'pending' => AnalysisStatus::Pending,
    'processing' => AnalysisStatus::Processing,
    'failed' => AnalysisStatus::Failed,
]);

test('entri tanpa baris analisis dianggap tertunda', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->create();

    $result = entryResult($user, $entry);

    expect($result->status)->toBe(AnalysisStatus::Pending)
        ->and($result->tier)->toBeNull();
});

test('tier hijau memberi afirmasi tanpa saran dan tanpa kartu dukungan', function () {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Hijau, RiskSignal::Rendah, [
        'reason' => 'Kamu menulis hari yang cukup tenang.',
        'summary' => 'Kondisimu terlihat stabil.',
        'emotions' => ['tenang', 'lega'],
    ]);

    $result = entryResult($user, $entry);

    expect($result->status)->toBe(AnalysisStatus::Done)
        ->and($result->tier)->toBe(Tier::Hijau)
        ->and($result->reason)->toBe('Kamu menulis hari yang cukup tenang.')
        ->and($result->summary)->toBe('Kondisimu terlihat stabil.')
        ->and($result->emotions)->toBe(['tenang', 'lega'])
        ->and($result->responseMessage)->toBe(config('tandarasa.responses.hijau'))
        ->and($result->interventions)->toBe([])
        ->and($result->showSupport)->toBeFalse()
        ->and($result->safetyFlag)->toBeFalse();
});

test('tier kuning menampilkan saran dari AI', function () {
    $user = User::factory()->create();
    $suggestions = [
        'Tarik napas pelan 4 hitungan, tahan 4, buang 6. Ulangi 5 kali.',
        'Tulis 3 tugas paling penting besok, sisanya biarkan dulu.',
    ];
    $entry = entryWithDoneAnalysis($user, Tier::Kuning, RiskSignal::Sedang, [
        'source' => AnalysisSource::Ai,
        'suggestions' => $suggestions,
    ]);

    $result = entryResult($user, $entry);

    expect($result->tier)->toBe(Tier::Kuning)
        ->and($result->responseMessage)->toBe(config('tandarasa.responses.kuning'))
        ->and($result->interventions)->toBe($suggestions)
        ->and($result->showSupport)->toBeFalse();
});

test('tier kuning tanpa saran dari AI memakai saran cadangan', function (?array $suggestions) {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Kuning, RiskSignal::Sedang, ['suggestions' => $suggestions]);

    $result = entryResult($user, $entry);

    expect($result->interventions)->toBe(config('tandarasa.fallback_interventions'))
        ->and($result->interventions)->not->toBeEmpty();
})->with([
    'entri tanpa jurnal (null)' => [null],
    'AI tidak memberi saran' => [[]],
]);

test('saran tidak pernah lebih dari tiga', function () {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Kuning, RiskSignal::Tinggi, [
        'suggestions' => ['Saran 1', 'Saran 2', 'Saran 3', 'Saran 4'],
    ]);

    expect(entryResult($user, $entry)->interventions)->toBe(['Saran 1', 'Saran 2', 'Saran 3']);
});

test('saran hanya muncul di tier kuning', function (Tier $tier, RiskSignal $signal) {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, $tier, $signal, ['suggestions' => ['Jalan santai 10 menit.']]);

    expect(entryResult($user, $entry)->interventions)->toBe([]);
})->with([
    'hijau' => [Tier::Hijau, RiskSignal::Rendah],
    'merah' => [Tier::Merah, RiskSignal::Tinggi],
]);

test('tier merah menampilkan pesan suportif dan kartu Pusat Dukungan', function () {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Merah, RiskSignal::Tinggi);

    $result = entryResult($user, $entry);

    expect($result->tier)->toBe(Tier::Merah)
        ->and($result->responseMessage)->toBe(config('tandarasa.responses.merah'))
        ->and($result->showSupport)->toBeTrue()
        ->and($result->safetyFlag)->toBeFalse();
});

test('indikasi keselamatan memunculkan dukungan tanpa mengubah tier', function () {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Hijau, RiskSignal::Rendah, ['safety_flag' => true]);

    $result = entryResult($user, $entry);

    expect($result->tier)->toBe(Tier::Hijau)
        ->and($result->safetyFlag)->toBeTrue()
        ->and($result->showSupport)->toBeTrue()
        ->and($result->responseMessage)->toBe(config('tandarasa.responses.safety'));
});

test('indikasi keselamatan hanya dihitung dari analisis yang selesai', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->today()->withJournal('Lagi berat.')->create();
    AnalysisResult::factory()->for($entry)->create(['status' => AnalysisStatus::Pending, 'safety_flag' => true]);

    $result = entryResult($user, $entry);

    expect($result->safetyFlag)->toBeFalse()
        ->and($result->showSupport)->toBeFalse();
});

test('emosi dibatasi paling banyak tiga label', function () {
    $user = User::factory()->create();
    $entry = entryWithDoneAnalysis($user, Tier::Hijau, RiskSignal::Rendah, [
        'emotions' => ['tenang', 'lega', 'senang', 'bangga'],
    ]);

    expect(entryResult($user, $entry)->emotions)->toBe(['tenang', 'lega', 'senang']);
});

test('hanya entri hari ini yang bisa diedit', function () {
    $user = User::factory()->create();
    $today = Entry::factory()->for($user)->today()->create();
    $yesterday = Entry::factory()->for($user)->create(['entry_date' => '2026-11-26']);

    expect(entryResult($user, $today)->isEditable)->toBeTrue()
        ->and(entryResult($user, $yesterday)->isEditable)->toBeFalse();
});

test('batas hari untuk edit mengikuti zona Asia/Jakarta', function () {
    $user = User::factory()->create();
    $entry = Entry::factory()->for($user)->create(['entry_date' => '2026-11-27']);

    // 27 Nov 23.30 WIB: masih hari yang sama.
    $this->travelTo(now('UTC')->setDate(2026, 11, 27)->setTime(16, 30));
    expect(entryResult($user, $entry)->isEditable)->toBeTrue();

    // 28 Nov 00.30 WIB: sudah berganti hari.
    $this->travelTo(now('UTC')->setDate(2026, 11, 27)->setTime(17, 30));
    expect(entryResult($user, $entry)->isEditable)->toBeFalse();
});
