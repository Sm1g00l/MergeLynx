<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\UseCases\ValidateDatasetsUseCase;
use App\Domain\Comparison\ComparisonResult;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * RunValidationJob
 * 
 * Background job for asynchronous dataset validation.
 * 
 * Responsibilities:
 * - Execute validation use case asynchronously
 * - Handle failures gracefully
 * - Ensure idempotent execution
 * 
 * Constraints:
 * - Must be idempotent (safe to retry)
 * - No partial state mutations
 * - Errors are logged but do not corrupt data
 * - Datasets must be serializable
 * 
 * Design notes:
 * - This job is infrastructure-layer code
 * - It orchestrates use cases but contains no business logic
 * - Validation results can be stored via repositories (future implementation)
 */
final class RunValidationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Number of times the job may be attempted
     */
    public int $tries = 3;

    /**
     * Number of seconds to wait before retrying the job
     */
    public int $backoff = 60;

    /**
     * @param array<string|int, mixed> $sourceDataset Source dataset (keyed by primary key)
     * @param array<string|int, mixed> $targetDataset Target dataset (keyed by primary key)
     * @param string $validationId Unique identifier for this validation (for idempotency)
     * @param array<class-string> $ruleClasses Fully-qualified class names of validation rules
     */
    public function __construct(
        private readonly array $sourceDataset,
        private readonly array $targetDataset,
        private readonly string $validationId,
        private readonly array $ruleClasses = [],
    ) {
    }

    /**
     * Execute the job
     * 
     * This method is idempotent: running it multiple times with the same
     * validationId will produce the same result without side effects.
     */
    public function handle(): void
    {
        Log::info('RunValidationJob started', [
            'validation_id' => $this->validationId,
            'source_records' => count($this->sourceDataset),
            'target_records' => count($this->targetDataset),
            'rules' => $this->ruleClasses,
        ]);

        try {
            // Instantiate validation rules
            $rules = $this->instantiateRules();

            // Create use case with rules
            $useCase = new ValidateDatasetsUseCase($rules);

            // Execute validation
            $result = $useCase->execute($this->sourceDataset, $this->targetDataset);

            // Log completion
            Log::info('RunValidationJob completed', [
                'validation_id' => $this->validationId,
                'missing_count' => count($result->missingRecords),
                'extra_count' => count($result->extraRecords),
                'mismatched_count' => count($result->mismatchedRecords),
                'aggregate_mismatches' => count($result->aggregateMismatches),
            ]);

            // TODO: Persist result via repository (Phase 5 integration)
            // For now, result is logged only
            $this->storeResult($result);
        } catch (\Throwable $e) {
            Log::error('RunValidationJob failed', [
                'validation_id' => $this->validationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Rethrow to allow Laravel's queue system to handle retry logic
            throw $e;
        }
    }

    /**
     * Handle job failure
     * 
     * Called when the job has exhausted all retry attempts.
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical('RunValidationJob permanently failed', [
            'validation_id' => $this->validationId,
            'error' => $exception->getMessage(),
        ]);

        // TODO: Mark validation as failed in database (future implementation)
    }

    /**
     * Instantiate validation rules from class names
     * 
     * @return array<\App\Domain\Validation\ValidationRule>
     * @throws \InvalidArgumentException If rule class doesn't exist or isn't a ValidationRule
     */
    private function instantiateRules(): array
    {
        $rules = [];

        foreach ($this->ruleClasses as $ruleClass) {
            if (!class_exists($ruleClass)) {
                throw new \InvalidArgumentException("Rule class does not exist: {$ruleClass}");
            }

            $rule = new $ruleClass();

            if (!$rule instanceof \App\Domain\Validation\ValidationRule) {
                throw new \InvalidArgumentException(
                    "Class {$ruleClass} must implement ValidationRule interface"
                );
            }

            $rules[] = $rule;
        }

        return $rules;
    }

    /**
     * Store validation result
     * 
     * Placeholder for result persistence.
     * Future implementation will use a repository.
     * 
     * @param ComparisonResult $result
     */
    private function storeResult(ComparisonResult $result): void
    {
        // TODO: Implement result persistence via ReportRepository
        // For MVP, results are only logged
        Log::debug('Validation result (not persisted)', [
            'validation_id' => $this->validationId,
            'result' => [
                'missing' => array_keys($result->missingRecords),
                'extra' => array_keys($result->extraRecords),
                'mismatched' => array_keys($result->mismatchedRecords),
            ],
        ]);
    }

    /**
     * Get unique identifier for this job
     * 
     * Used for idempotency checks.
     */
    public function uniqueId(): string
    {
        return $this->validationId;
    }
}
