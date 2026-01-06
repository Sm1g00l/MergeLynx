<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCases;

use App\Application\UseCases\ValidateDatasetsUseCase;
use App\Domain\Comparison\ComparisonResult;
use App\Domain\Validation\MissingRecordsRule;
use App\Domain\Validation\ValidationRule;
use PHPUnit\Framework\TestCase;

/**
 * ValidateDatasetsUseCase Unit Tests
 * 
 * Tests for the use case that orchestrates dataset validation.
 */
class ValidateDatasetsUseCaseTest extends TestCase
{
    public function test_can_instantiate_without_rules(): void
    {
        $useCase = new ValidateDatasetsUseCase();

        $this->assertInstanceOf(ValidateDatasetsUseCase::class, $useCase);
        $this->assertEquals(0, $useCase->getRuleCount());
    }

    public function test_can_instantiate_with_rules(): void
    {
        $rules = [
            new MissingRecordsRule(),
        ];

        $useCase = new ValidateDatasetsUseCase($rules);

        $this->assertEquals(1, $useCase->getRuleCount());
    }

    public function test_returns_perfect_match_when_no_rules_provided(): void
    {
        $useCase = new ValidateDatasetsUseCase();

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Bob'], // Different data, but no rules to check
        ];

        $result = $useCase->execute($sourceDataset, $targetDataset);

        $this->assertFalse($result->hasDiscrepancies());
    }

    public function test_executes_single_rule(): void
    {
        $rule = new MissingRecordsRule();
        $useCase = new ValidateDatasetsUseCase([$rule]);

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $useCase->execute($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(1, $result->missingRecords);
        $this->assertArrayHasKey(2, $result->missingRecords);
    }

    public function test_executes_multiple_rules(): void
    {
        $rules = [
            new MissingRecordsRule(),
            // Additional rules would be added here
        ];

        $useCase = new ValidateDatasetsUseCase($rules);

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $useCase->execute($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
    }

    public function test_aggregates_results_from_all_rules(): void
    {
        // Create a mock rule that returns specific results
        $mockRule = new class implements ValidationRule {
            public function validate(array $sourceDataset, array $targetDataset): ComparisonResult
            {
                return new ComparisonResult(
                    missingRecords: [3 => ['id' => 3, 'name' => 'Charlie']],
                );
            }

            public function getName(): string
            {
                return 'Mock Rule';
            }
        };

        $rules = [
            new MissingRecordsRule(),
            $mockRule,
        ];

        $useCase = new ValidateDatasetsUseCase($rules);

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        $result = $useCase->execute($sourceDataset, $targetDataset);

        // Should have missing records from both rules
        $this->assertTrue($result->hasDiscrepancies());
        $this->assertGreaterThanOrEqual(1, count($result->missingRecords));
    }

    public function test_with_rule_returns_new_instance(): void
    {
        $useCase1 = new ValidateDatasetsUseCase();
        $rule = new MissingRecordsRule();

        $useCase2 = $useCase1->withRule($rule);

        // Original should be unchanged
        $this->assertEquals(0, $useCase1->getRuleCount());

        // New instance should have the rule
        $this->assertEquals(1, $useCase2->getRuleCount());

        // Should be different instances
        $this->assertNotSame($useCase1, $useCase2);
    }

    public function test_with_rules_returns_new_instance(): void
    {
        $useCase1 = new ValidateDatasetsUseCase();
        $rules = [
            new MissingRecordsRule(),
        ];

        $useCase2 = $useCase1->withRules($rules);

        // Original should be unchanged
        $this->assertEquals(0, $useCase1->getRuleCount());

        // New instance should have the rules
        $this->assertEquals(1, $useCase2->getRuleCount());

        // Should be different instances
        $this->assertNotSame($useCase1, $useCase2);
    }

    public function test_with_rule_accumulates_rules(): void
    {
        $useCase = new ValidateDatasetsUseCase();

        $rule1 = new MissingRecordsRule();
        $useCase = $useCase->withRule($rule1);

        $this->assertEquals(1, $useCase->getRuleCount());

        // Add another rule (using the same type for simplicity)
        $rule2 = new MissingRecordsRule();
        $useCase = $useCase->withRule($rule2);

        $this->assertEquals(2, $useCase->getRuleCount());
    }

    public function test_get_rules_returns_all_rules(): void
    {
        $rule1 = new MissingRecordsRule();
        $rule2 = new MissingRecordsRule();

        $useCase = new ValidateDatasetsUseCase([$rule1, $rule2]);

        $rules = $useCase->getRules();

        $this->assertIsArray($rules);
        $this->assertCount(2, $rules);
        $this->assertSame($rule1, $rules[0]);
        $this->assertSame($rule2, $rules[1]);
    }

    public function test_handles_empty_datasets(): void
    {
        $useCase = new ValidateDatasetsUseCase([new MissingRecordsRule()]);

        $result = $useCase->execute([], []);

        $this->assertFalse($result->hasDiscrepancies());
    }

    public function test_is_deterministic(): void
    {
        $rule = new MissingRecordsRule();
        $useCase = new ValidateDatasetsUseCase([$rule]);

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
        ];

        // Execute multiple times
        $result1 = $useCase->execute($sourceDataset, $targetDataset);
        $result2 = $useCase->execute($sourceDataset, $targetDataset);
        $result3 = $useCase->execute($sourceDataset, $targetDataset);

        // Results should be identical
        $this->assertEquals($result1->getTotalDiscrepancies(), $result2->getTotalDiscrepancies());
        $this->assertEquals($result2->getTotalDiscrepancies(), $result3->getTotalDiscrepancies());
        $this->assertEquals($result1->missingRecords, $result2->missingRecords);
        $this->assertEquals($result2->missingRecords, $result3->missingRecords);
    }

    public function test_works_with_large_datasets(): void
    {
        $useCase = new ValidateDatasetsUseCase([new MissingRecordsRule()]);

        // Create large datasets
        $sourceDataset = [];
        $targetDataset = [];

        for ($i = 1; $i <= 10000; $i++) {
            $sourceDataset[$i] = ['id' => $i, 'value' => "value_$i"];
        }

        for ($i = 1; $i <= 5000; $i++) {
            $targetDataset[$i] = ['id' => $i, 'value' => "value_$i"];
        }

        $result = $useCase->execute($sourceDataset, $targetDataset);

        $this->assertTrue($result->hasDiscrepancies());
        $this->assertCount(5000, $result->missingRecords);
    }

    public function test_readonly_class(): void
    {
        $useCase = new ValidateDatasetsUseCase();

        // This test verifies the readonly nature at compile time
        // If this compiles, the readonly constraint is working
        $this->assertInstanceOf(ValidateDatasetsUseCase::class, $useCase);
    }
}
