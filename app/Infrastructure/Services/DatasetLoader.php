<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Domain\Comparison\DatasetDefinition;
use App\Infrastructure\Drivers\DatabaseDriver;

/**
 * DatasetLoader
 * 
 * Infrastructure service responsible for loading datasets from databases.
 * 
 * Responsibilities:
 * - Build SQL queries from dataset definitions
 * - Execute queries via database drivers
 * - Index results by primary key
 * - Return normalized arrays ready for validation
 * 
 * Constraints:
 * - No business logic
 * - No validation rules
 * - Pure data loading
 * - Deterministic output
 */
final readonly class DatasetLoader
{
    /**
     * Load dataset from a database using the provided driver.
     * 
     * @param DatabaseDriver $driver Database driver
     * @param DatasetDefinition $definition Dataset definition
     * @param bool $isSource Whether this is the source dataset (affects query/table selection)
     * @return array<string|int, array<string, mixed>> Dataset indexed by primary key
     * @throws \InvalidArgumentException If dataset definition is invalid
     * @throws \PDOException If query execution fails
     */
    public function load(DatabaseDriver $driver, DatasetDefinition $definition, bool $isSource): array
    {
        $query = $this->buildQuery($definition, $isSource);
        $rows = $driver->query($query);

        return $this->indexByPrimaryKey($rows, $definition->primaryKey);
    }

    /**
     * Build SQL query from dataset definition.
     * 
     * @param DatasetDefinition $definition Dataset definition
     * @param bool $isSource Whether this is source (true) or target (false)
     * @return string SQL SELECT query
     */
    private function buildQuery(DatasetDefinition $definition, bool $isSource): string
    {
        // Determine if using table or custom query
        if ($isSource) {
            if ($definition->sourceQuery !== null) {
                return $definition->sourceQuery;
            }

            return $this->buildTableQuery($definition->sourceTable, $definition->getSourceColumns());
        }

        if ($definition->targetQuery !== null) {
            return $definition->targetQuery;
        }

        return $this->buildTableQuery($definition->targetTable, $definition->getTargetColumns());
    }

    /**
     * Build SQL query for a table.
     * 
     * @param string|null $table Table name
     * @param array<string> $columns Columns to select
     * @return string SQL SELECT query
     */
    private function buildTableQuery(?string $table, array $columns): string
    {
        if ($table === null) {
            throw new \InvalidArgumentException('Table name cannot be null');
        }

        $columnList = implode(', ', array_map(fn($col) => $this->quoteIdentifier($col), $columns));
        $quotedTable = $this->quoteIdentifier($table);

        return sprintf('SELECT %s FROM %s', $columnList, $quotedTable);
    }

    /**
     * Quote identifier for SQL safety.
     * 
     * Uses double quotes for PostgreSQL/standard SQL compatibility.
     * 
     * @param string $identifier Column or table name
     * @return string Quoted identifier
     */
    private function quoteIdentifier(string $identifier): string
    {
        // Remove any existing quotes and add double quotes
        $clean = str_replace('"', '', $identifier);
        return '"' . $clean . '"';
    }

    /**
     * Index dataset rows by primary key.
     * 
     * @param array<int, array<string, mixed>> $rows Raw query results
     * @param array<string> $primaryKey Primary key column(s)
     * @return array<string|int, array<string, mixed>> Indexed dataset
     */
    private function indexByPrimaryKey(array $rows, array $primaryKey): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $key = $this->buildPrimaryKeyValue($row, $primaryKey);
            $indexed[$key] = $row;
        }

        return $indexed;
    }

    /**
     * Build primary key value from row data.
     * 
     * For single-column keys, returns the value directly.
     * For composite keys, returns a concatenated string.
     * 
     * @param array<string, mixed> $row Row data
     * @param array<string> $primaryKey Primary key column(s)
     * @return string|int Primary key value
     */
    private function buildPrimaryKeyValue(array $row, array $primaryKey): string|int
    {
        if (count($primaryKey) === 1) {
            $column = $primaryKey[0];
            if (!isset($row[$column])) {
                throw new \RuntimeException("Primary key column '{$column}' not found in row");
            }
            return $row[$column];
        }

        // Composite key: concatenate values
        $values = [];
        foreach ($primaryKey as $column) {
            if (!isset($row[$column])) {
                throw new \RuntimeException("Primary key column '{$column}' not found in row");
            }
            $values[] = $row[$column];
        }

        return implode('|', $values);
    }
}
