<?php

namespace App\Jobs;

use App\Actions\RecalculateTiers;
use App\Ai\Agents\EntryAnalyst;
use App\Data\AnalysisOutput;
use App\Enums\AnalysisSource;
use App\Enums\AnalysisStatus;
use App\Enums\RiskSignal;
use App\Exceptions\AnalysisFailed;
use App\Models\AnalysisResult;
use App\Models\Entry;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menganalisis satu entri harian (FR-09, FR-10, FR-11, FR-24) sesuai docs/ai-contract.md bagian 3.
 *
 * - Entri tanpa jurnal tidak dikirim ke AI; sinyalnya dari skor mood.
 * - Entri berjurnal dianalisis EntryAnalyst; keluarannya divalidasi AnalysisOutput.
 * - Job hanya menyimpan id entri dan versi isinya (`updated_at` entri saat diantrekan). Hasil untuk isi yang
 *   sudah diubah tidak pernah menimpa hasil untuk isi terbaru, dan entri yang sudah dihapus dilewati.
 * - Job tidak pernah mengubah atau menghapus entri (NFR-08). Log hanya memuat id entri, status, dan jenis
 *   error; isi jurnal dan respons AI tidak pernah masuk log, exception, atau payload antrean.
 */
class AnalyzeEntry implements ShouldQueueAfterCommit
{
    use Queueable;

    /** Percobaan per putaran; perintah tandarasa:retry-analyses memulai putaran baru untuk hasil `failed`. */
    public int $tries = 3;

    /** Batas worker untuk satu percobaan, di atas batas panggilan AI (EntryAnalyst::TIMEOUT_SECONDS). */
    public int $timeout = 60;

    public int $entryId;

    /** `updated_at` entri saat job diantrekan, format Y-m-d H:i:s. */
    public string $version;

    public function __construct(Entry $entry)
    {
        $this->entryId = $entry->id;
        $this->version = (string) $entry->updated_at?->toDateTimeString();
    }

    /**
     * Jeda sebelum percobaan berikutnya: 30 detik, 2 menit, 10 menit.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(RecalculateTiers $recalculateTiers): void
    {
        $entry = Entry::with('analysis')->find($this->entryId);

        // Entri sudah dihapus (mis. hapus akun), isinya sudah berubah, atau hasilnya sudah ada.
        if ($entry === null || ! $this->isCurrent($entry->analysis) || $entry->analysis->status === AnalysisStatus::Done) {
            return;
        }

        if ($entry->journal === null) {
            $result = $this->moodRuleResult($entry->mood_score);
        } else {
            $this->current()->increment('attempts', 1, ['status' => AnalysisStatus::Processing]);

            try {
                $result = $this->analyzeJournal($entry);
            } catch (Throwable $e) {
                $this->current()->where('status', AnalysisStatus::Processing)->update(['status' => AnalysisStatus::Pending]);

                // Dibuat di sini, bukan di dalam analyzeJournal: jejak exception memuat argumen fungsi yang
                // sedang berjalan, dan exception asli (yang jejaknya bisa memuat jurnal) dibuang.
                throw AnalysisFailed::forEntry($this->entryId, $e);
            }
        }

        if ($this->saveResult($result)) {
            $recalculateTiers->handle($entry);
        }
    }

    /**
     * Semua percobaan dalam putaran ini habis: UI menampilkan "analisis tertunda" dan perintah terjadwal
     * mencoba lagi (FR-11).
     */
    public function failed(?Throwable $exception): void
    {
        $this->current()
            ->where('status', '!=', AnalysisStatus::Done)
            ->update(['status' => AnalysisStatus::Failed]);

        Log::warning('Analisis entri ditandai gagal.', ['entry_id' => $this->entryId, 'status' => AnalysisStatus::Failed->value]);
    }

    /**
     * @return array<string, mixed>
     */
    private function moodRuleResult(int $moodScore): array
    {
        $signal = match (true) {
            $moodScore <= 1 => RiskSignal::Tinggi,
            $moodScore === 2 => RiskSignal::Sedang,
            default => RiskSignal::Rendah,
        };

        return [
            'risk_signal' => $signal,
            'safety_flag' => false,
            'emotions' => null,
            'reason' => Config::string("tandarasa.mood_rule.reasons.{$signal->value}"),
            'summary' => Config::string('tandarasa.mood_rule.summary'),
            'suggestions' => null,
            'source' => AnalysisSource::MoodRule,
            'prompt_version' => null,
            'model' => null,
        ];
    }

    /**
     * Jurnal dibaca dari entri di sini, tidak dioper sebagai argumen, supaya tidak muncul di jejak exception.
     *
     * @return array<string, mixed>
     */
    private function analyzeJournal(Entry $entry): array
    {
        $response = (new EntryAnalyst)->prompt(
            EntryAnalyst::promptFor((string) $entry->journal, $entry->mood_score, $this->previousScores($entry)),
        );

        // JSON yang tidak bisa dibaca sampai di sini sebagai array kosong, lalu ditolak (skenario 10).
        $output = AnalysisOutput::fromArray($response->toArray());

        return [
            'risk_signal' => $output->riskSignal,
            'safety_flag' => $output->safetyFlag,
            'emotions' => $output->emotions,
            'reason' => $output->reason,
            'summary' => $output->summary,
            'suggestions' => $output->suggestions,
            'source' => AnalysisSource::Ai,
            'prompt_version' => EntryAnalyst::PROMPT_VERSION,
            'model' => $response->meta->model,
        ];
    }

    /**
     * Skor mood (angka saja) dari tanggal lain milik akun yang sama di jendela 7 hari, dari yang terlama.
     *
     * @return list<int>
     */
    private function previousScores(Entry $entry): array
    {
        $scores = Entry::query()
            ->where('user_id', $entry->user_id)
            ->whereDate('entry_date', '>=', $entry->entry_date->subDays(6))
            ->whereDate('entry_date', '<', $entry->entry_date)
            ->orderBy('entry_date')
            ->get(['mood_score'])
            ->map(fn (Entry $previous): int => $previous->mood_score)
            ->all();

        return array_values($scores);
    }

    /**
     * Menyimpan hasil hanya bila isi entri belum berubah sejak job diantrekan.
     *
     * @param  array<string, mixed>  $result
     */
    private function saveResult(array $result): bool
    {
        // Lewat model (bukan update massal) supaya cast enum dan array berlaku.
        $analysis = $this->current()->where('status', '!=', AnalysisStatus::Done)->first();

        if ($analysis === null) {
            return false;
        }

        $analysis->fill([
            ...$result,
            'status' => AnalysisStatus::Done,
            'tier' => null,
            'analyzed_at' => now(),
        ]);

        // Simpan bersyarat: entri bisa saja diubah selama AI menjawab.
        return $this->current()->whereKey($analysis->id)->update($analysis->getDirty()) === 1;
    }

    /**
     * @phpstan-assert-if-true AnalysisResult $analysis
     */
    private function isCurrent(?AnalysisResult $analysis): bool
    {
        return $analysis !== null && $analysis->entry_updated_at->toDateTimeString() === $this->version;
    }

    /**
     * @return Builder<AnalysisResult>
     */
    private function current(): Builder
    {
        return AnalysisResult::query()
            ->where('entry_id', $this->entryId)
            ->where('entry_updated_at', $this->version);
    }
}
