<?php

use App\Actions\GetEntryHistory;
use App\Data\HistoryItem;
use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

/*
 * Riwayat mood dan jurnal (FR-13, PB06). Kontrak: docs/api-mapping.md bagian 3.6.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(9, 30));
    $this->user = User::factory()->create();
});

/**
 * Buat entri pada tanggal berurutan mundur dari hari ini: 6 Des, 5 Des, dan seterusnya.
 */
function historyEntries(User $user, int $count): void
{
    for ($i = 0; $i < $count; $i++) {
        Entry::factory()->for($user)->create(['entry_date' => now()->subDays($i)->toDateString()]);
    }
}

/**
 * @return list<string>
 */
function historyDates(iterable $items): array
{
    $dates = [];

    foreach ($items as $item) {
        $dates[] = $item->entryDate->toDateString();
    }

    return $dates;
}

test('riwayat urut dari tanggal terbaru dan hanya berisi entri milik akun yang login', function () {
    Entry::factory()->for($this->user)->create(['entry_date' => '2026-12-01', 'mood_score' => 2]);
    Entry::factory()->for($this->user)->create(['entry_date' => '2026-12-05', 'mood_score' => 4]);
    Entry::factory()->for($this->user)->create(['entry_date' => '2026-11-20', 'mood_score' => 3]);
    Entry::factory()->for(User::factory())->create(['entry_date' => '2026-12-04']);

    $history = app(GetEntryHistory::class)->handle($this->user);

    expect($history->total())->toBe(3)
        ->and(historyDates($history->items()))->toBe(['2026-12-05', '2026-12-01', '2026-11-20'])
        ->and(array_map(fn (HistoryItem $item) => $item->moodScore, $history->items()))->toBe([4, 2, 3]);
});

test('riwayat kosong bila belum pernah check-in', function () {
    $history = app(GetEntryHistory::class)->handle($this->user);

    expect($history->total())->toBe(0)
        ->and($history->items())->toBe([]);
});

test('riwayat dibagi per halaman, 10 entri per halaman secara bawaan', function () {
    historyEntries($this->user, 12);

    $first = app(GetEntryHistory::class)->handle($this->user);

    expect($first->total())->toBe(12)
        ->and($first->perPage())->toBe(10)
        ->and($first->items())->toHaveCount(10)
        ->and($first->items()[0]->entryDate->toDateString())->toBe('2026-12-06');

    Paginator::currentPageResolver(fn () => 2);
    $second = app(GetEntryHistory::class)->handle($this->user);

    // Entri ke-11 dan ke-12: 10 dan 11 hari sebelum 6 Desember.
    expect(historyDates($second->items()))->toBe(['2026-11-26', '2026-11-25']);
});

test('jumlah per halaman bisa diatur dan dibatasi 1 sampai 50', function (int $requested, int $expected) {
    expect(app(GetEntryHistory::class)->handle($this->user, $requested)->perPage())->toBe($expected);
})->with([
    'sesuai permintaan' => [5, 5],
    'nol' => [0, 1],
    'negatif' => [-3, 1],
    'terlalu besar' => [1000, 50],
]);

test('item riwayat berisi id, tanggal, dan skor mood entri', function () {
    $entry = Entry::factory()->for($this->user)->create(['entry_date' => '2026-12-03', 'mood_score' => 5]);

    $item = app(GetEntryHistory::class)->handle($this->user)->items()[0];

    expect($item)->toBeInstanceOf(HistoryItem::class)
        ->and($item->entryId)->toBe($entry->id)
        ->and($item->entryDate->toDateString())->toBe('2026-12-03')
        ->and($item->moodScore)->toBe(5);
});

test('entri tanpa jurnal ditandai tanpa cuplikan', function (?string $journal) {
    Entry::factory()->for($this->user)->create(['journal' => $journal]);

    $item = app(GetEntryHistory::class)->handle($this->user)->items()[0];

    expect($item->hasJournal)->toBeFalse()
        ->and($item->journalExcerpt)->toBeNull();
})->with([
    'null' => [null],
    'kosong' => [''],
    'hanya spasi' => ["  \n "],
]);

test('jurnal pendek ditampilkan utuh sebagai cuplikan', function () {
    Entry::factory()->for($this->user)->withJournal('Hari ini cukup baik.')->create();

    $item = app(GetEntryHistory::class)->handle($this->user)->items()[0];

    expect($item->hasJournal)->toBeTrue()
        ->and($item->journalExcerpt)->toBe('Hari ini cukup baik.');
});

test('cuplikan jurnal panjang maksimal 80 karakter dan dalam satu baris', function () {
    $journal = "Tugas kelompok menumpuk minggu ini.\n\nAku begadang dua malam berturut-turut untuk menyelesaikan laporan praktikum dan presentasi.";
    Entry::factory()->for($this->user)->withJournal($journal)->create();

    $excerpt = app(GetEntryHistory::class)->handle($this->user)->items()[0]->journalExcerpt;

    expect(mb_strlen($excerpt))->toBeLessThanOrEqual(80)
        ->and($excerpt)->toStartWith('Tugas kelompok menumpuk minggu ini. Aku begadang')
        ->and($excerpt)->toEndWith('…')
        ->and($excerpt)->not->toContain("\n");
});

test('cuplikan tidak memotong karakter multibyte', function () {
    Entry::factory()->for($this->user)->withJournal(str_repeat('é', 120))->create();

    $excerpt = app(GetEntryHistory::class)->handle($this->user)->items()[0]->journalExcerpt;

    expect(mb_check_encoding($excerpt, 'UTF-8'))->toBeTrue()
        ->and(mb_strlen($excerpt))->toBeLessThanOrEqual(80);
});

test('status dan tier mengikuti analisis, tier hanya bila done', function (?AnalysisStatus $status, ?Tier $tier, AnalysisStatus $expectedStatus, ?Tier $expectedTier) {
    $entry = Entry::factory()->for($this->user)->create();

    if ($status === AnalysisStatus::Done) {
        AnalysisResult::factory()->for($entry)->done(tier: $tier)->create();
    } elseif ($status !== null) {
        AnalysisResult::factory()->for($entry)->create(['status' => $status]);
    }

    $item = app(GetEntryHistory::class)->handle($this->user)->items()[0];

    expect($item->status)->toBe($expectedStatus)
        ->and($item->tier)->toBe($expectedTier);
})->with([
    'belum ada analisis' => [null, null, AnalysisStatus::Pending, null],
    'pending' => [AnalysisStatus::Pending, null, AnalysisStatus::Pending, null],
    'processing' => [AnalysisStatus::Processing, null, AnalysisStatus::Processing, null],
    'failed' => [AnalysisStatus::Failed, null, AnalysisStatus::Failed, null],
    'done hijau' => [AnalysisStatus::Done, Tier::Hijau, AnalysisStatus::Done, Tier::Hijau],
    'done merah' => [AnalysisStatus::Done, Tier::Merah, AnalysisStatus::Done, Tier::Merah],
]);

test('riwayat diambil tanpa query berulang per entri', function () {
    historyEntries($this->user, 10);
    Entry::query()->each(fn (Entry $entry) => AnalysisResult::factory()->for($entry)->done()->create());

    DB::enableQueryLog();
    app(GetEntryHistory::class)->handle($this->user);

    // Hitung total, ambil entri, dan ambil analisis (eager loading).
    expect(DB::getQueryLog())->toHaveCount(3);
});
