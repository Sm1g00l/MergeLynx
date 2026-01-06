<?php

declare(strict_types=1);

namespace App\Infrastructure\Factories;

use App\Domain\Connections\ConnectionConfig;
use App\Domain\Connections\DriverType;
use App\Infrastructure\Drivers\DatabaseDriver;
use App\Infrastructure\Drivers\PostgresDatabaseDriver;
use InvalidArgumentException;

/**
 * DriverFactory
 * 
 * Factory for creating database driver instances.
 * 
 * Responsibilities:
 * - Instantiate appropriate driver based on driver type
 * - Inject credentials securely
 * - Return configured driver instances
 * 
 * Constraints:
 * - No credential storage
 * - No connection pooling (single instance per call)
 * - Thread-safe factory methods
 */
final class DriverFactory
{
    /**
     * Create a database driver from connection config and credentials.
     * 
     * @param ConnectionConfig $config Connection configuration
     * @param string $username Database username
     * @param string $password Database password
     * @return DatabaseDriver Configured database driver
     * @throws InvalidArgumentException If driver type is not supported
     */
    public static function create(ConnectionConfig $config, string $username, string $password): DatabaseDriver
    {
        return match ($config->driver) {
            DriverType::POSTGRESQL => new PostgresDatabaseDriver(
                host: $config->host,
                port: $config->port,
                database: $config->database,
                username: $username,
                password: $password,
            ),
            DriverType::MYSQL => throw new InvalidArgumentException(
                'MySQL driver not yet implemented (coming soon)'
            ),
            DriverType::SQLITE => throw new InvalidArgumentException(
                'SQLite driver not yet implemented (coming soon)'
            ),
        };
    }

    /**
     * Create a PostgreSQL driver directly.
     * 
     * Convenience method for PostgreSQL connections.
     * 
     * @param string $host Database host
     * @param int $port Database port
     * @param string $database Database name
     * @param string $username Database username
     * @param string $password Database password
     * @return DatabaseDriver Configured PostgreSQL driver
     */
    public static function postgresql(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password
    ): DatabaseDriver {
        return new PostgresDatabaseDriver(
            host: $host,
            port: $port,
            database: $database,
            username: $username,
            password: $password,
        );
    }
}
