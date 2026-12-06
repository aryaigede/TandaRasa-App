<?php

namespace App\Data;

/**
 * Ringkasan untuk dashboard (docs/api-mapping.md bagian 3.4).
 */
final readonly class DashboardSummary
{
    public function __construct(
        /** Untuk tombol "Check-in hari ini" atau "Ubah entri". */
        public bool $hasCheckedInToday,
        /** Entri terbaru (bisa bukan hari ini); null bila belum pernah check-in. */
        public ?EntryResult $latest,
        /** Jumlah entri dalam 7 hari terakhir (H-6 sampai hari ini). */
        public int $entriesThisWeek,
    ) {}
}
