<?php

declare(strict_types=1);

namespace App\Domain\Comparison;

/**
 * ComparisonResult
 * 
 * Immutable domain model holding the results of a dataset comparison.
 * Contains typed arrays of records that are missing, extra, or mismatched,
 * along with aggregate mismatch information.
 * 
 * This is a pure domain object with no framework dependencies.
 */
final readonly class ComparisonResult
{
    /**
     * @param array<string|int, mixed> $missingRecords Records present in source but not in target (keyed by primary key)
     * @param array<string|int, mixed> $extraRecords Records present in target but not in source (keyed by primary key)
     * @param array<string|int, array<string, mixed>> $mismatchedRecords Records with different values (keyed by primary key, value is array of field differences)
     * @param array<string, mixed> $aggregateMismatches Differences in aggregates like count, sum, min, max
     */
    public function __construct(
        public array $missingRecords = [],
        public array $extraRecords = [],
        public array $mismatchedRecords = [],
        public array $aggregateMismatches = [],
    ) {
    }

    /**
     * Check if comparison found any differences
     */
    public function hasDiscrepancies(): bool
    {
        return !empty($this->missingRecords)
            || !empty($this->extraRecords)
            || !empty($this->mismatchedRecords)
            || !empty($this->aggregateMismatches);
    }

    /**
     * Get total count of all discrepancies
     */
    public function getTotalDiscrepancies(): int
    {
        return count($this->missingRecords)
            + count($this->extraRecords)
            + count($this->mismatchedRecords)
            + count($this->aggregateMismatches);
    }

    /**
     * Create an empty result (perfect match)
     */
    public static function perfect(): self
    {
        return new self();
    }
}
