<?php

use App\Actions\GetDashboardSummary;
use App\Data\EntryResult;
use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\Entry;
use App\Models\User;

/*
 * Ringkasan dashboard (FR-14, PB07). Kontrak: docs/api-mapping.md bagian 3.4.
 * Jendela "minggu ini" sama dengan grafik mood: H-6 sampai hari ini (30 Nov sampai 6 Des).
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 6)->setTime(9, 30));
    $this->user = User::factory()->create();
});

function dashboardEntry(User $user, string $date, int $score = 3): Entry
{
    return Entry::factory()->for($user)->create(['entry_date' => $date, 'mood_score' => $score]);
}

test('pengguna baru belum check-in, tanpa entri terbaru, dan nol entri minggu ini', function () {
    $summary = app(GetDashboardSummary::class)->handle($this->user);

    expect($summary->hasCheckedInToday)->toBeFalse()
        ->and($summary->latest)->toBeNull()
        ->and($summary->entriesThisWeek)->toBe(0);
});

test('sudah check-in hari ini menampilkan entri hari ini sebagai yang terbaru', function () {
    dashboardEntry($this->user, '2026-12-04');
    $today = dashboardEntry($this->user, '2026-12-06', 4);

    $summary = app(GetDashboardSummary::class)->handle($this->user);

    expect($summary->hasCheckedInToday)->toBeTrue()
        ->and($summary->latest)->toBeInstanceOf(EntryResult::class)
        ->and($summary->latest->entryId)->toBe($today->id)
        ->and($summary->latest->moodScore)->toBe(4)
        ->and($summary->latest->isEditable)->toBeTrue();
});

test('entri terbaru bisa dari hari sebelumnya bila belum check-in hari ini', function () {
    dashboardEntry($this->user, '2026-11-28');
    $latest = dashboardEntry($this->user, '2026-12-03', 2);

    $summary = app(GetDashboardSummary::class)->handle($this->user);

    expect($summary->hasCheckedInToday)->toBeFalse()
        ->and($summary->latest->entryId)->toBe($latest->id)
        ->and($summary->latest->entryDate->toDateString())->toBe('2026-12-03')
        ->and($summary->latest->isEditable)->toBeFalse();
});

test('entri terbaru ditentukan dari tanggal entri, bukan urutan dibuat', function () {
    $newer = dashboardEntry($this->user, '2026-12-05');
    dashboardEntry($this->user, '2026-12-01');

    expect(app(GetDashboardSummary::class)->handle($this->user)->latest->entryId)->toBe($newer->id);
});

test('entri terbaru membawa hasil analisisnya', function () {
    $entry = dashboardEntry($this->user, '2026-12-06', 2);
    AnalysisResult::factory()->for($entry)->done(RiskSignal::Sedang, Tier::Kuning)->create();

    $latest = app(GetDashboardSummary::class)->handle($this->user)->latest;

    expect($latest->status)->toBe(AnalysisStatus::Done)
        ->and($latest->tier)->toBe(Tier::Kuning)
        ->and($latest->responseMessage)->not->toBeNull()
        ->and($latest->interventions)->not->toBeEmpty();
});

test('entri terbaru yang analisisnya tertunda tetap tampil tanpa tier', function () {
    $entry = dashboardEntry($this->user, '2026-12-06');
    AnalysisResult::factory()->for($entry)->failed()->create();

    $latest = app(GetDashboardSummary::class)->handle($this->user)->latest;

    expect($latest->entryId)->toBe($entry->id)
        ->and($latest->status)->toBe(AnalysisStatus::Failed)
        ->and($latest->tier)->toBeNull();
});

test('entri minggu ini dihitung dari H-6 sampai hari ini', function () {
    dashboardEntry($this->user, '2026-11-29');
    dashboardEntry($this->user, '2026-11-30');
    dashboardEntry($this->user, '2026-12-03');
    dashboardEntry($this->user, '2026-12-06');

    expect(app(GetDashboardSummary::class)->handle($this->user)->entriesThisWeek)->toBe(3);
});

test('entri akun lain tidak memengaruhi ringkasan', function () {
    $other = User::factory()->create();
    $own = dashboardEntry($this->user, '2026-12-02');
    dashboardEntry($other, '2026-12-06');
    dashboardEntry($other, '2026-12-05');

    $summary = app(GetDashboardSummary::class)->handle($this->user);

    expect($summary->hasCheckedInToday)->toBeFalse()
        ->and($summary->latest->entryId)->toBe($own->id)
        ->and($summary->entriesThisWeek)->toBe(1);
});

test('pergantian hari mengikuti zona Asia/Jakarta', function () {
    dashboardEntry($this->user, '2026-11-30');
    dashboardEntry($this->user, '2026-12-06');

    // 00.30 WIB tanggal 7 (masih 6 Des di UTC): entri tanggal 6 bukan lagi hari ini,
    // dan entri 30 Nov keluar dari jendela tujuh hari.
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 7)->setTime(0, 30));
    $summary = app(GetDashboardSummary::class)->handle($this->user);

    expect($summary->hasCheckedInToday)->toBeFalse()
        ->and($summary->latest->entryDate->toDateString())->toBe('2026-12-06')
        ->and($summary->entriesThisWeek)->toBe(1);
});
