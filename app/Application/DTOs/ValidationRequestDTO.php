<?php

declare(strict_types=1);

namespace App\Application\DTOs;

use App\Domain\Comparison\DatasetDefinition;
use App\Domain\Connections\ConnectionConfig;
use App\Domain\Connections\DriverType;
use InvalidArgumentException;

/**
 * Data Transfer Object for validation requests.
 * 
 * This DTO bridges the HTTP layer and the Application layer,
 * transforming HTTP input into domain objects.
 * 
 * Responsibilities:
 * - Hold request data in a type-safe structure
 * - Validate input data
 * - Convert to domain objects
 * 
 * Constraints:
 * - No Eloquent models
 * - No framework-specific logic
 * - Immutable by design
 * - No business logic (only structural validation)
 */
final readonly class ValidationRequestDTO
{
    /**
     * @param array<string, mixed> $sourceConnection Source database connection config
     * @param array<string, mixed> $targetConnection Target database connection config
     * @param array<string, mixed> $datasetDefinition Dataset definition
     * 
     * @throws InvalidArgumentException If any parameter is invalid
     */
    public function __construct(
        public array $sourceConnection,
        public array $targetConnection,
        public array $datasetDefinition,
    ) {
        $this->validate();
    }

    /**
     * Create DTO from HTTP request array.
     * 
     * @param array<string, mixed> $data Request data
     * @return self
     * @throws InvalidArgumentException If data is invalid
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sourceConnection: $data['source_connection'] ?? [],
            targetConnection: $data['target_connection'] ?? [],
            datasetDefinition: $data['dataset_definition'] ?? [],
        );
    }

    /**
     * Validate request data structure.
     * 
     * @throws InvalidArgumentException
     */
    private function validate(): void
    {
        $this->validateConnection($this->sourceConnection, 'source_connection');
        $this->validateConnection($this->targetConnection, 'target_connection');
        $this->validateDatasetDefinition();
    }

    /**
     * Validate connection configuration structure.
     * 
     * @param array<string, mixed> $connection Connection data
     * @param string $field Field name for error messages
     * @throws InvalidArgumentException
     */
    private function validateConnection(array $connection, string $field): void
    {
        $required = ['driver', 'host', 'port', 'database', 'username', 'password'];

        foreach ($required as $key) {
            if (!array_key_exists($key, $connection)) {
                throw new InvalidArgumentException(
                    sprintf('%s is missing required field: %s', $field, $key)
                );
            }
        }

        if (!is_string($connection['driver']) || empty($connection['driver'])) {
            throw new InvalidArgumentException("{$field}.driver must be a non-empty string");
        }

        if (!is_string($connection['host']) || empty($connection['host'])) {
            throw new InvalidArgumentException("{$field}.host must be a non-empty string");
        }

        if (!is_int($connection['port']) && !is_numeric($connection['port'])) {
            throw new InvalidArgumentException("{$field}.port must be a valid integer");
        }

        if (!is_string($connection['database']) || empty($connection['database'])) {
            throw new InvalidArgumentException("{$field}.database must be a non-empty string");
        }

        if (!is_string($connection['username'])) {
            throw new InvalidArgumentException("{$field}.username must be a string");
        }

        if (!is_string($connection['password'])) {
            throw new InvalidArgumentException("{$field}.password must be a string");
        }
    }

    /**
     * Validate dataset definition structure.
     * 
     * @throws InvalidArgumentException
     */
    private function validateDatasetDefinition(): void
    {
        $required = ['name', 'primary_key', 'column_mappings'];

        foreach ($required as $key) {
            if (!array_key_exists($key, $this->datasetDefinition)) {
                throw new InvalidArgumentException(
                    sprintf('dataset_definition is missing required field: %s', $key)
                );
            }
        }

        if (!is_string($this->datasetDefinition['name']) || empty($this->datasetDefinition['name'])) {
            throw new InvalidArgumentException('dataset_definition.name must be a non-empty string');
        }

        if (!is_array($this->datasetDefinition['primary_key']) || empty($this->datasetDefinition['primary_key'])) {
            throw new InvalidArgumentException('dataset_definition.primary_key must be a non-empty array');
        }

        if (!is_array($this->datasetDefinition['column_mappings']) || empty($this->datasetDefinition['column_mappings'])) {
            throw new InvalidArgumentException('dataset_definition.column_mappings must be a non-empty array');
        }
    }

    /**
     * Get source connection credentials.
     * 
     * @return array{username: string, password: string}
     */
    public function getSourceCredentials(): array
    {
        return [
            'username' => $this->sourceConnection['username'],
            'password' => $this->sourceConnection['password'],
        ];
    }

    /**
     * Get target connection credentials.
     * 
     * @return array{username: string, password: string}
     */
    public function getTargetCredentials(): array
    {
        return [
            'username' => $this->targetConnection['username'],
            'password' => $this->targetConnection['password'],
        ];
    }

    /**
     * Convert to domain ConnectionConfig for source.
     * 
     * @return ConnectionConfig
     */
    public function toSourceConnectionConfig(): ConnectionConfig
    {
        return new ConnectionConfig(
            driver: DriverType::from($this->sourceConnection['driver']),
            host: $this->sourceConnection['host'],
            port: (int) $this->sourceConnection['port'],
            database: $this->sourceConnection['database'],
            name: $this->sourceConnection['name'] ?? 'source',
        );
    }

    /**
     * Convert to domain ConnectionConfig for target.
     * 
     * @return ConnectionConfig
     */
    public function toTargetConnectionConfig(): ConnectionConfig
    {
        return new ConnectionConfig(
            driver: DriverType::from($this->targetConnection['driver']),
            host: $this->targetConnection['host'],
            port: (int) $this->targetConnection['port'],
            database: $this->targetConnection['database'],
            name: $this->targetConnection['name'] ?? 'target',
        );
    }

    /**
     * Convert to domain DatasetDefinition.
     * 
     * @return DatasetDefinition
     */
    public function toDatasetDefinition(): DatasetDefinition
    {
        return new DatasetDefinition(
            name: $this->datasetDefinition['name'],
            primaryKey: $this->datasetDefinition['primary_key'],
            columnMappings: $this->datasetDefinition['column_mappings'],
            sourceTable: $this->datasetDefinition['source_table'] ?? null,
            targetTable: $this->datasetDefinition['target_table'] ?? null,
            sourceQuery: $this->datasetDefinition['source_query'] ?? null,
            targetQuery: $this->datasetDefinition['target_query'] ?? null,
        );
    }
}
