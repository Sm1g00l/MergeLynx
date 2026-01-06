<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Services;

use App\Domain\Comparison\DatasetDefinition;
use App\Infrastructure\Drivers\DatabaseDriver;
use App\Infrastructure\Services\DatasetLoader;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for DatasetLoader
 */
final class DatasetLoaderTest extends TestCase
{
    private DatasetLoader $loader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loader = new DatasetLoader();
    }

    /** @test */
    public function it_loads_dataset_from_table(): void
    {
        // Mock driver
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->expects($this->once())
            ->method('query')
            ->with($this->stringContains('SELECT'))
            ->willReturn([
                ['id' => 1, 'name' => 'Alice'],
                ['id' => 2, 'name' => 'Bob'],
            ]);

        // Dataset definition
        $definition = new DatasetDefinition(
            name: 'users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'name'],
            sourceTable: 'users',
            targetTable: 'users',
        );

        // Load dataset
        $result = $this->loader->load($driver, $definition, isSource: true);

        // Verify indexed by primary key
        $this->assertArrayHasKey(1, $result);
        $this->assertArrayHasKey(2, $result);
        $this->assertEquals('Alice', $result[1]['name']);
        $this->assertEquals('Bob', $result[2]['name']);
    }

    /** @test */
    public function it_loads_dataset_from_custom_query(): void
    {
        // Mock driver
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->expects($this->once())
            ->method('query')
            ->with('SELECT id, name FROM active_users')
            ->willReturn([
                ['id' => 10, 'name' => 'Charlie'],
            ]);

        // Dataset definition with custom query
        $definition = new DatasetDefinition(
            name: 'active_users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'name'],
            sourceQuery: 'SELECT id, name FROM active_users',
            targetTable: 'users',
        );

        // Load dataset
        $result = $this->loader->load($driver, $definition, isSource: true);

        // Verify
        $this->assertCount(1, $result);
        $this->assertArrayHasKey(10, $result);
    }

    /** @test */
    public function it_handles_composite_primary_keys(): void
    {
        // Mock driver
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->method('query')
            ->willReturn([
                ['tenant_id' => 1, 'user_id' => 100, 'name' => 'Alice'],
                ['tenant_id' => 1, 'user_id' => 101, 'name' => 'Bob'],
                ['tenant_id' => 2, 'user_id' => 100, 'name' => 'Charlie'],
            ]);

        // Dataset definition with composite key
        $definition = new DatasetDefinition(
            name: 'tenant_users',
            primaryKey: ['tenant_id', 'user_id'],
            columnMappings: [
                'tenant_id' => 'tenant_id',
                'user_id' => 'user_id',
                'name' => 'name',
            ],
            sourceTable: 'users',
            targetTable: 'users',
        );

        // Load dataset
        $result = $this->loader->load($driver, $definition, isSource: true);

        // Verify composite keys
        $this->assertArrayHasKey('1|100', $result);
        $this->assertArrayHasKey('1|101', $result);
        $this->assertArrayHasKey('2|100', $result);
        $this->assertEquals('Alice', $result['1|100']['name']);
    }

    /** @test */
    public function it_returns_empty_array_for_empty_dataset(): void
    {
        // Mock driver returning empty result
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->method('query')->willReturn([]);

        $definition = new DatasetDefinition(
            name: 'empty',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id'],
            sourceTable: 'empty_table',
            targetTable: 'empty_table',
        );

        $result = $this->loader->load($driver, $definition, isSource: true);

        $this->assertEmpty($result);
        $this->assertIsArray($result);
    }

    /** @test */
    public function it_throws_exception_when_primary_key_column_missing(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Primary key column 'id' not found in row");

        // Mock driver returning row without primary key
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->method('query')->willReturn([
            ['name' => 'Alice'], // Missing 'id'
        ]);

        $definition = new DatasetDefinition(
            name: 'users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'name'],
            sourceTable: 'users',
            targetTable: 'users',
        );

        $this->loader->load($driver, $definition, isSource: true);
    }

    /** @test */
    public function it_uses_source_table_when_is_source_true(): void
    {
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->expects($this->once())
            ->method('query')
            ->with($this->stringContains('source_users'))
            ->willReturn([]);

        $definition = new DatasetDefinition(
            name: 'users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id'],
            sourceTable: 'source_users',
            targetTable: 'target_users',
        );

        $this->loader->load($driver, $definition, isSource: true);
    }

    /** @test */
    public function it_uses_target_table_when_is_source_false(): void
    {
        $driver = $this->createMock(DatabaseDriver::class);
        $driver->expects($this->once())
            ->method('query')
            ->with($this->stringContains('target_users'))
            ->willReturn([]);

        $definition = new DatasetDefinition(
            name: 'users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id'],
            sourceTable: 'source_users',
            targetTable: 'target_users',
        );

        $this->loader->load($driver, $definition, isSource: false);
    }
}
