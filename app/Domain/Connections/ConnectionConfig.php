<?php

declare(strict_types=1);

namespace App\Domain\Connections;

use InvalidArgumentException;

/**
 * Immutable value object representing database connection configuration.
 *
 * This object contains only connection metadata, NOT credentials.
 * Credentials must be injected separately at runtime for security reasons.
 *
 * Constraints:
 * - No Laravel dependencies
 * - No credential storage
 * - Immutable by design
 * - Pure domain representation
 */
final readonly class ConnectionConfig
{
    /**
     * @param DriverType $driver Database driver type
     * @param string $host Database host address
     * @param int $port Database port number
     * @param string $database Database name
     * @param string|null $name Optional human-readable connection name
     *
     * @throws InvalidArgumentException If any parameter is invalid
     */
    public function __construct(
        public DriverType $driver,
        public string $host,
        public int $port,
        public string $database,
        public ?string $name = null,
    ) {
        $this->validate();
    }

    /**
     * Validate connection configuration parameters.
     *
     * @throws InvalidArgumentException
     */
    private function validate(): void
    {
        if (empty($this->host)) {
            throw new InvalidArgumentException('Host cannot be empty');
        }

        if ($this->port < 1 || $this->port > 65535) {
            throw new InvalidArgumentException('Port must be between 1 and 65535');
        }

        if (empty($this->database)) {
            throw new InvalidArgumentException('Database name cannot be empty');
        }

        // SQLite uses file paths, so different validation rules apply
        if ($this->driver === DriverType::SQLITE) {
            // For SQLite, 'host' is not relevant and 'port' is ignored
            // We allow these to be set for consistency but don't validate them strictly
            return;
        }
    }

    /**
     * Get a descriptive identifier for this connection.
     */
    public function getIdentifier(): string
    {
        if ($this->name !== null) {
            return $this->name;
        }

        return sprintf(
            '%s://%s:%d/%s',
            $this->driver->value,
            $this->host,
            $this->port,
            $this->database
        );
    }

    /**
     * Create a connection config for PostgreSQL.
     */
    public static function postgresql(
        string $host,
        int $port,
        string $database,
        ?string $name = null
    ): self {
        return new self(
            driver: DriverType::POSTGRESQL,
            host: $host,
            port: $port,
            database: $database,
            name: $name
        );
    }

    /**
     * Create a connection config for MySQL.
     */
    public static function mysql(
        string $host,
        int $port,
        string $database,
        ?string $name = null
    ): self {
        return new self(
            driver: DriverType::MYSQL,
            host: $host,
            port: $port,
            database: $database,
            name: $name
        );
    }

    /**
     * Create a connection config for SQLite.
     */
    public static function sqlite(
        string $path,
        ?string $name = null
    ): self {
        return new self(
            driver: DriverType::SQLITE,
            host: 'localhost',
            port: 0,
            database: $path,
            name: $name
        );
    }
}
