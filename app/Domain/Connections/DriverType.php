<?php

declare(strict_types=1);

namespace App\Domain\Connections;

/**
 * Enumeration of supported database driver types.
 *
 * This enum defines the database systems that MergeLynx can connect to
 * for data validation purposes.
 */
enum DriverType: string
{
    case POSTGRESQL = 'postgresql';
    case MYSQL = 'mysql';
    case SQLITE = 'sqlite';

    /**
     * Get human-readable label for the driver type.
     */
    public function label(): string
    {
        return match ($this) {
            self::POSTGRESQL => 'PostgreSQL',
            self::MYSQL => 'MySQL',
            self::SQLITE => 'SQLite',
        };
    }

    /**
     * Get PDO DSN prefix for this driver type.
     */
    public function pdoPrefix(): string
    {
        return match ($this) {
            self::POSTGRESQL => 'pgsql',
            self::MYSQL => 'mysql',
            self::SQLITE => 'sqlite',
        };
    }
}
