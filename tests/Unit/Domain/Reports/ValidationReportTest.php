<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reports;

use App\Domain\Comparison\ComparisonResult;
use App\Domain\Comparison\DatasetDefinition;
use App\Domain\Reports\ValidationReport;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * ValidationReport Unit Tests
 * 
 * Tests the immutable ValidationReport domain model.
 * Ensures proper construction, state queries, and factory methods.
 */
class ValidationReportTest extends TestCase
{
    private DatasetDefinition $sourceDataset;
    private DatasetDefinition $targetDataset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sourceDataset = new DatasetDefinition(
            name: 'Users Source',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'name'],
            sourceTable: 'users',
            targetTable: 'users',
        );

        $this->targetDataset = new DatasetDefinition(
            name: 'Users Target',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'name'],
            sourceTable: 'users',
            targetTable: 'users',
        );
    }

    public function test_constructs_with_required_parameters(): void
    {
        $result = ComparisonResult::perfect();
        $timestamp = new DateTimeImmutable('2026-01-06 12:00:00');

        $report = new ValidationReport(
            id: 'report-123',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: $timestamp,
        );

        $this->assertSame('report-123', $report->id);
        $this->assertSame($this->sourceDataset, $report->sourceDataset);
        $this->assertSame($this->targetDataset, $report->targetDataset);
        $this->assertSame($result, $report->result);
        $this->assertSame($timestamp, $report->executedAt);
        $this->assertEmpty($report->metadata);
    }

    public function test_constructs_with_metadata(): void
    {
        $result = ComparisonResult::perfect();
        $timestamp = new DateTimeImmutable();
        $metadata = [
            'environment' => 'production',
            'triggered_by' => 'user@example.com',
            'version' => '1.0.0',
        ];

        $report = new ValidationReport(
            id: 'report-456',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: $timestamp,
            metadata: $metadata,
        );

        $this->assertSame($metadata, $report->metadata);
    }

    public function test_passed_returns_true_when_no_discrepancies(): void
    {
        $result = ComparisonResult::perfect();
        $report = $this->createReport($result);

        $this->assertTrue($report->passed());
        $this->assertFalse($report->failed());
    }

    public function test_failed_returns_true_when_discrepancies_exist(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => ['id' => 1, 'name' => 'John']],
        );
        $report = $this->createReport($result);

        $this->assertFalse($report->passed());
        $this->assertTrue($report->failed());
    }

    public function test_get_total_discrepancies_returns_count(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => ['id' => 1], 2 => ['id' => 2]],
            extraRecords: [3 => ['id' => 3]],
            mismatchedRecords: [4 => ['name' => ['old' => 'John', 'new' => 'Jane']]],
        );
        $report = $this->createReport($result);

        $this->assertSame(4, $report->getTotalDiscrepancies());
    }

    public function test_create_factory_method_uses_current_timestamp(): void
    {
        $beforeCreate = new DateTimeImmutable();
        
        $report = ValidationReport::create(
            id: 'report-789',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
        );
        
        $afterCreate = new DateTimeImmutable();

        $this->assertSame('report-789', $report->id);
        $this->assertGreaterThanOrEqual($beforeCreate->getTimestamp(), $report->executedAt->getTimestamp());
        $this->assertLessThanOrEqual($afterCreate->getTimestamp(), $report->executedAt->getTimestamp());
    }

    public function test_create_factory_method_accepts_metadata(): void
    {
        $metadata = ['custom' => 'data'];

        $report = ValidationReport::create(
            id: 'report-999',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            metadata: $metadata,
        );

        $this->assertSame($metadata, $report->metadata);
    }

    public function test_is_immutable(): void
    {
        $result = ComparisonResult::perfect();
        $timestamp = new DateTimeImmutable('2026-01-06 10:00:00');
        $metadata = ['key' => 'value'];

        $report = new ValidationReport(
            id: 'report-immutable',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: $timestamp,
            metadata: $metadata,
        );

        // Attempting to modify metadata array doesn't affect report
        $metadata['key'] = 'modified';
        $this->assertSame('value', $report->metadata['key']);
    }

    public function test_different_result_states(): void
    {
        // Perfect match
        $perfectReport = $this->createReport(ComparisonResult::perfect());
        $this->assertTrue($perfectReport->passed());
        $this->assertSame(0, $perfectReport->getTotalDiscrepancies());

        // Missing records only
        $missingReport = $this->createReport(new ComparisonResult(
            missingRecords: [1 => ['id' => 1]],
        ));
        $this->assertTrue($missingReport->failed());
        $this->assertSame(1, $missingReport->getTotalDiscrepancies());

        // Multiple types of discrepancies
        $complexReport = $this->createReport(new ComparisonResult(
            missingRecords: [1 => ['id' => 1]],
            extraRecords: [2 => ['id' => 2]],
            mismatchedRecords: [3 => ['diff']],
            aggregateMismatches: ['count' => ['source' => 100, 'target' => 99]],
        ));
        $this->assertTrue($complexReport->failed());
        $this->assertSame(4, $complexReport->getTotalDiscrepancies());
    }

    private function createReport(ComparisonResult $result): ValidationReport
    {
        return new ValidationReport(
            id: 'test-report',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable(),
        );
    }
}
