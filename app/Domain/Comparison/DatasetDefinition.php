<?php

declare(strict_types=1);

namespace App\Domain\Comparison;

use InvalidArgumentException;

/**
 * Immutable value object representing a dataset definition.
 *
 * A dataset is a logical representation of a table or query result.
 * MergeLynx never assumes identical schemas between systems.
 *
 * This object defines:
 * - What the dataset represents
 * - How to identify unique records (primary key mapping)
 * - How columns map between source and target
 *
 * Constraints:
 * - No database access
 * - No Laravel dependencies
 * - Pure domain representation
 * - Immutable by design
 */
final readonly class DatasetDefinition
{
    /**
     * @param string $name Human-readable dataset name
     * @param array<string> $primaryKey Column(s) that uniquely identify a record
     * @param array<string, string> $columnMappings Source column => Target column mappings
     * @param string|null $sourceTable Optional source table name
     * @param string|null $targetTable Optional target table name
     * @param string|null $sourceQuery Optional custom source query
     * @param string|null $targetQuery Optional custom target query
     *
     * @throws InvalidArgumentException If configuration is invalid
     */
    public function __construct(
        public string $name,
        public array $primaryKey,
        public array $columnMappings,
        public ?string $sourceTable = null,
        public ?string $targetTable = null,
        public ?string $sourceQuery = null,
        public ?string $targetQuery = null,
    ) {
        $this->validate();
    }

    /**
     * Validate dataset definition parameters.
     *
     * @throws InvalidArgumentException
     */
    private function validate(): void
    {
        if (empty($this->name)) {
            throw new InvalidArgumentException('Dataset name cannot be empty');
        }

        if (empty($this->primaryKey)) {
            throw new InvalidArgumentException('Primary key must contain at least one column');
        }

        foreach ($this->primaryKey as $column) {
            if (!is_string($column) || empty($column)) {
                throw new InvalidArgumentException('Primary key columns must be non-empty strings');
            }
        }

        if (empty($this->columnMappings)) {
            throw new InvalidArgumentException('Column mappings cannot be empty');
        }

        foreach ($this->columnMappings as $sourceColumn => $targetColumn) {
            if (!is_string($sourceColumn) || empty($sourceColumn)) {
                throw new InvalidArgumentException('Source column names must be non-empty strings');
            }
            if (!is_string($targetColumn) || empty($targetColumn)) {
                throw new InvalidArgumentException('Target column names must be non-empty strings');
            }
        }

        // Must have either table names or custom queries, but not both
        $hasSourceTable = !empty($this->sourceTable);
        $hasTargetTable = !empty($this->targetTable);
        $hasSourceQuery = !empty($this->sourceQuery);
        $hasTargetQuery = !empty($this->targetQuery);

        if ($hasSourceTable && $hasSourceQuery) {
            throw new InvalidArgumentException('Cannot specify both sourceTable and sourceQuery');
        }

        if ($hasTargetTable && $hasTargetQuery) {
            throw new InvalidArgumentException('Cannot specify both targetTable and targetQuery');
        }

        if (!$hasSourceTable && !$hasSourceQuery) {
            throw new InvalidArgumentException('Must specify either sourceTable or sourceQuery');
        }

        if (!$hasTargetTable && !$hasTargetQuery) {
            throw new InvalidArgumentException('Must specify either targetTable or targetQuery');
        }
    }

    /**
     * Get all source columns defined in mappings.
     *
     * @return array<string>
     */
    public function getSourceColumns(): array
    {
        return array_keys($this->columnMappings);
    }

    /**
     * Get all target columns defined in mappings.
     *
     * @return array<string>
     */
    public function getTargetColumns(): array
    {
        return array_values($this->columnMappings);
    }

    /**
     * Get the target column name for a given source column.
     *
     * @throws InvalidArgumentException If source column is not mapped
     */
    public function getTargetColumn(string $sourceColumn): string
    {
        if (!isset($this->columnMappings[$sourceColumn])) {
            throw new InvalidArgumentException("Source column '{$sourceColumn}' is not mapped");
        }

        return $this->columnMappings[$sourceColumn];
    }

    /**
     * Check if the primary key is composite (multiple columns).
     */
    public function hasCompositePrimaryKey(): bool
    {
        return count($this->primaryKey) > 1;
    }

    /**
     * Get a unique identifier for this dataset definition.
     */
    public function getIdentifier(): string
    {
        return $this->name;
    }

    /**
     * Create a dataset definition from table names with identical schemas.
     *
     * This is a convenience method for the common case where source and target
     * have identical column names.
     *
     * @param string $name Dataset name
     * @param string $sourceTable Source table name
     * @param string $targetTable Target table name
     * @param array<string> $primaryKey Primary key column(s)
     * @param array<string> $columns Columns to compare (creates identity mapping)
     */
    public static function fromIdenticalTables(
        string $name,
        string $sourceTable,
        string $targetTable,
        array $primaryKey,
        array $columns
    ): self {
        $columnMappings = [];
        foreach ($columns as $column) {
            $columnMappings[$column] = $column;
        }

        return new self(
            name: $name,
            primaryKey: $primaryKey,
            columnMappings: $columnMappings,
            sourceTable: $sourceTable,
            targetTable: $targetTable
        );
    }
}
