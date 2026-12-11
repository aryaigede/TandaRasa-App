<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Satu percobaan analisis gagal. Pengganti exception asli supaya log dan failed_jobs hanya memuat
 * id entri dan jenis error (docs/ai-contract.md bagian 3): pesan exception penyedia bisa memuat
 * potongan prompt atau respons, jadi exception asli sengaja tidak disimpan sebagai `previous`.
 */
final class AnalysisFailed extends RuntimeException
{
    public static function forEntry(int $entryId, Throwable $cause): self
    {
        return new self("Analisis entri {$entryId} gagal: ".class_basename($cause).'.');
    }
}
