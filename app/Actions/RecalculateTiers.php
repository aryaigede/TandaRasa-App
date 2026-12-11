<?php

namespace App\Actions;

use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Models\Entry;
use Illuminate\Database\Eloquent\Builder;

/**
 * Menyimpan tier entri yang baru selesai dianalisis (FR-10), lalu menghitung ulang tier entri milik
 * akun yang sama yang tanggalnya 1–6 hari sesudahnya, karena jendela 7 hari mereka ikut memuat
 * entri ini (docs/api-mapping.md bagian 4, mis. hasil retry yang terlambat).
 *
 * Hanya entri berstatus `done` yang dihitung; tanggal tanpa hasil diabaikan, sesuai TierCalculator.
 */
class RecalculateTiers
{
    private const int WINDOW_DAYS = 7;

    public function __construct(private TierCalculator $calculator) {}

    public function handle(Entry $entry): void
    {
        $date = $entry->entry_date;
        $lastDay = self::WINDOW_DAYS - 1;

        // Selalu dibatasi pada pemilik entri (FR-21).
        $entries = Entry::query()
            ->where('user_id', $entry->user_id)
            ->whereDate('entry_date', '>=', $date->subDays($lastDay))
            ->whereDate('entry_date', '<=', $date->addDays($lastDay))
            ->whereHas('analysis', fn (Builder $query) => $query
                ->where('status', AnalysisStatus::Done)
                ->whereNotNull('risk_signal'))
            ->with('analysis')
            ->orderBy('entry_date')
            ->get();

        /** @var array<string, RiskSignal> $signals */
        $signals = $entries
            ->mapWithKeys(fn (Entry $item) => [$item->entry_date->toDateString() => $item->analysis?->risk_signal])
            ->all();

        foreach ($entries as $target) {
            if ($target->entry_date->lessThan($date) || $target->analysis === null) {
                continue;
            }

            $tier = $this->calculator->calculate($signals, $target->entry_date->toDateString());

            if ($target->analysis->tier !== $tier) {
                $target->analysis->update(['tier' => $tier]);
            }
        }
    }
}
