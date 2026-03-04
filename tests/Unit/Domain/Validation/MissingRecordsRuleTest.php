<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Validation;

use App\Domain\Comparison\ComparisonResult;
use App\Domain\Validation\MissingRecordsRule;
use PHPUnit\Framework\TestCase;

/**
 * MissingRecordsRule Unit Tests
 * 
 * Tests for the rule that identifies records present in source but missing in target.
 */
class MissingRecordsRuleTest extends TestCase
{
    private MissingRecordsRule $rule;

    protected function setUp(): void
    {
        $this->rule = new MissingRecordsRule();
    }

    public function test_implements_validation_rule_interface(): void
    {
        $this->assertInstanceOf(\App\Domain\Validation\ValidationRule::class, $this->rule);
    }

    public function test_returns_perfect_match_when_datasets_are_identical(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertFalse($result->hasDiscrepancies());
        $this->assertEmpty($result->missingRecords);
    }

    public function test_detects_single_missing_record(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(1, $result->missingRecords);
        $this->assertArrayHasKey(2, $result->missingRecords);
        $this->assertEquals(['id' => 2, 'name' => 'Bob'], $result->missingRecords[2]);
    }

    public function test_detects_multiple_missing_records(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
            3 => ['id' => 3, 'name' => 'Charlie'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(2, $result->missingRecords);
        $this->assertArrayHasKey(2, $result->missingRecords);
        $this->assertArrayHasKey(3, $result->missingRecords);
    }

    public function test_does_not_mark_record_missing_when_key_exists_with_different_value(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice Source'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice Target'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        // MissingRecordsRule is key-based only; value mismatches are other rules' concern.
        $this->assertFalse($result->hasDiscrepancies());
        $this->assertEmpty($result->missingRecords);
    }

    public function test_returns_perfect_when_source_is_empty(): void
    {
        $sourceDataset = [];
        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertFalse($result->hasDiscrepancies());
        $this->assertEmpty($result->missingRecords);
    }

    public function test_detects_all_records_missing_when_target_is_empty(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(2, $result->missingRecords);
    }

    public function test_works_with_string_keys(): void
    {
        $sourceDataset = [
            'uuid-1' => ['id' => 'uuid-1', 'name' => 'Alice'],
            'uuid-2' => ['id' => 'uuid-2', 'name' => 'Bob'],
        ];

        $targetDataset = [
            'uuid-1' => ['id' => 'uuid-1', 'name' => 'Alice'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(1, $result->missingRecords);
        $this->assertArrayHasKey('uuid-2', $result->missingRecords);
    }

    public function test_is_deterministic(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        // Run multiple times
        $result1 = $this->rule->validate($sourceDataset, $targetDataset);
        $result2 = $this->rule->validate($sourceDataset, $targetDataset);
        $result3 = $this->rule->validate($sourceDataset, $targetDataset);

        // Results should be identical
        $this->assertEquals($result1->missingRecords, $result2->missingRecords);
        $this->assertEquals($result2->missingRecords, $result3->missingRecords);
    }

    public function test_preserves_sparse_and_composite_like_keys(): void
    {
        $sourceDataset = [
            10 => ['id' => 10, 'name' => 'Ten'],
            42 => ['id' => 42, 'name' => 'Forty Two'],
            'tenant-a|1001' => ['id' => 1001, 'tenant' => 'a'],
        ];

        $targetDataset = [
            10 => ['id' => 10, 'name' => 'Ten'],
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertCount(2, $result->missingRecords);
        $this->assertArrayHasKey(42, $result->missingRecords);
        $this->assertArrayHasKey('tenant-a|1001', $result->missingRecords);
    }

    public function test_does_not_mutate_input_datasets(): void
    {
        $sourceDataset = [
            1 => ['id' => 1, 'payload' => ['name' => 'Alice', 'active' => true]],
            2 => ['id' => 2, 'payload' => ['name' => 'Bob', 'active' => false]],
        ];
        $targetDataset = [
            1 => ['id' => 1, 'payload' => ['name' => 'Alice', 'active' => true]],
        ];

        $sourceBefore = $sourceDataset;
        $targetBefore = $targetDataset;

        $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertSame($sourceBefore, $sourceDataset);
        $this->assertSame($targetBefore, $targetDataset);
    }

    public function test_handles_large_datasets(): void
    {
        // Simulate large dataset
        $sourceDataset = [];
        $targetDataset = [];

        // Create 10,000 records in source
        for ($i = 1; $i <= 10000; $i++) {
            $sourceDataset[$i] = ['id' => $i, 'value' => "value_$i"];
        }

        // Target only has first 5,000 records
        for ($i = 1; $i <= 5000; $i++) {
            $targetDataset[$i] = ['id' => $i, 'value' => "value_$i"];
        }

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(5000, $result->missingRecords);
    }

    public function test_does_not_check_extra_records(): void
    {
        // This rule only checks for missing records, not extra ones
        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'], // Extra record
        ];

        $result = $this->rule->validate($sourceDataset, $targetDataset);

        // Should not report any discrepancies for extra records
        $this->assertFalse($result->hasDiscrepancies());
        $this->assertEmpty($result->extraRecords);
    }

    public function test_get_name_returns_readable_string(): void
    {
        $name = $this->rule->getName();

        $this->assertIsString($name);
        $this->assertNotEmpty($name);
        $this->assertEquals('Missing Records Detection', $name);
    }
}
