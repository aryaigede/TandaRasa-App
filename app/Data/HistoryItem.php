<?php

namespace App\Data;

use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use Carbon\CarbonImmutable;

/**
 * Satu baris di halaman riwayat (docs/api-mapping.md bagian 3.6). Detail lengkap entri
 * diambil lewat GetEntryResult.
 */
final readonly class HistoryItem
{
    public function __construct(
        public int $entryId,
        public CarbonImmutable $entryDate,
        public int $moodScore,
        public bool $hasJournal,
        /** Cuplikan satu baris, maksimal 80 karakter; null bila tidak ada jurnal. */
        public ?string $journalExcerpt,
        public AnalysisStatus $status,
        /** Null bila analisis belum done. */
        public ?Tier $tier,
    ) {}
}
