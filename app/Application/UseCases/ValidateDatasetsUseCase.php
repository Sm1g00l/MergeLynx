<?php

declare(strict_types=1);

namespace App\Application\UseCases;

use App\Domain\Comparison\ComparisonResult;
use App\Domain\Validation\ValidationRule;

/**
 * ValidateDatasetsUseCase
 * 
 * Orchestrates the validation of two datasets by applying validation rules.
 * 
 * Responsibilities:
 * - Receive dataset definitions (already loaded data)
 * - Apply validation rules in sequence
 * - Produce a consolidated ComparisonResult
 * 
 * Constraints:
 * - Data is assumed to be preloaded (no IO operations)
 * - Rules are applied independently
 * - Results are aggregated into a single ComparisonResult
 * - No persistence logic (handled by infrastructure layer)
 * 
 * This use case demonstrates the Single Responsibility Principle:
 * it only orchestrates validation, delegating actual comparison logic to domain rules.
 */
final readonly class ValidateDatasetsUseCase
{
    /**
     * @param array<ValidationRule> $rules Validation rules to apply
     */
    public function __construct(
        private array $rules = [],
    ) {
    }

    /**
     * Execute dataset validation
     * 
     * @param array<string|int, mixed> $sourceDataset Source dataset (keyed by primary key)
     * @param array<string|int, mixed> $targetDataset Target dataset (keyed by primary key)
     * @return ComparisonResult Aggregated validation result
     */
    public function execute(array $sourceDataset, array $targetDataset): ComparisonResult
    {
        // If no rules provided, return perfect match
        if (empty($this->rules)) {
            return ComparisonResult::perfect();
        }

        // Aggregate results from all rules
        $missingRecords = [];
        $extraRecords = [];
        $mismatchedRecords = [];
        $aggregateMismatches = [];

        foreach ($this->rules as $rule) {
            $result = $rule->validate($sourceDataset, $targetDataset);

            // Merge results (union of all discrepancies)
            // Use + operator to preserve keys instead of array_merge
            $missingRecords = $missingRecords + $result->missingRecords;
            $extraRecords = $extraRecords + $result->extraRecords;
            $mismatchedRecords = $mismatchedRecords + $result->mismatchedRecords;
            $aggregateMismatches = $aggregateMismatches + $result->aggregateMismatches;
        }

        return new ComparisonResult(
            missingRecords: $missingRecords,
            extraRecords: $extraRecords,
            mismatchedRecords: $mismatchedRecords,
            aggregateMismatches: $aggregateMismatches,
        );
    }

    /**
     * Add a validation rule
     * 
     * Since this class is readonly, we return a new instance with the added rule.
     * This follows immutability principles.
     * 
     * @param ValidationRule $rule The rule to add
     * @return self New instance with the added rule
     */
    public function withRule(ValidationRule $rule): self
    {
        return new self([...$this->rules, $rule]);
    }

    /**
     * Add multiple validation rules
     * 
     * @param array<ValidationRule> $rules The rules to add
     * @return self New instance with the added rules
     */
    public function withRules(array $rules): self
    {
        return new self([...$this->rules, ...$rules]);
    }

    /**
     * Get all configured rules
     * 
     * @return array<ValidationRule>
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    /**
     * Count configured rules
     */
    public function getRuleCount(): int
    {
        return count($this->rules);
    }
}
