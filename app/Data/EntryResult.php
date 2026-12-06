<?php

namespace App\Data;

use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use Carbon\CarbonImmutable;

/**
 * Data siap tampil untuk halaman hasil dan detail riwayat (docs/api-mapping.md bagian 3.3).
 * Hanya-baca; dibuat oleh GetEntryResult.
 */
final readonly class EntryResult
{
    /**
     * @param  list<string>  $emotions  Paling banyak 3 label.
     * @param  list<string>  $interventions  1–3 saran, hanya bila tier Kuning; selain itu kosong.
     */
    public function __construct(
        public int $entryId,
        public CarbonImmutable $entryDate,
        public int $moodScore,
        public ?string $journal,
        public AnalysisStatus $status,
        public ?Tier $tier,
        public ?string $reason,
        public ?string $summary,
        public array $emotions,
        public ?string $responseMessage,
        public array $interventions,
        public bool $showSupport,
        public bool $safetyFlag,
        public bool $isEditable,
    ) {}
}
