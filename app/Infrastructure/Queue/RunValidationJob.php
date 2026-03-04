<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\UseCases\ValidateDatasetsUseCase;
use App\Domain\Comparison\ComparisonResult;
use App\Domain\Validation\ValidationRule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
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
final class RunValidationJob implements ShouldQueue, ShouldBeUnique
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
     * Number of seconds the unique job lock should be held.
     */
    public int $uniqueFor = 3600;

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
        if ($this->isAlreadyCompleted()) {
            Log::info('RunValidationJob skipped (already completed)', [
                'validation_id' => $this->validationId,
            ]);

            return;
        }

        $this->markRunning();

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

            $this->storeResult($result);
            $this->markCompleted();
        } catch (\Throwable $e) {
            $this->markFailed($e->getMessage());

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
        $this->markFailed($exception->getMessage());

        Log::critical('RunValidationJob permanently failed', [
            'validation_id' => $this->validationId,
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * Instantiate validation rules from class names
     * 
     * @return array<ValidationRule>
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

            if (!$rule instanceof ValidationRule) {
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
     * @param ComparisonResult $result
     */
    private function storeResult(ComparisonResult $result): void
    {
        Cache::add($this->resultKey(), [
            'validation_id' => $this->validationId,
            'missing_records' => array_keys($result->missingRecords),
            'extra_records' => array_keys($result->extraRecords),
            'mismatched_records' => array_keys($result->mismatchedRecords),
            'aggregate_mismatches' => array_keys($result->aggregateMismatches),
            'stored_at' => now()->toIso8601String(),
        ], now()->addDay());

        Log::debug('Validation result (not persisted)', [
            'validation_id' => $this->validationId,
            'result_cache_key' => $this->resultKey(),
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

    /**
     * Prevent concurrent processing of the same validation id.
     *
     * @return array<int, WithoutOverlapping>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->validationId))
                ->releaseAfter($this->backoff)
                ->expireAfter(600),
        ];
    }

    private function isAlreadyCompleted(): bool
    {
        return Cache::get($this->statusKey()) === 'completed';
    }

    private function markRunning(): void
    {
        Cache::put($this->statusKey(), 'running', now()->addHour());
    }

    private function markCompleted(): void
    {
        Cache::put($this->statusKey(), 'completed', now()->addDay());
    }

    private function markFailed(string $message): void
    {
        Cache::put($this->statusKey(), [
            'status' => 'failed',
            'message' => $message,
        ], now()->addDay());
    }

    private function statusKey(): string
    {
        return "validation:status:{$this->validationId}";
    }

    private function resultKey(): string
    {
        return "validation:result:{$this->validationId}";
    }
}
