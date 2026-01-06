<?php

namespace App\Infrastructure\Drivers;

/**
 * DatabaseDriver Contract
 * 
 * Defines the interface for database connections in the infrastructure layer.
 * All implementations must be:
 * - Read-only (SELECT queries only)
 * - PDO-based
 * - Return normalized array output
 * - Thread-safe and deterministic
 */
interface DatabaseDriver
{
    /**
     * Execute a SELECT query and return normalized results
     *
     * @param string $query SQL SELECT query with placeholders
     * @param array<string, mixed> $params Query parameters for prepared statement
     * @return array<int, array<string, mixed>> Array of rows with string keys
     * @throws \PDOException If query fails
     * @throws \InvalidArgumentException If query is not a SELECT statement
     */
    public function query(string $query, array $params = []): array;

    /**
     * Test the database connection
     *
     * @return bool True if connection is successful
     */
    public function testConnection(): bool;

    /**
     * Get the database name currently connected to
     *
     * @return string
     */
    public function getDatabaseName(): string;
}
