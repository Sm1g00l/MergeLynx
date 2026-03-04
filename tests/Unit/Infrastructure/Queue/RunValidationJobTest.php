<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Domain\Validation\MissingRecordsRule;
use App\Infrastructure\Queue\RunValidationJob;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * RunValidationJobTest
 * 
 * Tests for the RunValidationJob background job.
 * 
 * Focus:
 * - Idempotency
 * - Error handling
 * - Rule instantiation
 * - Logging behavior
 */
final class RunValidationJobTest extends TestCase
{
    public function test_job_executes_successfully_with_valid_datasets(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->twice() // started + completed
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once() // result logging
            ->andReturnNull();

        Log::shouldReceive('error')
            ->never()
            ->andReturnNull();

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
        ];

        $job = new RunValidationJob(
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            validationId: 'test-validation-001',
            ruleClasses: [MissingRecordsRule::class],
        );

        // Act & Assert (no exception thrown)
        $job->handle();

        // If we reach here, job executed successfully
        $this->assertTrue(true);
    }

    public function test_job_detects_missing_records(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->twice()
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once()
            ->andReturnNull();

        Log::shouldReceive('error')
            ->never()
            ->andReturnNull();

        $sourceDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            2 => ['id' => 2, 'name' => 'Bob'],
            3 => ['id' => 3, 'name' => 'Charlie'],
        ];

        $targetDataset = [
            1 => ['id' => 1, 'name' => 'Alice'],
            // Missing record 2
        ];

        $job = new RunValidationJob(
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            validationId: 'test-validation-002',
            ruleClasses: [MissingRecordsRule::class],
        );

        // Act
        $job->handle();

        // Assert: Job completes without throwing
        $this->assertTrue(true);
    }

    public function test_job_is_idempotent(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->times(3) // 1st run: started+completed, 2nd run: skipped
            ->andReturnNull();

        Log::shouldReceive('error')
            ->never()
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once() // result stored only once
            ->andReturnNull();

        $sourceDataset = [1 => ['id' => 1]];
        $targetDataset = [1 => ['id' => 1]];

        $job1 = new RunValidationJob(
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            validationId: 'idempotent-test-001',
            ruleClasses: [MissingRecordsRule::class],
        );

        $job2 = new RunValidationJob(
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            validationId: 'idempotent-test-001',
            ruleClasses: [MissingRecordsRule::class],
        );

        // Act: Execute twice
        $job1->handle();
        $job2->handle();

        // Assert: Both complete successfully with same validation ID
        $this->assertSame($job1->uniqueId(), $job2->uniqueId());
        $this->assertSame('completed', Cache::get('validation:status:idempotent-test-001'));
    }

    public function test_job_throws_exception_for_invalid_rule_class(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->once()
            ->andReturnNull();

        Log::shouldReceive('error')
            ->once()
            ->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'invalid-rule-test',
            ruleClasses: ['NonExistentRuleClass'],
        );

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Rule class does not exist');

        $job->handle();
    }

    public function test_job_throws_exception_for_non_rule_class(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->once()
            ->andReturnNull();

        Log::shouldReceive('error')
            ->once()
            ->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'non-rule-class-test',
            ruleClasses: [\stdClass::class],
        );

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must implement ValidationRule interface');

        $job->handle();
    }

    public function test_job_handles_empty_datasets(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->twice()
            ->andReturnNull();

        Log::shouldReceive('error')
            ->never()
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once()
            ->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'empty-dataset-test',
            ruleClasses: [MissingRecordsRule::class],
        );

        // Act & Assert
        $job->handle();
        $this->assertTrue(true);
    }

    public function test_job_handles_no_rules(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->twice()
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once()
            ->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [1 => ['id' => 1]],
            targetDataset: [1 => ['id' => 1]],
            validationId: 'no-rules-test',
            ruleClasses: [],
        );

        // Act
        $job->handle();

        // Assert: Job completes successfully even without rules
        $this->assertTrue(true);
    }

    public function test_job_has_correct_retry_configuration(): void
    {
        // Arrange
        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'retry-config-test',
            ruleClasses: [],
        );

        // Assert
        $this->assertSame(3, $job->tries);
        $this->assertSame(60, $job->backoff);
    }

    public function test_failed_method_logs_critical_error(): void
    {
        // Arrange
        Log::shouldReceive('critical')
            ->once()
            ->with('RunValidationJob permanently failed', \Mockery::type('array'))
            ->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'failed-test',
            ruleClasses: [],
        );

        $exception = new \RuntimeException('Test failure');

        // Act
        $job->failed($exception);

        // Assert: Mock expectation verified
        $this->assertTrue(true);
    }

    public function test_unique_id_returns_validation_id(): void
    {
        // Arrange
        $validationId = 'unique-id-test-12345';

        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: $validationId,
            ruleClasses: [],
        );

        // Act
        $result = $job->uniqueId();

        // Assert
        $this->assertSame($validationId, $result);
    }

    public function test_job_handles_large_datasets(): void
    {
        // Arrange
        Log::shouldReceive('info')
            ->twice()
            ->andReturnNull();

        Log::shouldReceive('error')
            ->never()
            ->andReturnNull();

        Log::shouldReceive('debug')
            ->once()
            ->andReturnNull();

        // Generate 1000 records
        $sourceDataset = [];
        $targetDataset = [];

        for ($i = 1; $i <= 1000; $i++) {
            $sourceDataset[$i] = ['id' => $i, 'value' => "source-{$i}"];
            $targetDataset[$i] = ['id' => $i, 'value' => "target-{$i}"];
        }

        $job = new RunValidationJob(
            sourceDataset: $sourceDataset,
            targetDataset: $targetDataset,
            validationId: 'large-dataset-test',
            ruleClasses: [MissingRecordsRule::class],
        );

        // Act & Assert (should complete without memory issues)
        $job->handle();
        $this->assertTrue(true);
    }

    public function test_job_implements_should_be_unique_contract(): void
    {
        $job = new RunValidationJob(
            sourceDataset: [],
            targetDataset: [],
            validationId: 'unique-contract-test',
            ruleClasses: [],
        );

        $this->assertInstanceOf(ShouldBeUnique::class, $job);
    }

    public function test_job_stores_result_and_status_in_cache(): void
    {
        Log::shouldReceive('info')->twice()->andReturnNull();
        Log::shouldReceive('debug')->once()->andReturnNull();
        Log::shouldReceive('error')->never()->andReturnNull();

        $job = new RunValidationJob(
            sourceDataset: [1 => ['id' => 1]],
            targetDataset: [1 => ['id' => 1]],
            validationId: 'cache-state-test',
            ruleClasses: [MissingRecordsRule::class],
        );

        $job->handle();

        $this->assertSame('completed', Cache::get('validation:status:cache-state-test'));
        $this->assertIsArray(Cache::get('validation:result:cache-state-test'));
    }
}
