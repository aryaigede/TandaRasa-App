<?php

use App\Enums\RiskSignal;
use App\Support\ForbiddenTerms;

/*
 * Teks tetap di config/tandarasa.php dilihat langsung oleh pengguna, jadi wajib suportif, tanpa
 * label diagnosis, dan tanpa saran medis (Aturan Wajib 1 dan 2, NFR-02, NFR-11, FR-17).
 */

/**
 * @return list<string>
 */
function fixedTexts(): array
{
    return [
        ...array_values(config('tandarasa.responses')),
        ...config('tandarasa.fallback_interventions'),
        ...array_values(config('tandarasa.mood_rule.reasons')),
        config('tandarasa.mood_rule.summary'),
    ];
}

test('respons tersedia untuk setiap tier dan untuk indikasi keselamatan', function (string $key) {
    expect(config("tandarasa.responses.{$key}"))->toBeString()->not->toBeEmpty();
})->with(['hijau', 'kuning', 'merah', 'safety']);

test('saran cadangan berisi satu sampai tiga saran singkat', function () {
    $interventions = config('tandarasa.fallback_interventions');

    expect($interventions)->toBeList()
        ->and(count($interventions))->toBeBetween(1, 3);

    foreach ($interventions as $intervention) {
        expect($intervention)->toBeString()->not->toBeEmpty()
            ->and(mb_strlen($intervention))->toBeLessThanOrEqual(150);
    }
});

test('alasan dan ringkasan entri tanpa jurnal tersedia untuk setiap sinyal', function (RiskSignal $signal) {
    $reason = config("tandarasa.mood_rule.reasons.{$signal->value}");
    $summary = config('tandarasa.mood_rule.summary');

    expect($reason)->toBeString()->not->toBeEmpty()
        ->and(mb_strlen($reason))->toBeLessThanOrEqual(200)
        ->and($summary)->toBeString()->not->toBeEmpty()
        ->and(mb_strlen($summary))->toBeLessThanOrEqual(400);
})->with(RiskSignal::cases());

test('teks tetap bebas label diagnosis dan saran medis', function () {
    foreach (fixedTexts() as $text) {
        expect(ForbiddenTerms::foundIn($text))->toBeFalse("Teks memuat istilah terlarang: {$text}");
    }
});

test('daftar istilah terlarang mengenali label diagnosis dan saran medis', function (string $text, bool $forbidden) {
    expect(ForbiddenTerms::foundIn($text))->toBe($forbidden);
})->with([
    'label diagnosis' => ['Kamu mungkin Depresi.', true],
    'saran obat' => ['Coba minum obat tidur.', true],
    'kata yang hanya mirip' => ['Gangguannya kecil, terima kasih sudah menulis.', false],
    'teks suportif' => ['Kamu tidak sendirian.', false],
]);
