<?php

declare(strict_types=1);

namespace App\Domain\Validation;

use App\Domain\Comparison\ComparisonResult;

/**
 * ValidationRule
 * 
 * Pure domain contract for validation rules.
 * Each rule accepts two datasets and returns a comparison result.
 * 
 * Constraints:
 * - No framework dependencies
 * - No persistence logic
 * - No logging
 * - Deterministic behavior
 * 
 * Implementations must be stateless and side-effect free.
 */
interface ValidationRule
{
    /**
     * Execute validation rule on two datasets
     * 
     * @param array<string|int, mixed> $sourceDataset Source dataset (keyed by primary key)
     * @param array<string|int, mixed> $targetDataset Target dataset (keyed by primary key)
     * @return ComparisonResult The result of the validation
     */
    public function validate(array $sourceDataset, array $targetDataset): ComparisonResult;

    /**
     * Get a human-readable name for this rule
     */
    public function getName(): string;
}
