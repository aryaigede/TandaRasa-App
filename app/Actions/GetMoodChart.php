<?php

namespace App\Actions;

use App\Data\ChartDay;
use App\Data\MoodChart;
use App\Enums\AnalysisStatus;
use App\Enums\Tier;
use App\Models\Entry;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Grafik mood 7 hari terakhir (H-6 sampai hari ini, Asia/Jakarta) beserta rata-rata dan jumlah
 * hari per tier (FR-15, docs/api-mapping.md bagian 3.5). Hanya entri milik pengguna (FR-21).
 */
class GetMoodChart
{
    private const int DAYS = 7;

    public function handle(User $user): MoodChart
    {
        // Locale "id" hanya untuk objek tanggal ini (label hari "Sen", "Sel", ...), tanpa mengubah
        // locale aplikasi. Tanggal turunan dari subDays/addDays ikut membawanya.
        $today = CarbonImmutable::today()->settings(['locale' => 'id']);
        $start = $today->subDays(self::DAYS - 1);

        // whereDate, bukan where biasa: SQLite menyimpan kolom date sebagai "Y-m-d 00:00:00".
        $entries = $user->entries()
            ->whereDate('entry_date', '>=', $start->toDateString())
            ->whereDate('entry_date', '<=', $today->toDateString())
            ->with('analysis')
            ->get()
            ->keyBy(fn (Entry $entry) => $entry->entry_date->toDateString());

        $days = [];

        for ($offset = 0; $offset < self::DAYS; $offset++) {
            $date = $start->addDays($offset);
            $entry = $entries->get($date->toDateString());
            $analysis = $entry?->analysis;

            $days[] = new ChartDay(
                date: $date->toDateString(),
                label: $date->isoFormat('ddd'),
                moodScore: $entry?->mood_score,
                tier: $analysis?->status === AnalysisStatus::Done ? $analysis->tier : null,
            );
        }

        return new MoodChart(
            days: $days,
            average: $this->average($days),
            counts: $this->tierCounts($days),
        );
    }

    /**
     * @param  list<ChartDay>  $days
     */
    private function average(array $days): ?float
    {
        $scores = array_values(array_filter(
            array_map(fn (ChartDay $day) => $day->moodScore, $days),
            fn (?int $score) => $score !== null,
        ));

        if ($scores === []) {
            return null;
        }

        return round(array_sum($scores) / count($scores), 1);
    }

    /**
     * @param  list<ChartDay>  $days
     * @return array<string, int>
     */
    private function tierCounts(array $days): array
    {
        $counts = [];

        foreach (Tier::cases() as $tier) {
            $counts[$tier->value] = count(array_filter($days, fn (ChartDay $day) => $day->tier === $tier));
        }

        return $counts;
    }
}
