<?php

namespace App\Actions;

use App\Data\DashboardSummary;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Ringkasan kondisi untuk dashboard: status check-in hari ini, hasil entri terbaru, dan jumlah
 * entri 7 hari terakhir (FR-14, docs/api-mapping.md bagian 3.4). Hanya entri milik pengguna (FR-21).
 */
class GetDashboardSummary
{
    private const int DAYS = 7;

    public function __construct(private GetEntryResult $getEntryResult) {}

    public function handle(User $user): DashboardSummary
    {
        $today = CarbonImmutable::today();

        $latest = $user->entries()->orderByDesc('entry_date')->first();

        // whereDate, bukan where biasa: SQLite menyimpan kolom date sebagai "Y-m-d 00:00:00".
        $entriesThisWeek = $user->entries()
            ->whereDate('entry_date', '>=', $today->subDays(self::DAYS - 1)->toDateString())
            ->whereDate('entry_date', '<=', $today->toDateString())
            ->count();

        return new DashboardSummary(
            // Tanggal entri selalu diisi server dengan hari ini, jadi entri terbaru bertanggal
            // hari ini berarti pengguna sudah check-in hari ini.
            hasCheckedInToday: $latest?->isToday() ?? false,
            latest: $latest === null ? null : $this->getEntryResult->handle($user, $latest->id),
            entriesThisWeek: $entriesThisWeek,
        );
    }
}
