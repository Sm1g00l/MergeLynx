<?php

namespace Tests\Unit\Infrastructure\Drivers;

use App\Infrastructure\Drivers\PostgresDatabaseDriver;
use InvalidArgumentException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * PostgresDatabaseDriver Unit Tests
 * 
 * Tests the PostgreSQL driver implementation focusing on:
 * - Read-only enforcement
 * - Query execution
 * - Error handling
 * - Deterministic behavior
 */
class PostgresDatabaseDriverTest extends TestCase
{
    private ?PostgresDatabaseDriver $driver = null;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Only run tests if PostgreSQL is available
        // This allows CI/CD to skip these tests if DB is not configured
        if (!$this->isPostgresAvailable()) {
            $this->markTestSkipped('PostgreSQL not available for testing');
        }

        $this->driver = new PostgresDatabaseDriver(
            host: $_ENV['DB_HOST'] ?? 'localhost',
            port: (int) ($_ENV['DB_PORT'] ?? 5432),
            database: 'laravel',  // Using Lando's default database name
            username: $_ENV['DB_USERNAME'] ?? 'postgres',
            password: $_ENV['DB_PASSWORD'] ?? ''
        );
    }

    public function test_constructor_creates_valid_connection(): void
    {
        $this->assertInstanceOf(PostgresDatabaseDriver::class, $this->driver);
    }

    public function test_get_database_name_returns_correct_name(): void
    {
        $databaseName = $this->driver->getDatabaseName();
        
        $this->assertIsString($databaseName);
        $this->assertEquals('laravel', $databaseName);
    }

    public function test_test_connection_returns_true_on_success(): void
    {
        $result = $this->driver->testConnection();
        
        $this->assertTrue($result);
    }

    public function test_query_executes_simple_select(): void
    {
        $result = $this->driver->query('SELECT 1 as number, \'test\' as text');
        
        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertEquals(['number' => 1, 'text' => 'test'], $result[0]);
    }

    public function test_query_returns_multiple_rows(): void
    {
        $query = 'SELECT * FROM (VALUES (1, \'a\'), (2, \'b\'), (3, \'c\')) AS t(id, name)';
        $result = $this->driver->query($query);
        
        $this->assertIsArray($result);
        $this->assertCount(3, $result);
        $this->assertEquals(['id' => 1, 'name' => 'a'], $result[0]);
        $this->assertEquals(['id' => 2, 'name' => 'b'], $result[1]);
        $this->assertEquals(['id' => 3, 'name' => 'c'], $result[2]);
    }

    public function test_query_with_parameters(): void
    {
        $query = 'SELECT :value as result';
        $result = $this->driver->query($query, ['value' => 42]);
        
        $this->assertCount(1, $result);
        $this->assertEquals(['result' => 42], $result[0]);
    }

    public function test_query_returns_empty_array_for_no_results(): void
    {
        $query = 'SELECT * FROM (VALUES (1)) AS t(id) WHERE id = 999';
        $result = $this->driver->query($query);
        
        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }

    public function test_query_throws_exception_for_insert(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('INSERT INTO users (name) VALUES (\'test\')');
    }

    public function test_query_throws_exception_for_update(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('UPDATE users SET name = \'test\'');
    }

    public function test_query_throws_exception_for_delete(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('DELETE FROM users WHERE id = 1');
    }

    public function test_query_throws_exception_for_drop(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('DROP TABLE users');
    }

    public function test_query_throws_exception_for_create(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('CREATE TABLE test (id INT)');
    }

    public function test_query_throws_exception_for_alter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('ALTER TABLE users ADD COLUMN test VARCHAR(255)');
    }

    public function test_query_throws_exception_for_truncate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Only SELECT queries are allowed');
        
        $this->driver->query('TRUNCATE TABLE users');
    }

    public function test_query_with_subquery_select_works(): void
    {
        $query = 'SELECT * FROM (SELECT 1 as id) as sub';
        $result = $this->driver->query($query);
        
        $this->assertCount(1, $result);
        $this->assertEquals(['id' => 1], $result[0]);
    }

    public function test_query_blocks_select_with_update_in_subquery(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('forbidden keyword: UPDATE');
        
        // Attempt to hide UPDATE in a SELECT
        $this->driver->query('SELECT * FROM users WHERE id = (UPDATE users SET name = \'test\')');
    }

    public function test_query_is_deterministic_with_same_input(): void
    {
        $query = 'SELECT * FROM (VALUES (1, \'a\'), (2, \'b\')) AS t(id, name) ORDER BY id';
        
        $result1 = $this->driver->query($query);
        $result2 = $this->driver->query($query);
        
        $this->assertEquals($result1, $result2);
    }

    /**
     * Check if PostgreSQL is available for testing
     */
    private function isPostgresAvailable(): bool
    {
        try {
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $_ENV['DB_HOST'] ?? 'localhost',
                (int) ($_ENV['DB_PORT'] ?? 5432),
                'laravel'  // Using Lando's default database name
            );

            $pdo = new PDO(
                $dsn,
                $_ENV['DB_USERNAME'] ?? 'postgres',
                $_ENV['DB_PASSWORD'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
