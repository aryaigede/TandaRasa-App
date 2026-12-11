<?php

namespace App\Console\Commands;

use App\Enums\AnalysisStatus;
use App\Jobs\AnalyzeEntry;
use App\Models\AnalysisResult;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

/**
 * Dijalankan scheduler tiap 15 menit (routes/console.php). Mengantrekan ulang analisis berstatus `failed`
 * yang isi entrinya disimpan kurang dari 24 jam lalu (FR-11, docs/ai-contract.md bagian 3).
 *
 * Analisis yang sudah mencapai `analysis.max_attempts` panggilan AI dibiarkan `failed` supaya entri yang
 * selalu gagal tidak menghabiskan kuota penyedia.
 */
#[Signature('tandarasa:retry-analyses')]
#[Description('Coba ulang analisis AI yang gagal dalam 24 jam terakhir')]
class RetryFailedAnalyses extends Command
{
    public function handle(): int
    {
        $retried = 0;

        $analyses = AnalysisResult::query()
            ->where('status', AnalysisStatus::Failed)
            ->where('entry_updated_at', '>', now()->subDay())
            ->where('attempts', '<', Config::integer('analysis.max_attempts'))
            ->with('entry')
            ->lazyById();

        foreach ($analyses as $analysis) {
            // Pending dulu supaya jadwal berikutnya tidak mengantrekan entri yang sama dua kali.
            $analysis->update(['status' => AnalysisStatus::Pending]);

            AnalyzeEntry::dispatch($analysis->entry);
            $retried++;
        }

        // Hanya jumlah yang dicatat, tanpa isi entri.
        $this->info("Analisis yang dicoba ulang: {$retried}.");

        return self::SUCCESS;
    }
}
