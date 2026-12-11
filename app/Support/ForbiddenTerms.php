<?php

namespace App\Support;

/**
 * Istilah yang tidak boleh muncul di teks untuk pengguna, baik teks tetap maupun keluaran AI:
 * label diagnosis dan saran medis (Aturan Wajib 1 dan 2, NFR-11, FR-17).
 */
final class ForbiddenTerms
{
    public const string PATTERN = '/\b(diagnosis|didiagnosis|depresi|gangguan|penyakit|klinis|obat|dosis|resep|psikiater)\b/iu';

    public static function foundIn(string $text): bool
    {
        return preg_match(self::PATTERN, $text) === 1;
    }
}
