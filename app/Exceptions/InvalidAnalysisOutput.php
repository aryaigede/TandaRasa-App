<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Keluaran AI tidak sesuai kontrak (docs/ai-contract.md bagian 3) dan dianggap gagal.
 *
 * Pesannya hanya menyebut field yang bermasalah, tidak pernah isi keluaran AI.
 */
final class InvalidAnalysisOutput extends RuntimeException
{
    public static function field(string $field): self
    {
        return new self("Keluaran AI tidak valid pada field [{$field}].");
    }
}
