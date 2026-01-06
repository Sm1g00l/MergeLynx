<?php

declare(strict_types=1);

namespace App\Domain\Validation;

use App\Domain\Comparison\ComparisonResult;

/**
 * MissingRecordsRule
 * 
 * Identifies records present in the source dataset but missing in the target dataset.
 * 
 * Constraints:
 * - Pure domain logic
 * - No persistence
 * - No logging
 * - Deterministic behavior
 * 
 * The rule operates on arrays keyed by primary key values.
 */
final readonly class MissingRecordsRule implements ValidationRule
{
    public function validate(array $sourceDataset, array $targetDataset): ComparisonResult
    {
        // Find keys present in source but not in target
        $missingKeys = array_diff_key($sourceDataset, $targetDataset);

        // If no missing records, return perfect match
        if (empty($missingKeys)) {
            return ComparisonResult::perfect();
        }

        // Return result with missing records
        return new ComparisonResult(
            missingRecords: $missingKeys,
        );
    }

    public function getName(): string
    {
        return 'Missing Records Detection';
    }
}
