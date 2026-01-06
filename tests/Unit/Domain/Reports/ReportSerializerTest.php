<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reports;

use App\Domain\Comparison\ComparisonResult;
use App\Domain\Comparison\DatasetDefinition;
use App\Domain\Reports\ReportSerializer;
use App\Domain\Reports\ValidationReport;
use DateTimeImmutable;
use JsonException;
use PHPUnit\Framework\TestCase;

/**
 * ReportSerializer Unit Tests
 * 
 * Tests JSON serialization of ValidationReport objects.
 * Ensures deterministic, human-readable, and machine-friendly output.
 */
class ReportSerializerTest extends TestCase
{
    private ReportSerializer $serializer;
    private DatasetDefinition $sourceDataset;
    private DatasetDefinition $targetDataset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serializer = new ReportSerializer();

        $this->sourceDataset = new DatasetDefinition(
            name: 'Source Users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'username'],
            sourceTable: 'users',
            targetTable: 'users',
        );

        $this->targetDataset = new DatasetDefinition(
            name: 'Target Users',
            primaryKey: ['id'],
            columnMappings: ['id' => 'id', 'name' => 'username'],
            sourceTable: 'users_new',
            targetTable: 'users_new',
        );
    }

    public function test_serializes_perfect_validation_to_json(): void
    {
        $report = new ValidationReport(
            id: 'report-perfect',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable('2026-01-06T12:00:00+00:00'),
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);
        $data = json_decode($json, true);

        $this->assertIsArray($data);
        $this->assertSame('report-perfect', $data['id']);
        $this->assertSame('2026-01-06T12:00:00+00:00', $data['executed_at']);
        $this->assertSame('passed', $data['status']);
        $this->assertEmpty($data['metadata']);
        $this->assertSame(0, $data['summary']['total_discrepancies']);
    }

    public function test_serializes_failed_validation_to_json(): void
    {
        $result = new ComparisonResult(
            missingRecords: [
                1 => ['id' => 1, 'name' => 'Alice'],
                2 => ['id' => 2, 'name' => 'Bob'],
            ],
            extraRecords: [
                3 => ['id' => 3, 'name' => 'Charlie'],
            ],
            mismatchedRecords: [
                4 => ['name' => ['source' => 'David', 'target' => 'Dave']],
            ],
            aggregateMismatches: [
                'count' => ['source' => 100, 'target' => 99],
            ],
        );

        $report = new ValidationReport(
            id: 'report-failed',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable('2026-01-06T14:30:00+00:00'),
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);
        $data = json_decode($json, true);

        $this->assertSame('failed', $data['status']);
        $this->assertSame(5, $data['summary']['total_discrepancies']); // 2 missing + 1 extra + 1 mismatched + 1 aggregate
        $this->assertSame(2, $data['summary']['missing_records']);
        $this->assertSame(1, $data['summary']['extra_records']);
        $this->assertSame(1, $data['summary']['mismatched_records']);
        $this->assertSame(1, $data['summary']['aggregate_mismatches']);
    }

    public function test_serializes_metadata(): void
    {
        $metadata = [
            'environment' => 'staging',
            'user' => 'admin@example.com',
            'version' => '2.1.0',
        ];

        $report = new ValidationReport(
            id: 'report-with-meta',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable(),
            metadata: $metadata,
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);
        $data = json_decode($json, true);

        $this->assertSame($metadata, $data['metadata']);
    }

    public function test_serializes_dataset_definitions(): void
    {
        $report = new ValidationReport(
            id: 'report-datasets',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable(),
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);
        $data = json_decode($json, true);

        // Source dataset
        $this->assertSame('Source Users', $data['source_dataset']['name']);
        $this->assertSame(['id'], $data['source_dataset']['primary_key']);
        $this->assertSame('users', $data['source_dataset']['source_table']);

        // Target dataset
        $this->assertSame('Target Users', $data['target_dataset']['name']);
        $this->assertSame(['id'], $data['target_dataset']['primary_key']);
        $this->assertSame('users_new', $data['target_dataset']['target_table']);
    }

    public function test_serializes_comparison_result_details(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => ['id' => 1, 'name' => 'Missing']],
            extraRecords: [2 => ['id' => 2, 'name' => 'Extra']],
            mismatchedRecords: [3 => ['name' => ['old' => 'A', 'new' => 'B']]],
            aggregateMismatches: ['sum' => ['source' => 1000, 'target' => 999]],
        );

        $report = new ValidationReport(
            id: 'report-details',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable(),
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);
        $data = json_decode($json, true);

        $this->assertArrayHasKey('results', $data);
        $this->assertSame([1 => ['id' => 1, 'name' => 'Missing']], $data['results']['missing_records']);
        $this->assertSame([2 => ['id' => 2, 'name' => 'Extra']], $data['results']['extra_records']);
        $this->assertArrayHasKey('mismatched_records', $data['results']);
        $this->assertArrayHasKey('aggregate_mismatches', $data['results']);
    }

    public function test_pretty_print_formats_json(): void
    {
        $report = new ValidationReport(
            id: 'report-pretty',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable(),
        );

        $pretty = $this->serializer->toJson($report, prettyPrint: true);
        $compact = $this->serializer->toJson($report, prettyPrint: false);

        // Pretty print should have newlines and indentation
        $this->assertStringContainsString("\n", $pretty);
        $this->assertStringContainsString('    ', $pretty);

        // Compact should not
        $this->assertStringNotContainsString("\n    ", $compact);

        // Both should decode to same data
        $this->assertSame(
            json_decode($pretty, true),
            json_decode($compact, true)
        );
    }

    public function test_to_array_returns_correct_structure(): void
    {
        $report = new ValidationReport(
            id: 'report-array',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable('2026-01-06T10:00:00+00:00'),
        );

        $array = $this->serializer->toArray($report);

        $this->assertIsArray($array);
        $this->assertArrayHasKey('id', $array);
        $this->assertArrayHasKey('executed_at', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('metadata', $array);
        $this->assertArrayHasKey('source_dataset', $array);
        $this->assertArrayHasKey('target_dataset', $array);
        $this->assertArrayHasKey('results', $array);
        $this->assertArrayHasKey('summary', $array);
    }

    public function test_json_is_deterministic(): void
    {
        $report = new ValidationReport(
            id: 'report-deterministic',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable('2026-01-06T15:00:00+00:00'),
        );

        $json1 = $this->serializer->toJson($report, prettyPrint: false);
        $json2 = $this->serializer->toJson($report, prettyPrint: false);

        // Same input should produce identical output
        $this->assertSame($json1, $json2);
    }

    public function test_handles_unicode_correctly(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => ['id' => 1, 'name' => 'João']],
        );

        $report = new ValidationReport(
            id: 'report-unicode',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable(),
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);

        // Should contain unescaped Unicode
        $this->assertStringContainsString('João', $json);
        $this->assertStringNotContainsString('\u', $json);
    }

    public function test_handles_slashes_correctly(): void
    {
        $metadata = ['url' => 'https://example.com/path'];

        $report = new ValidationReport(
            id: 'report-slashes',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: ComparisonResult::perfect(),
            executedAt: new DateTimeImmutable(),
            metadata: $metadata,
        );

        $json = $this->serializer->toJson($report, prettyPrint: false);

        // Should not escape slashes
        $this->assertStringContainsString('https://example.com/path', $json);
        $this->assertStringNotContainsString('\/', $json);
    }

    public function test_from_json_throws_not_implemented_exception(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Report deserialization is not implemented');

        $this->serializer->fromJson('{}');
    }

    public function test_summary_counts_are_accurate(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => [], 2 => [], 3 => []],
            extraRecords: [4 => [], 5 => []],
            mismatchedRecords: [6 => []],
            aggregateMismatches: ['count' => [], 'sum' => []],
        );

        $report = new ValidationReport(
            id: 'report-summary',
            sourceDataset: $this->sourceDataset,
            targetDataset: $this->targetDataset,
            result: $result,
            executedAt: new DateTimeImmutable(),
        );

        $array = $this->serializer->toArray($report);

        $this->assertSame(8, $array['summary']['total_discrepancies']); // 3 missing + 2 extra + 1 mismatched + 2 aggregate
        $this->assertSame(3, $array['summary']['missing_records']);
        $this->assertSame(2, $array['summary']['extra_records']);
        $this->assertSame(1, $array['summary']['mismatched_records']);
        $this->assertSame(2, $array['summary']['aggregate_mismatches']);
    }
}
