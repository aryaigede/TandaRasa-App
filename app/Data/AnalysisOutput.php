<?php

namespace App\Data;

use App\Enums\RiskSignal;
use App\Exceptions\InvalidAnalysisOutput;
use App\Support\ForbiddenTerms;

/**
 * Keluaran AI yang sudah divalidasi (docs/ai-contract.md bagian 3, docs/api-mapping.md bagian 5
 * poin 4). Penyedia tidak selalu menegakkan skema JSON, jadi semua aturan dicek ulang di sini.
 */
final readonly class AnalysisOutput
{
    public const int MAX_EMOTIONS = 3;

    public const int MAX_EMOTION_LENGTH = 30;

    public const int MAX_REASON_LENGTH = 200;

    public const int MAX_SUMMARY_LENGTH = 400;

    public const int MAX_SUGGESTIONS = 3;

    public const int MAX_SUGGESTION_LENGTH = 150;

    /**
     * @param  list<string>  $emotions
     * @param  list<string>  $suggestions
     */
    public function __construct(
        public RiskSignal $riskSignal,
        public bool $safetyFlag,
        public array $emotions,
        public string $reason,
        public string $summary,
        public array $suggestions,
    ) {}

    /**
     * @param  array<mixed>  $data  keluaran terstruktur dari AI; array kosong berarti JSON tidak valid
     *
     * @throws InvalidAnalysisOutput
     */
    public static function fromArray(array $data): self
    {
        $riskSignal = is_string($data['risk_signal'] ?? null) ? RiskSignal::tryFrom($data['risk_signal']) : null;

        if ($riskSignal === null) {
            throw InvalidAnalysisOutput::field('risk_signal');
        }

        if (! is_bool($data['safety_flag'] ?? null)) {
            throw InvalidAnalysisOutput::field('safety_flag');
        }

        return new self(
            riskSignal: $riskSignal,
            safetyFlag: $data['safety_flag'],
            emotions: self::texts($data, 'emotions', self::MAX_EMOTIONS, self::MAX_EMOTION_LENGTH),
            reason: self::text($data, 'reason', self::MAX_REASON_LENGTH),
            summary: self::text($data, 'summary', self::MAX_SUMMARY_LENGTH),
            suggestions: self::texts($data, 'suggestions', self::MAX_SUGGESTIONS, self::MAX_SUGGESTION_LENGTH),
        );
    }

    /**
     * @param  array<mixed>  $data
     *
     * @throws InvalidAnalysisOutput
     */
    private static function text(array $data, string $field, int $maxLength): string
    {
        $value = $data[$field] ?? null;

        if (! is_string($value)) {
            throw InvalidAnalysisOutput::field($field);
        }

        $value = trim($value);

        if ($value === '' || mb_strlen($value) > $maxLength || ForbiddenTerms::foundIn($value)) {
            throw InvalidAnalysisOutput::field($field);
        }

        return $value;
    }

    /**
     * Daftar teks berisi 0 sampai `$maxItems` item.
     *
     * @param  array<mixed>  $data
     * @return list<string>
     *
     * @throws InvalidAnalysisOutput
     */
    private static function texts(array $data, string $field, int $maxItems, int $maxLength): array
    {
        $values = $data[$field] ?? null;

        if (! is_array($values) || ! array_is_list($values) || count($values) > $maxItems) {
            throw InvalidAnalysisOutput::field($field);
        }

        return array_map(
            fn (mixed $value): string => self::text([$field => $value], $field, $maxLength),
            $values,
        );
    }
}
