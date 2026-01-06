<?php

declare(strict_types=1);

namespace Tests\Unit\Application\DTOs;

use App\Application\DTOs\ValidationRequestDTO;
use App\Domain\Comparison\DatasetDefinition;
use App\Domain\Connections\ConnectionConfig;
use App\Domain\Connections\DriverType;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ValidationRequestDTO
 * 
 * These tests verify:
 * - DTO construction and validation
 * - Data structure validation
 * - Conversion to domain objects
 * - Error handling for invalid input
 */
final class ValidationRequestDTOTest extends TestCase
{
    private array $validSourceConnection;
    private array $validTargetConnection;
    private array $validDatasetDefinition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validSourceConnection = [
            'driver' => 'postgresql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'source_db',
            'username' => 'user',
            'password' => 'pass',
            'name' => 'Legacy System',
        ];

        $this->validTargetConnection = [
            'driver' => 'mysql',
            'host' => 'localhost',
            'port' => 3306,
            'database' => 'target_db',
            'username' => 'user',
            'password' => 'pass',
            'name' => 'New System',
        ];

        $this->validDatasetDefinition = [
            'name' => 'users',
            'primary_key' => ['id'],
            'column_mappings' => [
                'id' => 'user_id',
                'name' => 'full_name',
            ],
            'source_table' => 'users',
            'target_table' => 'app_users',
        ];
    }

    /** @test */
    public function it_creates_dto_from_valid_data(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $this->assertInstanceOf(ValidationRequestDTO::class, $dto);
        $this->assertEquals($this->validSourceConnection, $dto->sourceConnection);
        $this->assertEquals($this->validTargetConnection, $dto->targetConnection);
        $this->assertEquals($this->validDatasetDefinition, $dto->datasetDefinition);
    }

    /** @test */
    public function it_creates_dto_from_array(): void
    {
        $data = [
            'source_connection' => $this->validSourceConnection,
            'target_connection' => $this->validTargetConnection,
            'dataset_definition' => $this->validDatasetDefinition,
        ];

        $dto = ValidationRequestDTO::fromArray($data);

        $this->assertInstanceOf(ValidationRequestDTO::class, $dto);
        $this->assertEquals($this->validSourceConnection, $dto->sourceConnection);
    }

    /** @test */
    public function it_throws_exception_when_source_connection_is_missing_required_fields(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('source_connection is missing required field: driver');

        $invalidConnection = [];

        new ValidationRequestDTO(
            sourceConnection: $invalidConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );
    }

    /** @test */
    public function it_throws_exception_when_target_connection_is_missing_required_fields(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('target_connection is missing required field: host');

        $invalidConnection = [
            'driver' => 'postgresql',
        ];

        new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $invalidConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );
    }

    /** @test */
    public function it_throws_exception_when_dataset_definition_is_missing_required_fields(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('dataset_definition is missing required field: name');

        $invalidDataset = [];

        new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $invalidDataset,
        );
    }

    /** @test */
    public function it_validates_driver_is_non_empty_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('source_connection.driver must be a non-empty string');

        $invalidConnection = $this->validSourceConnection;
        $invalidConnection['driver'] = '';

        new ValidationRequestDTO(
            sourceConnection: $invalidConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );
    }

    /** @test */
    public function it_validates_port_is_numeric(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('source_connection.port must be a valid integer');

        $invalidConnection = $this->validSourceConnection;
        $invalidConnection['port'] = 'not-a-number';

        new ValidationRequestDTO(
            sourceConnection: $invalidConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );
    }

    /** @test */
    public function it_validates_primary_key_is_non_empty_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('dataset_definition.primary_key must be a non-empty array');

        $invalidDataset = $this->validDatasetDefinition;
        $invalidDataset['primary_key'] = [];

        new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $invalidDataset,
        );
    }

    /** @test */
    public function it_converts_to_source_connection_config(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $config = $dto->toSourceConnectionConfig();

        $this->assertInstanceOf(ConnectionConfig::class, $config);
        $this->assertEquals(DriverType::POSTGRESQL, $config->driver);
        $this->assertEquals('localhost', $config->host);
        $this->assertEquals(5432, $config->port);
        $this->assertEquals('source_db', $config->database);
        $this->assertEquals('Legacy System', $config->name);
    }

    /** @test */
    public function it_converts_to_target_connection_config(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $config = $dto->toTargetConnectionConfig();

        $this->assertInstanceOf(ConnectionConfig::class, $config);
        $this->assertEquals(DriverType::MYSQL, $config->driver);
        $this->assertEquals('localhost', $config->host);
        $this->assertEquals(3306, $config->port);
        $this->assertEquals('target_db', $config->database);
        $this->assertEquals('New System', $config->name);
    }

    /** @test */
    public function it_converts_to_dataset_definition(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $definition = $dto->toDatasetDefinition();

        $this->assertInstanceOf(DatasetDefinition::class, $definition);
        $this->assertEquals('users', $definition->name);
        $this->assertEquals(['id'], $definition->primaryKey);
        $this->assertEquals([
            'id' => 'user_id',
            'name' => 'full_name',
        ], $definition->columnMappings);
        $this->assertEquals('users', $definition->sourceTable);
        $this->assertEquals('app_users', $definition->targetTable);
    }

    /** @test */
    public function it_extracts_source_credentials(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $credentials = $dto->getSourceCredentials();

        $this->assertEquals([
            'username' => 'user',
            'password' => 'pass',
        ], $credentials);
    }

    /** @test */
    public function it_extracts_target_credentials(): void
    {
        $dto = new ValidationRequestDTO(
            sourceConnection: $this->validSourceConnection,
            targetConnection: $this->validTargetConnection,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $credentials = $dto->getTargetCredentials();

        $this->assertEquals([
            'username' => 'user',
            'password' => 'pass',
        ], $credentials);
    }

    /** @test */
    public function it_uses_default_connection_name_when_not_provided(): void
    {
        $sourceWithoutName = $this->validSourceConnection;
        unset($sourceWithoutName['name']);

        $targetWithoutName = $this->validTargetConnection;
        unset($targetWithoutName['name']);

        $dto = new ValidationRequestDTO(
            sourceConnection: $sourceWithoutName,
            targetConnection: $targetWithoutName,
            datasetDefinition: $this->validDatasetDefinition,
        );

        $sourceConfig = $dto->toSourceConnectionConfig();
        $targetConfig = $dto->toTargetConnectionConfig();

        $this->assertEquals('source', $sourceConfig->name);
        $this->assertEquals('target', $targetConfig->name);
    }
}
