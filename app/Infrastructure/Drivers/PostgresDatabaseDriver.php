<?php

namespace App\Infrastructure\Drivers;

use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * PostgreSQL Database Driver
 * 
 * PDO-based implementation for PostgreSQL connections.
 * Read-only, prepared statements only, deterministic output.
 */
class PostgresDatabaseDriver implements DatabaseDriver
{
    private PDO $pdo;
    private string $databaseName;

    /**
     * @param string $host
     * @param int $port
     * @param string $database
     * @param string $username
     * @param string $password
     * @throws PDOException If connection fails
     */
    public function __construct(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password
    ) {
        $this->databaseName = $database;
        
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $host,
            $port,
            $database
        );

        $this->pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /**
     * Execute a SELECT query and return normalized results
     *
     * @param string $query SQL SELECT query with placeholders
     * @param array<string, mixed> $params Query parameters for prepared statement
     * @return array<int, array<string, mixed>> Array of rows with string keys
     * @throws PDOException If query fails
     * @throws InvalidArgumentException If query is not a SELECT statement
     */
    public function query(string $query, array $params = []): array
    {
        $this->assertSelectQuery($query);

        $statement = $this->pdo->prepare($query);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /**
     * Test the database connection
     *
     * @return bool True if connection is successful
     */
    public function testConnection(): bool
    {
        try {
            $statement = $this->pdo->query('SELECT 1');
            return $statement !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Get the database name currently connected to
     *
     * @return string
     */
    public function getDatabaseName(): string
    {
        return $this->databaseName;
    }

    /**
     * Ensure the query is a SELECT statement (read-only enforcement)
     *
     * @param string $query
     * @throws InvalidArgumentException
     */
    private function assertSelectQuery(string $query): void
    {
        $trimmedQuery = trim($query);
        $upperQuery = strtoupper($trimmedQuery);

        if (!str_starts_with($upperQuery, 'SELECT')) {
            throw new InvalidArgumentException(
                'Only SELECT queries are allowed. Read-only driver.'
            );
        }

        // Additional safety: check for common write operations
        $forbidden = ['INSERT', 'UPDATE', 'DELETE', 'DROP', 'CREATE', 'ALTER', 'TRUNCATE'];
        foreach ($forbidden as $keyword) {
            if (str_contains($upperQuery, $keyword)) {
                throw new InvalidArgumentException(
                    sprintf('Query contains forbidden keyword: %s', $keyword)
                );
            }
        }
    }
}
