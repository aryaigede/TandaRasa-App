<?php

namespace App\Actions;

use App\Data\HistoryItem;
use App\Enums\AnalysisStatus;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Riwayat entri milik pengguna, urut dari tanggal terbaru dan dibagi per halaman (FR-13,
 * docs/api-mapping.md bagian 3.6). Hanya entri milik pengguna yang login (FR-21).
 */
class GetEntryHistory
{
    private const int MAX_PER_PAGE = 50;

    private const int EXCERPT_LENGTH = 80;

    /**
     * @return LengthAwarePaginator<int, HistoryItem>
     */
    public function handle(User $user, int $perPage = 10): LengthAwarePaginator
    {
        $entries = $user->entries()
            ->with('analysis')
            ->orderByDesc('entry_date')
            ->paginate(max(1, min($perPage, self::MAX_PER_PAGE)));

        $entries->through(fn (Entry $entry) => $this->toItem($entry));

        return $entries;
    }

    private function toItem(Entry $entry): HistoryItem
    {
        $analysis = $entry->analysis;
        $journal = Str::squish($entry->journal ?? '');

        return new HistoryItem(
            entryId: $entry->id,
            entryDate: $entry->entry_date,
            moodScore: $entry->mood_score,
            hasJournal: $journal !== '',
            journalExcerpt: $journal === '' ? null : $this->excerpt($journal),
            status: $analysis->status ?? AnalysisStatus::Pending,
            tier: $analysis?->status === AnalysisStatus::Done ? $analysis->tier : null,
        );
    }

    /**
     * Cuplikan satu baris; bila dipotong, total panjang termasuk "…" tetap maksimal 80 karakter.
     */
    private function excerpt(string $journal): string
    {
        if (mb_strlen($journal) <= self::EXCERPT_LENGTH) {
            return $journal;
        }

        return rtrim(mb_substr($journal, 0, self::EXCERPT_LENGTH - 1)).'…';
    }
}
