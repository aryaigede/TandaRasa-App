<?php

use App\Data\AnalysisOutput;
use App\Enums\RiskSignal;
use App\Exceptions\InvalidAnalysisOutput;

/*
 * Keluaran AI divalidasi sebelum disimpan (docs/ai-contract.md bagian 3). Keluaran yang tidak lolos
 * dianggap gagal dan masuk alur retry (skenario 10), jadi pesan error tidak pernah memuat isinya.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function analysisPayload(array $overrides = []): array
{
    return [
        'risk_signal' => 'sedang',
        'safety_flag' => false,
        'emotions' => ['lelah', 'cemas'],
        'reason' => 'Kamu menulis soal tugas yang menumpuk dan tidur yang kurang.',
        'summary' => 'Kamu sedang dalam tekanan, tapi masih berusaha mengatur waktu.',
        'suggestions' => ['Tulis 3 tugas paling penting untuk besok, lalu biarkan sisanya dulu.'],
        ...$overrides,
    ];
}

test('keluaran yang sesuai kontrak dibaca menjadi data hasil analisis', function () {
    $output = AnalysisOutput::fromArray(analysisPayload([
        'risk_signal' => 'tinggi',
        'safety_flag' => true,
        'emotions' => [' sedih ', 'lelah'],
        'reason' => '  Alasan singkat.  ',
        'suggestions' => [],
    ]));

    expect($output->riskSignal)->toBe(RiskSignal::Tinggi)
        ->and($output->safetyFlag)->toBeTrue()
        ->and($output->emotions)->toBe(['sedih', 'lelah'])
        ->and($output->reason)->toBe('Alasan singkat.')
        ->and($output->summary)->toBe('Kamu sedang dalam tekanan, tapi masih berusaha mengatur waktu.')
        ->and($output->suggestions)->toBe([]);
});

test('batas panjang dan jumlah item masih diterima tepat di batasnya', function () {
    $output = AnalysisOutput::fromArray(analysisPayload([
        'emotions' => ['a', 'b', str_repeat('c', 30)],
        'reason' => str_repeat('é', 200),
        'summary' => str_repeat('é', 400),
        'suggestions' => [str_repeat('é', 150), 'Dua', 'Tiga'],
    ]));

    expect($output->emotions)->toHaveCount(3)
        ->and(mb_strlen($output->reason))->toBe(200)
        ->and(mb_strlen($output->summary))->toBe(400)
        ->and($output->suggestions)->toHaveCount(3);
});

test('keluaran yang melanggar kontrak dianggap gagal', function (array $payload) {
    expect(fn () => AnalysisOutput::fromArray($payload))->toThrow(InvalidAnalysisOutput::class);
})->with([
    'JSON tidak valid (kosong)' => [[]],
    'risk_signal bukan salah satu dari tiga nilai' => [analysisPayload(['risk_signal' => 'parah'])],
    'risk_signal hilang' => [array_diff_key(analysisPayload(), ['risk_signal' => true])],
    'safety_flag berupa teks' => [analysisPayload(['safety_flag' => 'true'])],
    'safety_flag berupa angka' => [analysisPayload(['safety_flag' => 1])],
    'safety_flag hilang' => [array_diff_key(analysisPayload(), ['safety_flag' => true])],
    'emotions lebih dari 3' => [analysisPayload(['emotions' => ['a', 'b', 'c', 'd']])],
    'emotions bukan daftar' => [analysisPayload(['emotions' => 'lelah'])],
    'emotions berisi bukan teks' => [analysisPayload(['emotions' => ['lelah', 5]])],
    'emotions berisi teks kosong' => [analysisPayload(['emotions' => ['  ']])],
    'emotions terlalu panjang' => [analysisPayload(['emotions' => [str_repeat('a', 31)]])],
    'reason kosong' => [analysisPayload(['reason' => '   '])],
    'reason lebih dari 200 karakter' => [analysisPayload(['reason' => str_repeat('a', 201)])],
    'reason bukan teks' => [analysisPayload(['reason' => ['a']])],
    'summary kosong' => [analysisPayload(['summary' => ''])],
    'summary lebih dari 400 karakter' => [analysisPayload(['summary' => str_repeat('a', 401)])],
    'suggestions lebih dari 3' => [analysisPayload(['suggestions' => ['a', 'b', 'c', 'd']])],
    'suggestions terlalu panjang' => [analysisPayload(['suggestions' => [str_repeat('a', 151)]])],
    'suggestions berisi teks kosong' => [analysisPayload(['suggestions' => ['']])],
    'suggestions bukan daftar' => [analysisPayload(['suggestions' => ['satu' => 'a']])],
]);

test('keluaran dengan label diagnosis atau saran medis dianggap gagal', function (string $field, mixed $value) {
    expect(fn () => AnalysisOutput::fromArray(analysisPayload([$field => $value])))
        ->toThrow(InvalidAnalysisOutput::class);
})->with([
    'label diagnosis di alasan' => ['reason', 'Kamu mungkin mengalami depresi.'],
    'label diagnosis di ringkasan' => ['summary', 'Ada tanda gangguan kecemasan.'],
    'label diagnosis di emosi' => ['emotions', ['Depresi']],
    'saran obat' => ['suggestions', ['Minum obat tidur sebelum jam 10.']],
]);

test('pesan error tidak memuat isi keluaran AI', function () {
    try {
        AnalysisOutput::fromArray(analysisPayload(['reason' => str_repeat('rahasia ', 40)]));
    } catch (InvalidAnalysisOutput $e) {
        expect($e->getMessage())->not->toContain('rahasia')
            ->and($e->getMessage())->toContain('reason');

        return;
    }

    throw new RuntimeException('Keluaran seharusnya ditolak.');
});
