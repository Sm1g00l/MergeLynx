<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Comparison\ComparisonResult;
use App\Domain\Comparison\DatasetDefinition;
use DateTimeImmutable;

/**
 * ValidationReport
 * 
 * Immutable domain model representing a complete validation report.
 * Contains all metadata, dataset information, and comparison results.
 * 
 * This is a pure domain object with no framework dependencies.
 * Reports are deterministic, reproducible snapshots of validation state.
 * 
 * Philosophy:
 * - JSON-first format
 * - Human-readable
 * - Machine-friendly
 * - Immutable by design
 * 
 * Constraints:
 * - No persistence logic
 * - No serialization logic (handled by ReportSerializer)
 * - No business rules about what constitutes a "pass" or "fail"
 */
final readonly class ValidationReport
{
    /**
     * @param string $id Unique identifier for this report
     * @param DatasetDefinition $sourceDataset Source dataset definition
     * @param DatasetDefinition $targetDataset Target dataset definition
     * @param ComparisonResult $result Comparison results
     * @param DateTimeImmutable $executedAt When validation was performed
     * @param array<string, mixed> $metadata Additional contextual information
     */
    public function __construct(
        public string $id,
        public DatasetDefinition $sourceDataset,
        public DatasetDefinition $targetDataset,
        public ComparisonResult $result,
        public DateTimeImmutable $executedAt,
        public array $metadata = [],
    ) {
    }

    /**
     * Check if validation passed (no discrepancies found)
     */
    public function passed(): bool
    {
        return !$this->result->hasDiscrepancies();
    }

    /**
     * Check if validation failed (discrepancies found)
     */
    public function failed(): bool
    {
        return $this->result->hasDiscrepancies();
    }

    /**
     * Get total number of discrepancies
     */
    public function getTotalDiscrepancies(): int
    {
        return $this->result->getTotalDiscrepancies();
    }

    /**
     * Create a new report with default timestamp
     * 
     * @param string $id
     * @param DatasetDefinition $sourceDataset
     * @param DatasetDefinition $targetDataset
     * @param ComparisonResult $result
     * @param array<string, mixed> $metadata
     * @return self
     */
    public static function create(
        string $id,
        DatasetDefinition $sourceDataset,
        DatasetDefinition $targetDataset,
        ComparisonResult $result,
        array $metadata = []
    ): self {
        return new self(
            id: $id,
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable(),
            metadata: $metadata,
        );
    }
}
