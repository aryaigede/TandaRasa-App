<?php

namespace App\Actions;

use App\Data\EntryResult;
use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use App\Models\AnalysisResult;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;

/**
 * Hasil satu entri untuk halaman hasil dan detail riwayat (FR-12, FR-16, FR-17, FR-18, FR-24).
 *
 * Entri selalu dicari di antara entri milik `$user`, sehingga entri akun lain berakhir 404 dan
 * keberadaannya tidak bocor (FR-21). Tier, respons, dan saran hanya diisi bila analisis sudah
 * `done`; selain itu frontend menampilkan "Analisis tertunda" (FR-11).
 */
class GetEntryResult
{
    private const int MAX_ITEMS = 3;

    /**
     * @throws ModelNotFoundException
     */
    public function handle(User $user, int $entryId): EntryResult
    {
        $entry = $user->entries()->with('analysis')->findOrFail($entryId);

        $analysis = $entry->analysis;
        $isDone = $analysis?->status === AnalysisStatus::Done;
        $tier = $isDone ? $analysis->tier : null;
        $safetyFlag = $isDone && $analysis->safety_flag;

        return new EntryResult(
            entryId: $entry->id,
            entryDate: $entry->entry_date,
            moodScore: $entry->mood_score,
            journal: $entry->journal,
            status: $analysis->status ?? AnalysisStatus::Pending,
            tier: $tier,
            reason: $isDone ? $analysis->reason : null,
            summary: $isDone ? $analysis->summary : null,
            emotions: $isDone ? array_slice($analysis->emotions ?? [], 0, self::MAX_ITEMS) : [],
            responseMessage: $this->responseMessage($tier, $safetyFlag),
            interventions: $tier === Tier::Kuning ? $this->interventions($analysis) : [],
            showSupport: $tier === Tier::Merah || $safetyFlag,
            safetyFlag: $safetyFlag,
            isEditable: $entry->isToday(),
        );
    }

    /**
     * Indikasi keselamatan mengalahkan respons tier (FR-24); tier sendiri tidak berubah.
     */
    private function responseMessage(?Tier $tier, bool $safetyFlag): ?string
    {
        if ($safetyFlag) {
            return Config::string('tandarasa.responses.safety');
        }

        return $tier === null ? null : Config::string('tandarasa.responses.'.$tier->value);
    }

    /**
     * Saran dari AI bila ada; bila tidak (mis. entri tanpa jurnal), saran cadangan dari tim.
     *
     * @return list<string>
     */
    private function interventions(?AnalysisResult $analysis): array
    {
        $suggestions = $analysis->suggestions ?? [];

        if ($suggestions === []) {
            /** @var list<string> $suggestions */
            $suggestions = Config::array('tandarasa.fallback_interventions');
        }

        return array_slice($suggestions, 0, self::MAX_ITEMS);
    }
}
