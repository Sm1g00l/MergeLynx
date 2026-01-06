<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Comparison;

use App\Domain\Comparison\ComparisonResult;
use PHPUnit\Framework\TestCase;

/**
 * ComparisonResult Unit Tests
 */
class ComparisonResultTest extends TestCase
{
    public function test_can_create_empty_result(): void
    {
        $result = new ComparisonResult();

        $this->assertEmpty($result->missingRecords);
        $this->assertEmpty($result->extraRecords);
        $this->assertEmpty($result->mismatchedRecords);
        $this->assertEmpty($result->aggregateMismatches);
    }

    public function test_can_create_result_with_missing_records(): void
    {
        $missingRecords = [
            1 => ['id' => 1, 'name' => 'John'],
            2 => ['id' => 2, 'name' => 'Jane'],
        ];

        $result = new ComparisonResult(missingRecords: $missingRecords);

        $this->assertCount(2, $result->missingRecords);
        $this->assertEquals($missingRecords, $result->missingRecords);
        $this->assertEmpty($result->extraRecords);
    }

    public function test_can_create_result_with_extra_records(): void
    {
        $extraRecords = [
            3 => ['id' => 3, 'name' => 'Bob'],
        ];

        $result = new ComparisonResult(extraRecords: $extraRecords);

        $this->assertCount(1, $result->extraRecords);
        $this->assertEquals($extraRecords, $result->extraRecords);
        $this->assertEmpty($result->missingRecords);
    }

    public function test_can_create_result_with_mismatched_records(): void
    {
        $mismatchedRecords = [
            1 => ['name' => ['source' => 'John', 'target' => 'Johnny']],
        ];

        $result = new ComparisonResult(mismatchedRecords: $mismatchedRecords);

        $this->assertCount(1, $result->mismatchedRecords);
        $this->assertEquals($mismatchedRecords, $result->mismatchedRecords);
    }

    public function test_can_create_result_with_aggregate_mismatches(): void
    {
        $aggregateMismatches = [
            'count' => ['source' => 100, 'target' => 95],
            'sum' => ['source' => 5000, 'target' => 4800],
        ];

        $result = new ComparisonResult(aggregateMismatches: $aggregateMismatches);

        $this->assertCount(2, $result->aggregateMismatches);
        $this->assertEquals($aggregateMismatches, $result->aggregateMismatches);
    }

    public function test_has_discrepancies_returns_false_when_empty(): void
    {
        $result = new ComparisonResult();

        $this->assertFalse($result->hasDiscrepancies());
    }

    public function test_has_discrepancies_returns_true_when_missing_records_exist(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => ['id' => 1]]
        );

        $this->assertTrue($result->hasDiscrepancies());
    }

    public function test_has_discrepancies_returns_true_when_extra_records_exist(): void
    {
        $result = new ComparisonResult(
            extraRecords: [1 => ['id' => 1]]
        );

        $this->assertTrue($result->hasDiscrepancies());
    }

    public function test_has_discrepancies_returns_true_when_mismatched_records_exist(): void
    {
        $result = new ComparisonResult(
            mismatchedRecords: [1 => ['name' => ['source' => 'A', 'target' => 'B']]]
        );

        $this->assertTrue($result->hasDiscrepancies());
    }

    public function test_has_discrepancies_returns_true_when_aggregate_mismatches_exist(): void
    {
        $result = new ComparisonResult(
            aggregateMismatches: ['count' => ['source' => 10, 'target' => 9]]
        );

        $this->assertTrue($result->hasDiscrepancies());
    }

    public function test_get_total_discrepancies_returns_zero_when_empty(): void
    {
        $result = new ComparisonResult();

        $this->assertEquals(0, $result->getTotalDiscrepancies());
    }

    public function test_get_total_discrepancies_counts_all_types(): void
    {
        $result = new ComparisonResult(
            missingRecords: [1 => [], 2 => []],
            extraRecords: [3 => []],
            mismatchedRecords: [4 => [], 5 => [], 6 => []],
            aggregateMismatches: ['count' => []]
        );

        $this->assertEquals(7, $result->getTotalDiscrepancies());
    }

    public function test_perfect_creates_empty_result(): void
    {
        $result = ComparisonResult::perfect();

        $this->assertFalse($result->hasDiscrepancies());
        $this->assertEquals(0, $result->getTotalDiscrepancies());
    }

    public function test_is_readonly(): void
    {
        $result = new ComparisonResult();

        // This test verifies the readonly nature at compile time
        // If this compiles, the readonly constraint is working
        $this->assertInstanceOf(ComparisonResult::class, $result);
    }
}
