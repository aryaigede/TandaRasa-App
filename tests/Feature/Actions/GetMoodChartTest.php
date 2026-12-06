<?php

use App\Actions\GetMoodChart;
use App\Data\ChartDay;
use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * Grafik mood 7 hari dan ringkasan mingguan (FR-15, PB08). Kontrak: docs/api-mapping.md bagian 3.5.
 * 6 Desember 2026 jatuh pada hari Minggu, jadi jendelanya Senin 30 Nov sampai Minggu 6 Des.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(9, 30));
    $this->user = User::factory()->create();
});

function moodChartEntry(User $user, string $date, int $score, ?Tier $doneTier = null): Entry
{
    $entry = Entry::factory()->for($user)->create(['entry_date' => $date, 'mood_score' => $score]);

    if ($doneTier !== null) {
        AnalysisResult::factory()->for($entry)->done(tier: $doneTier)->create();
    }

    return $entry;
}

/**
 * @return list<int|null>
 */
function moodScores(User $user): array
{
    return array_map(fn (ChartDay $day) => $day->moodScore, app(GetMoodChart::class)->handle($user)->days);
}

test('selalu tujuh hari dari H-6 sampai hari ini dengan label hari berbahasa Indonesia', function () {
    $chart = app(GetMoodChart::class)->handle($this->user);

    expect($chart->days)->toHaveCount(7)
        ->and(array_map(fn (ChartDay $day) => $day->date, $chart->days))->toBe([
            '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06',
        ])
        ->and(array_map(fn (ChartDay $day) => $day->label, $chart->days))->toBe([
            'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min',
        ]);
});

test('tanpa entri semua hari kosong, rata-rata null, dan jumlah tier nol', function () {
    $chart = app(GetMoodChart::class)->handle($this->user);

    expect(moodScores($this->user))->toBe(array_fill(0, 7, null))
        ->and(array_map(fn (ChartDay $day) => $day->tier, $chart->days))->toBe(array_fill(0, 7, null))
        ->and($chart->average)->toBeNull()
        ->and($chart->counts)->toBe(['hijau' => 0, 'kuning' => 0, 'merah' => 0]);
});

test('hari tanpa check-in tetap muncul sebagai null, bukan nol', function () {
    moodChartEntry($this->user, '2026-12-01', 2);
    moodChartEntry($this->user, '2026-12-04', 5);

    expect(moodScores($this->user))->toBe([null, 2, null, null, 5, null, null]);
});

test('entri di batas H-6 dan hari ini ikut, entri H-7 tidak', function () {
    moodChartEntry($this->user, '2026-11-29', 1);
    moodChartEntry($this->user, '2026-11-30', 3);
    moodChartEntry($this->user, '2026-12-06', 4);

    $chart = app(GetMoodChart::class)->handle($this->user);

    expect(moodScores($this->user))->toBe([3, null, null, null, null, null, 4])
        ->and($chart->average)->toBe(3.5);
});

test('hanya entri milik akun yang login yang dihitung', function () {
    $other = User::factory()->create();
    moodChartEntry($this->user, '2026-12-05', 4, Tier::Hijau);
    // Akun lain: satu di tanggal yang sama (dibuat belakangan) dan satu di hari yang kosong.
    moodChartEntry($other, '2026-12-05', 1, Tier::Merah);
    moodChartEntry($other, '2026-12-02', 2, Tier::Kuning);

    $chart = app(GetMoodChart::class)->handle($this->user);

    expect(moodScores($this->user))->toBe([null, null, null, null, null, 4, null])
        ->and($chart->average)->toBe(4.0)
        ->and($chart->counts)->toBe(['hijau' => 1, 'kuning' => 0, 'merah' => 0]);
});

test('tier hanya diisi bila analisis sudah done', function (?AnalysisStatus $status) {
    $entry = moodChartEntry($this->user, '2026-12-06', 3);

    if ($status !== null) {
        AnalysisResult::factory()->for($entry)->create(['status' => $status]);
    }

    $chart = app(GetMoodChart::class)->handle($this->user);

    expect($chart->days[6]->moodScore)->toBe(3)
        ->and($chart->days[6]->tier)->toBeNull()
        ->and($chart->counts)->toBe(['hijau' => 0, 'kuning' => 0, 'merah' => 0]);
})->with([
    'belum ada analisis' => [null],
    'pending' => [AnalysisStatus::Pending],
    'processing' => [AnalysisStatus::Processing],
    'failed' => [AnalysisStatus::Failed],
]);

test('tier per hari dan jumlah hari per tier dihitung dari analisis done', function () {
    moodChartEntry($this->user, '2026-11-30', 4, Tier::Hijau);
    moodChartEntry($this->user, '2026-12-01', 5, Tier::Hijau);
    moodChartEntry($this->user, '2026-12-02', 2, Tier::Kuning);
    moodChartEntry($this->user, '2026-12-04', 1, Tier::Merah);
    moodChartEntry($this->user, '2026-12-06', 3);

    $chart = app(GetMoodChart::class)->handle($this->user);

    expect(array_map(fn (ChartDay $day) => $day->tier, $chart->days))->toBe([
        Tier::Hijau, Tier::Hijau, Tier::Kuning, null, Tier::Merah, null, null,
    ])->and($chart->counts)->toBe(['hijau' => 2, 'kuning' => 1, 'merah' => 1]);
});

test('rata-rata mood dibulatkan satu desimal dan mencakup entri yang belum dianalisis', function () {
    moodChartEntry($this->user, '2026-12-03', 4, Tier::Hijau);
    moodChartEntry($this->user, '2026-12-04', 4);
    moodChartEntry($this->user, '2026-12-05', 5);

    expect(app(GetMoodChart::class)->handle($this->user)->average)->toBe(4.3);
});

test('jendela tujuh hari mengikuti pergantian hari di Asia/Jakarta', function () {
    moodChartEntry($this->user, '2026-11-30', 2);
    moodChartEntry($this->user, '2026-12-07', 4);

    // 23.30 WIB masih tanggal 6: entri tanggal 7 belum masuk.
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(23, 30));
    expect(moodScores($this->user))->toBe([2, null, null, null, null, null, null]);

    // 00.30 WIB sudah tanggal 7 (masih 6 Des di UTC): jendela bergeser satu hari.
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 7)->setTime(0, 30));
    $chart = app(GetMoodChart::class)->handle($this->user);

    expect($chart->days[0]->date)->toBe('2026-12-01')
        ->and($chart->days[6]->date)->toBe('2026-12-07')
        ->and(moodScores($this->user))->toBe([null, null, null, null, null, null, 4]);
});

test('data grafik diambil tanpa query berulang per hari', function () {
    foreach (['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06'] as $date) {
        moodChartEntry($this->user, $date, 3, Tier::Hijau);
    }

    DB::enableQueryLog();
    app(GetMoodChart::class)->handle($this->user);

    // Satu query entri dan satu query analisis (eager loading).
    expect(DB::getQueryLog())->toHaveCount(2);
});
