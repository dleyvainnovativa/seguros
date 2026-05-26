<?php

namespace App\Services\Extraction;

/**
 * Immutable result of a single AI extraction attempt.
 *
 * Either `valid` is true and `data` holds the schema-validated payload,
 * or `valid` is false and `errors` explains why. `raw` always holds the
 * original AI response string (useful for debugging and audit).
 */
final class ExtractionResult
{
    /**
     * @param  array<string, mixed>|null  $data
     * @param  array<int, string>  $errors
     */
    public function __construct(
        public readonly bool $valid,
        public readonly ?array $data,
        public readonly array $errors,
        public readonly string $raw,
        public readonly ?float $confidence = null,
    ) {}

    public static function success(array $data, string $raw): self
    {
        return new self(
            valid: true,
            data: $data,
            errors: [],
            raw: $raw,
            confidence: $data['confidence'] ?? null,
        );
    }

    public static function failure(array $errors, string $raw, ?array $data = null): self
    {
        return new self(
            valid: false,
            data: $data,
            errors: $errors,
            raw: $raw,
            confidence: $data['confidence'] ?? null,
        );
    }

    /**
     * Should this extraction be routed to human review even if valid?
     */
    public function needsReview(float $threshold = 0.7): bool
    {
        return ! $this->valid
            || $this->confidence === null
            || $this->confidence < $threshold;
    }
}
