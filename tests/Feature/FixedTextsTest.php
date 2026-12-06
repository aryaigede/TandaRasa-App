<?php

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

test('teks tetap bebas label diagnosis dan saran medis', function () {
    $forbidden = '/\b(diagnosis|didiagnosis|depresi|gangguan|penyakit|klinis|obat|dosis|resep|psikiater)\b/iu';

    foreach (fixedTexts() as $text) {
        expect(preg_match($forbidden, $text))->toBe(0, "Teks memuat istilah terlarang: {$text}");
    }
});
