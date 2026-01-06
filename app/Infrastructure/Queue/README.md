# Infrastructure/Queue — Asynchronous Processing

This directory contains background jobs for asynchronous processing.

## Purpose

Background jobs enable long-running operations to be processed asynchronously without blocking HTTP requests.

This aligns with the architectural principle: **decouple validation execution from request handling**.

---

## Components

### `RunValidationJob`

Background job for asynchronous dataset validation.

**Responsibilities:**
- Execute validation use case asynchronously
- Handle failures gracefully with retry logic
- Ensure idempotent execution (safe to retry)

**Constraints:**
- No partial state mutations
- Errors are logged but do not corrupt data
- Datasets must be serializable

**Design Decisions:**
1. **Idempotency**: Uses `validationId` to ensure repeated executions produce identical results
2. **Retry Logic**: Configurable with backoff (3 attempts, 60 seconds between attempts)
3. **Error Handling**: Failed jobs log critical errors without partial state changes
4. **Logging**: Comprehensive logging at info, error, and critical levels

---

## Usage Example

```php
use App\Infrastructure\Queue\RunValidationJob;
use App\Domain\Validation\MissingRecordsRule;

// Prepare datasets (already loaded)
$sourceDataset = [
    1 => ['id' => 1, 'name' => 'Alice'],
    2 => ['id' => 2, 'name' => 'Bob'],
];

$targetDataset = [
    1 => ['id' => 1, 'name' => 'Alice'],
    // Missing record 2
];

// Dispatch job
RunValidationJob::dispatch(
    sourceDataset: $sourceDataset,
    targetDataset: $targetDataset,
    validationId: 'unique-validation-001',
    ruleClasses: [MissingRecordsRule::class],
);

// Job will execute asynchronously
// Result will be logged and (in future) persisted
```

---

## Job Configuration

### Retry Policy
- **Tries**: 3 attempts
- **Backoff**: 60 seconds between retries

### Failure Handling
- Failed jobs are logged at `critical` level
- Future implementation will mark validation as failed in database

### Idempotency
Jobs use `uniqueId()` to identify duplicate executions:

```php
public function uniqueId(): string
{
    return $this->validationId;
}
```

---

## Testing

All job functionality is fully tested in:
`tests/Unit/Infrastructure/Queue/RunValidationJobTest.php`

Test coverage includes:
- Successful execution
- Missing record detection
- Idempotency verification
- Error handling (invalid rule classes)
- Empty datasets
- Large datasets (1000+ records)
- Retry configuration
- Failed job logging

Run tests:
```bash
lando php artisan test --filter=RunValidationJobTest
```

---

## Future Enhancements

1. **Result Persistence**: Integration with `ReportRepository` (Phase 5)
2. **Progress Tracking**: Real-time validation progress updates
3. **Batch Processing**: Split large datasets into chunks
4. **Priority Queues**: Critical validations processed first
5. **Result Notifications**: Webhook or email on completion

---

## Architectural Notes

### Why Infrastructure Layer?

Background jobs are infrastructure concerns:
- They depend on Laravel's queue system
- They handle serialization/deserialization
- They interface with external systems (logs, database)

Domain logic (validation rules) remains pure and testable.

### Why Idempotency Matters

Failed jobs are retried automatically. Without idempotency:
- Results could be duplicated
- Partial state could corrupt data
- Debugging becomes impossible

MergeLynx enforces deterministic, reproducible validations.

---

## Related Components

- **Domain Layer**: `ValidateDatasetsUseCase`
- **Domain Layer**: `ValidationRule` interface
- **Application Layer**: Request DTOs
- **HTTP Layer**: `ValidationController` (dispatches jobs)

---

## Design Philosophy

> "A background job should be a thin orchestrator, not a business logic container."

This job:
- ✅ Orchestrates use cases
- ✅ Handles infrastructure concerns
- ❌ Contains no domain logic
- ❌ Makes no business decisions

Business rules live in the Domain layer.
