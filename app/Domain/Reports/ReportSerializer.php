<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use JsonException;

/**
 * ReportSerializer
 * 
 * Serializes ValidationReport objects to JSON format.
 * 
 * Design principles:
 * - Stable key ordering for deterministic output
 * - Human-readable formatting
 * - Machine-friendly structure
 * - No data transformation (what you see is what was validated)
 * 
 * The serialized format is the primary interface for report consumption.
 * It must be self-documenting and complete.
 * 
 * Constraints:
 * - Pure function (no side effects)
 * - No framework dependencies
 * - Deterministic output for identical inputs
 */
final readonly class ReportSerializer
{
    /**
     * Serialize a ValidationReport to JSON string
     * 
     * @param ValidationReport $report The report to serialize
     * @param bool $prettyPrint Whether to format JSON for human readability
     * @return string JSON representation
     * @throws JsonException If serialization fails
     */
    public function toJson(ValidationReport $report, bool $prettyPrint = true): string
    {
        $data = $this->toArray($report);
        
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        
        if ($prettyPrint) {
            $flags |= JSON_PRETTY_PRINT;
        }
        
        return json_encode($data, $flags);
    }

    /**
     * Convert ValidationReport to array structure
     * 
     * @param ValidationReport $report
     * @return array<string, mixed>
     */
    public function toArray(ValidationReport $report): array
    {
        return [
            'id' => $report->id,
            'executed_at' => $report->executedAt->format('c'), // ISO 8601
            'status' => $report->passed() ? 'passed' : 'failed',
            'metadata' => $report->metadata,
            'source_dataset' => $this->serializeDatasetDefinition($report->sourceDataset),
            'target_dataset' => $this->serializeDatasetDefinition($report->targetDataset),
            'results' => $this->serializeComparisonResult($report->result),
            'summary' => [
                'total_discrepancies' => $report->getTotalDiscrepancies(),
                'missing_records' => count($report->result->missingRecords),
                'extra_records' => count($report->result->extraRecords),
                'mismatched_records' => count($report->result->mismatchedRecords),
                'aggregate_mismatches' => count($report->result->aggregateMismatches),
            ],
        ];
    }

    /**
     * Serialize DatasetDefinition to array
     * 
     * @param \App\Domain\Comparison\DatasetDefinition $dataset
     * @return array<string, mixed>
     */
    private function serializeDatasetDefinition(\App\Domain\Comparison\DatasetDefinition $dataset): array
    {
        return [
            'name' => $dataset->name,
            'primary_key' => $dataset->primaryKey,
            'column_mappings' => $dataset->columnMappings,
            'source_table' => $dataset->sourceTable,
            'target_table' => $dataset->targetTable,
            'source_query' => $dataset->sourceQuery,
            'target_query' => $dataset->targetQuery,
        ];
    }

    /**
     * Serialize ComparisonResult to array
     * 
     * @param \App\Domain\Comparison\ComparisonResult $result
     * @return array<string, mixed>
     */
    private function serializeComparisonResult(\App\Domain\Comparison\ComparisonResult $result): array
    {
        return [
            'missing_records' => $result->missingRecords,
            'extra_records' => $result->extraRecords,
            'mismatched_records' => $result->mismatchedRecords,
            'aggregate_mismatches' => $result->aggregateMismatches,
        ];
    }

    /**
     * Deserialize JSON string to ValidationReport
     * 
     * Note: This is intentionally NOT implemented in MVP.
     * Reports are write-only in the current design.
     * If needed in future, this would require careful validation
     * and reconstruction of value objects.
     * 
     * @param string $json
     * @return ValidationReport
     * @throws \RuntimeException Always throws - not implemented
     */
    public function fromJson(string $json): ValidationReport
    {
        throw new \RuntimeException('Report deserialization is not implemented. Reports are write-only.');
    }
}
