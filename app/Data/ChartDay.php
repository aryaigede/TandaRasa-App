<?php

namespace App\Data;

use App\Enums\Tier;

/**
 * Satu titik di grafik mood 7 hari (docs/api-mapping.md bagian 3.5).
 */
final readonly class ChartDay
{
    public function __construct(
        /** Tanggal kalender Asia/Jakarta, format Y-m-d. */
        public string $date,
        /** Nama hari singkat berbahasa Indonesia, mis. "Kam". */
        public string $label,
        /** Null bila tidak check-in, supaya grafik menampilkan celah, bukan nilai 0. */
        public ?int $moodScore,
        /** Null bila tidak ada entri atau analisisnya belum done. */
        public ?Tier $tier,
    ) {}
}
