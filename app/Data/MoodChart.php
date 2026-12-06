<?php

namespace App\Data;

/**
 * Data grafik mood 7 hari dan ringkasan mingguan untuk Chart.js (FR-15).
 */
final readonly class MoodChart
{
    /**
     * @param  list<ChartDay>  $days  Tepat 7 hari, urut dari H-6 ke hari ini.
     * @param  float|null  $average  Rata-rata skor mood (1 desimal); null bila tidak ada entri.
     * @param  array<string, int>  $counts  Jumlah hari per tier, selalu berisi hijau, kuning, dan merah.
     */
    public function __construct(
        public array $days,
        public ?float $average,
        public array $counts,
    ) {}
}
