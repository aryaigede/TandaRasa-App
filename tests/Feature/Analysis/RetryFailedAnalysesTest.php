<?php

use App\Ai\Agents\EntryAnalyst;
use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Jobs\AnalyzeEntry;
use App\Models\AnalysisResult;
use App\Models\Entry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;

/*
 * Perintah terjadwal yang mencoba ulang analisis berstatus `failed` berumur < 24 jam (FR-11,
 * docs/ai-contract.md bagian 3). Umur dihitung dari terakhir kali isi entri disimpan.
 */

beforeEach(function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(10, 0));

    // Nilai bawaan, supaya tes tidak terpengaruh AI_MAX_ATTEMPTS di .env.
    config(['analysis.max_attempts' => 12]);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function failedAnalysisSavedAt(CarbonImmutable $savedAt, array $attributes = []): AnalysisResult
{
    $entry = Entry::factory()->withJournal('Contoh jurnal untuk tes.')->create([
        'mood_score' => 2,
        'updated_at' => $savedAt,
    ]);

    return AnalysisResult::factory()->for($entry)->failed()->create([
        'entry_updated_at' => $savedAt,
        ...$attributes,
    ]);
}

test('analisis gagal yang berumur kurang dari 24 jam diantrekan ulang', function () {
    Queue::fake([AnalyzeEntry::class]);

    $recent = failedAnalysisSavedAt(now()->subHours(23)->subMinutes(59));
    $old = failedAnalysisSavedAt(now()->subHours(24)->subMinute());

    $this->artisan('tandarasa:retry-analyses')
        ->expectsOutputToContain('Analisis yang dicoba ulang: 1.')
        ->assertSuccessful();

    Queue::assertPushedTimes(AnalyzeEntry::class, 1);
    Queue::assertPushed(AnalyzeEntry::class, fn (AnalyzeEntry $job) => $job->entryId === $recent->entry_id
        && $job->version === $recent->entry_updated_at->toDateTimeString());

    expect($recent->fresh()->status)->toBe(AnalysisStatus::Pending)
        ->and($old->fresh()->status)->toBe(AnalysisStatus::Failed);
});

test('hanya analisis berstatus gagal yang dicoba ulang', function (AnalysisStatus $status) {
    Queue::fake([AnalyzeEntry::class]);
    $analysis = failedAnalysisSavedAt(now()->subHour(), ['status' => $status]);

    $this->artisan('tandarasa:retry-analyses')->assertSuccessful();

    Queue::assertNotPushed(AnalyzeEntry::class);
    expect($analysis->fresh()->status)->toBe($status);
})->with([
    'pending' => [AnalysisStatus::Pending],
    'processing' => [AnalysisStatus::Processing],
    'done' => [AnalysisStatus::Done],
]);

test('analisis yang sudah mencapai batas percobaan tidak dicoba ulang lagi', function () {
    Queue::fake([AnalyzeEntry::class]);
    config(['analysis.max_attempts' => 6]);

    $underLimit = failedAnalysisSavedAt(now()->subHour(), ['attempts' => 5]);
    $atLimit = failedAnalysisSavedAt(now()->subHour(), ['attempts' => 6]);

    $this->artisan('tandarasa:retry-analyses')->assertSuccessful();

    Queue::assertPushedTimes(AnalyzeEntry::class, 1);
    Queue::assertPushed(AnalyzeEntry::class, fn (AnalyzeEntry $job) => $job->entryId === $underLimit->entry_id);
    expect($atLimit->fresh()->status)->toBe(AnalysisStatus::Failed);
});

test('analisis yang dicoba ulang selesai begitu AI pulih', function () {
    EntryAnalyst::fake([[
        'risk_signal' => 'sedang',
        'safety_flag' => false,
        'emotions' => ['lelah'],
        'reason' => 'Alasan contoh untuk tes.',
        'summary' => 'Ringkasan contoh untuk tes.',
        'suggestions' => [],
    ]]);
    $analysis = failedAnalysisSavedAt(now()->subMinutes(15));

    // Antrean sync di tes: job langsung dijalankan.
    $this->artisan('tandarasa:retry-analyses')->assertSuccessful();

    $analysis->refresh();
    expect($analysis->status)->toBe(AnalysisStatus::Done)
        ->and($analysis->risk_signal)->toBe(RiskSignal::Sedang)
        ->and($analysis->attempts)->toBe(4);
});
